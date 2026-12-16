<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Database\Factories\CampaignFactory;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Mjml\Mjml;

/**
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $sent_at
 *
 * @phpstan-type ImageBlock array{kind: 'image', src: string, alt: string, href: string|null}
 * @phpstan-type BodyBlock ImageBlock|array{kind: 'text'|'story', html: string}
 * @phpstan-type BodySection ImageBlock|array{kind: 'text', html: string, divider: bool}|array{kind: 'pair', left: string, right: string, divider: bool}
 */
#[Fillable(['subject', 'body_markdown'])]
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * Validation rules for the authorable fields, shared by the panel form and
     * the MCP authoring tools so the two surfaces cannot drift.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'body_markdown' => ['required', 'string'],
        ];
    }

    public function status(): CampaignStatus
    {
        return match (true) {
            $this->sent_at !== null => CampaignStatus::Sent,
            $this->scheduled_at !== null => CampaignStatus::Scheduled,
            default => CampaignStatus::Draft,
        };
    }

    public function renderHtml(?Subscriber $subscriber = null): string
    {
        $unsubscribeUrl = $subscriber ? URL::signedRoute('unsubscribe', ['subscriber' => $subscriber]) : null;
        $viewUrl = $subscriber ? URL::signedRoute('campaigns.view', ['campaign' => $this, 'subscriber' => $subscriber]) : null;

        $mjml = view('mail.campaign', [
            'subject' => $this->subject,
            'bodyMjml' => $this->bodyMjml(Str::markdown($this->body_markdown)),
            'unsubscribeUrl' => $unsubscribeUrl,
            'viewUrl' => $viewUrl,
        ])->render();

        return Mjml::new()->toHtml($mjml);
    }

    /**
     * @return iterable<int, BodySection>
     */
    public function archiveSections(): iterable
    {
        $bodyHtml = Str::markdown($this->body_markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'table' => ['wrap' => ['enabled' => true, 'attributes' => ['class' => 'kb-table']]],
        ]);

        return $this->bodySections($bodyHtml);
    }

    /**
     * @return list<BodyBlock>
     */
    private function bodyBlocks(string $bodyHtml): array
    {
        $dom = HTMLDocument::createFromString("<body>{$bodyHtml}</body>", LIBXML_NOERROR, 'UTF-8');

        /** @var list<BodyBlock> $blocks */
        $blocks = [];

        foreach ($dom->body->childNodes ?? [] as $node) {
            if (! $node instanceof Element) {
                continue;
            }

            if ($image = $this->standaloneImage($node)) {
                $blocks[] = ['kind' => 'image', ...$image];

                continue;
            }

            $tag = strtolower($node->localName);
            $html = $dom->saveHtml($node);
            $last = array_key_last($blocks);

            if ($tag === 'h3') {
                $blocks[] = ['kind' => 'story', 'html' => $html];
            } elseif ($last !== null && $blocks[$last]['kind'] !== 'image' && ! in_array($tag, ['h1', 'h2'], true)) {
                // flow content continues whatever block is open — a ### story or plain text
                $blocks[$last]['html'] .= "\n".$html;
            } else {
                $blocks[] = ['kind' => 'text', 'html' => $html];
            }
        }

        return $blocks;
    }

    /**
     * Pair consecutive ### stories and mark where a new story needs a divider.
     * Images and continuation prose belong to the story above them.
     *
     * @return iterable<int, BodySection>
     */
    private function bodySections(string $bodyHtml): iterable
    {
        $blocks = $this->bodyBlocks($bodyHtml);
        $sawStory = false;

        for ($i = 0, $count = count($blocks); $i < $count; $i++) {
            $block = $blocks[$i];

            if ($block['kind'] === 'image') {
                yield $block;

                continue;
            }

            $startsStory = $block['kind'] === 'story' || preg_match('/^\s*<h[12]\b/i', $block['html']) === 1;
            $divider = $startsStory && $sawStory;
            $sawStory = $sawStory || $startsStory;

            $next = $blocks[$i + 1] ?? null;

            if ($block['kind'] === 'story' && ($next['kind'] ?? null) === 'story') {
                yield [
                    'kind' => 'pair',
                    'left' => $block['html'],
                    'right' => $next['html'],
                    'divider' => $divider,
                ];
                $i++;
            } else {
                yield ['kind' => 'text', 'html' => $block['html'], 'divider' => $divider];
            }
        }
    }

    private function bodyMjml(string $bodyHtml): string
    {
        $sections = [];

        foreach ($this->bodySections($bodyHtml) as $section) {
            if ($section['kind'] === 'image') {
                $href = $section['href'] === null
                    ? ''
                    : sprintf('href="%s"', htmlspecialchars($section['href'], ENT_QUOTES));
                $sections[] = sprintf(
                    '<mj-section><mj-column><mj-image fluid-on-mobile="true" border-radius="10px" src="%s" alt="%s" %s /></mj-column></mj-section>',
                    htmlspecialchars($section['src'], ENT_QUOTES),
                    htmlspecialchars($section['alt'], ENT_QUOTES),
                    $href,
                );

                continue;
            }

            $rule = $section['divider'] ? ' border-top="1px solid #1b1f30" padding-top="24px"' : '';

            if ($section['kind'] === 'pair') {
                $sections[] = "<mj-section{$rule}>"
                    ."<mj-column padding-right=\"10px\"><mj-text>{$section['left']}</mj-text></mj-column>"
                    ."<mj-column padding-left=\"10px\"><mj-text>{$section['right']}</mj-text></mj-column>"
                    .'</mj-section>';
            } else {
                $sections[] = "<mj-section{$rule}><mj-column><mj-text>{$section['html']}</mj-text></mj-column></mj-section>";
            }
        }

        return implode("\n", $sections);
    }

    /**
     * Matches a paragraph whose sole content is an image — bare (`![…](…)`) or
     * wrapped in one link (`[![…](…)](…)`).
     *
     * @return array{src: string, alt: string, href: string|null}|null
     */
    private function standaloneImage(Element $node): ?array
    {
        if (strtolower($node->localName) !== 'p' || trim($node->textContent ?? '') !== '') {
            return null;
        }

        $element = $this->soleElementChild($node);
        $href = null;

        if ($element !== null && strtolower($element->localName) === 'a') {
            $href = $element->getAttribute('href');
            $element = $this->soleElementChild($element);
        }

        if ($element === null || strtolower($element->localName) !== 'img') {
            return null;
        }

        return [
            'src' => $element->getAttribute('src') ?? '',
            'alt' => $element->getAttribute('alt') ?? '',
            'href' => $href,
        ];
    }

    private function soleElementChild(Element $node): ?Element
    {
        $elements = array_values(array_filter(
            iterator_to_array($node->childNodes),
            fn (Node $child): bool => $child instanceof Element,
        ));

        return count($elements) === 1 ? $elements[0] : null;
    }
}
