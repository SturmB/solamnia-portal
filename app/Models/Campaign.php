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
     * @return list<array{kind: 'image', src: string, alt: string, href: string|null}|array{kind: 'text'|'story', html: string}>
     */
    private function bodyBlocks(string $bodyHtml): array
    {
        $dom = HTMLDocument::createFromString("<body>{$bodyHtml}</body>", LIBXML_NOERROR, 'UTF-8');

        /** @var list<array{kind: 'image', src: string, alt: string, href: string|null}|array{kind: 'text'|'story', html: string}> $blocks */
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
     * Map the Admin's Markdown onto the email layout as MJML blocks: a paragraph
     * holding only an image becomes a full-width fluid <mj-image>, consecutive
     * `###` stories pair up into two side-by-side columns (stacking on mobile),
     * and everything else flows as full-width <mj-text>.
     */
    private function bodyMjml(string $bodyHtml): string
    {
        $blocks = $this->bodyBlocks($bodyHtml);

        $sections = [];
        $sawStory = false;

        for ($i = 0, $count = count($blocks); $i < $count; $i++) {
            $block = $blocks[$i];

            // A hairline (the edge token) opens each new story after the first — a
            // heading-led text block or a ### band. Images and continuation prose
            // belong to the story above them, so they never carry a rule.
            $startsStory = match ($block['kind']) {
                'image' => false,
                'story' => true,
                default => (bool) preg_match('/^\s*<h[12]\b/i', $block['html']),
            };
            $rule = $startsStory && $sawStory
                ? ' border-top="1px solid #1b1f30" padding-top="24px"'
                : '';
            $sawStory = $sawStory || $startsStory;

            if ($block['kind'] === 'image') {
                $href = $block['href'] === null
                    ? ''
                    : sprintf(' href="%s"', htmlspecialchars($block['href'], ENT_QUOTES));
                $sections[] = sprintf(
                    '<mj-section%s><mj-column><mj-image fluid-on-mobile="true" border-radius="10px" src="%s" alt="%s"%s /></mj-column></mj-section>',
                    $rule,
                    htmlspecialchars($block['src'], ENT_QUOTES),
                    htmlspecialchars($block['alt'], ENT_QUOTES),
                    $href,
                );
            } elseif ($block['kind'] === 'story' && ($blocks[$i + 1]['kind'] ?? null) === 'story') {
                $sections[] = "<mj-section{$rule}>"
                    ."<mj-column padding-right=\"10px\"><mj-text>{$block['html']}</mj-text></mj-column>"
                    ."<mj-column padding-left=\"10px\"><mj-text>{$blocks[$i + 1]['html']}</mj-text></mj-column>"
                    .'</mj-section>';
                $i++;
            } else {
                // plain flow, or a ### story with no partner — full width either way
                $sections[] = "<mj-section{$rule}><mj-column><mj-text>{$block['html']}</mj-text></mj-column></mj-section>";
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
