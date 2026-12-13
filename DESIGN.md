<!-- Direction resolved: p07 "Aurora" prototype adopted portal-wide (2026-07-12).
     Normative source: ~/dev/solamnia-prototypes/public/p07-aurora/ (aurora.css,
     aurora.js, guide/index.html). Tokens below are extracted from it verbatim.
     The portal code itself has NOT been ported yet (app.css is still starter-kit
     zinc); re-run /impeccable document in scan mode after the port to confirm. -->
<!-- Services hub direction updated 2026-11-11: approved shape variant B
     supersedes the original p07 dashboard layout and animated shimmer.
     See The Frequency Band and Navigation below; implementation is separate. -->
<!-- Knowledge Base direction resolved 2026-11-13 (#98 shape pass): see
     The Reading Column below; it supersedes the p07 KB pages. -->---
name: Solamnia Member Portal
description: A members-only homelab portal under a living aurora sky — dark, personal, quietly luminous.
colors:
  night: "oklch(0.13 0.03 250)"
  night-deep: "oklch(0.10 0.03 250)"
  panel: "oklch(0.17 0.03 258 / 0.92)"
  ink: "oklch(0.96 0.01 250)"
  muted: "oklch(0.74 0.02 250)"
  violet: "oklch(0.62 0.21 300)"
  violet-text: "oklch(0.80 0.13 300)"
  aurora-green: "oklch(0.82 0.19 165)"
  aurora-rose: "oklch(0.72 0.16 350)"
  error: "oklch(0.78 0.14 25)"
  edge: "oklch(0.42 0.05 290 / 0.35)"
  edge-top: "oklch(0.70 0.06 290 / 0.28)"
typography:
  display:
    fontFamily: "Clash Display, Avenir Next, sans-serif"
    fontSize: "clamp(2.3rem, 1.2rem + 4.6vw, 4.4rem)"
    fontWeight: 600
    lineHeight: 1.12
    letterSpacing: "-0.01em"
  headline:
    fontFamily: "Clash Display, Avenir Next, sans-serif"
    fontSize: "clamp(1.5rem, 1.1rem + 1.6vw, 2.1rem)"
    fontWeight: 600
    lineHeight: 1.12
    letterSpacing: "-0.01em"
  title:
    fontFamily: "Clash Display, Avenir Next, sans-serif"
    fontSize: "1.2rem"
    fontWeight: 700
    lineHeight: 1.12
  body:
    fontFamily: "Satoshi, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "Satoshi, system-ui, sans-serif"
    fontSize: "0.95rem"
    fontWeight: 500
rounded:
  focus: "2px"
  input: "9px"
  panel: "14px"
  pill: "999px"
components:
  button-primary:
    backgroundColor: "{colors.violet}"
    textColor: "{colors.night-deep}"
    typography: "{typography.body}"
    rounded: "{rounded.pill}"
    padding: "0.75rem 1.7rem"
  button-primary-hover:
    backgroundColor: "oklch(0.68 0.20 300)"
    textColor: "{colors.night-deep}"
  button-ghost:
    backgroundColor: "transparent"
    textColor: "{colors.ink}"
    rounded: "{rounded.pill}"
    padding: "0.75rem 1.7rem"
  input:
    backgroundColor: "oklch(0.11 0.03 252)"
    textColor: "{colors.ink}"
    rounded: "{rounded.input}"
    padding: "0.7rem 0.9rem"
  panel:
    backgroundColor: "{colors.panel}"
    rounded: "{rounded.panel}"
---

# Design System: Solamnia Member Portal

## 1. Overview

**Creative North Star: "The Living Sky"**

The portal is a sky phenomenon: curtains of aurora light breathing behind
glass-dark surfaces, running the whole session and never competing with the
content. Solamnia began as a Plex media server, and the cinematic undertone
survives — but the theater here is *light itself*, not a screening room:
darkness, atmosphere, and a slow, otherworldly glow that says someone built
this place with care for the few people invited into it. The sky is loud only
where there is nothing to read (the landing), and nearly subliminal where
reading matters (the Knowledge Base). UI chrome stays night-and-ink; one
violet is the only actionable color; the full aurora spectrum exists *only
inside the light*.

This system explicitly rejects the acquisition-funnel look of corporate SaaS
landing pages, the sterile gray of enterprise admin panels, and the loud,
gradient-heavy, over-friendly tone of consumer apps trying too hard. It also
rejects the "media server → Plex amber/gold" reflex — the wonder comes from
the polar sky, not from copying Plex. Voice: warm, dry, trusting. Members
already belong; nothing is sold, nothing shouts.

**Key Characteristics:**
- A live WebGL aurora behind every page, throttled per-page from full theater
  (landing, 1.0) to a subliminal whisper (KB, 0.1)
- Glass-dark, near-opaque panels with 1px lit edges — "glass, earned"
- Night + ink chrome; violet as the single actionable voice
- Personal, not corporate; warm, not saccharine; polish over decoration

## 2. Colors: The Solar Wind Palette

Night and ink carry the interface; violet carries every action; green and
rose exist only inside the light; error red marks form validation and
nothing else.

### Primary
- **Aurora Violet** (`oklch(0.62 0.21 300)`, token `violet`): THE action
  color. Primary button fills (with night-deep text — white-on-violet fails
  AA), the nav's current-page tick, selection
  (`oklch(0.62 0.21 300 / 0.45)`).
- **Lifted Violet** (`oklch(0.80 0.13 300)`, token `violet-text`): violet
  raised to AA for text — links, actionable text, and every focus ring
  (2px outline, 3px offset). Also used for static uptime-history marks,
  subordinate to the service's Open link.

### Secondary — inside the light only
- **Aurora Green** (`oklch(0.82 0.19 165)`) and **Aurora Rose**
  (`oklch(0.72 0.16 350)`): they appear in exactly two places — the shader's
  hue drift and the pre-baked email gradients. Never UI chrome, never status,
  never text.

### Error — form validation only
- **Error Red** (`oklch(0.78 0.14 25)`, token `error`): a soft coral, kept
  well clear of aurora rose's hue (350) so it never reads as part of the sky,
  and light enough for ≈10:1 on night. It marks a rejected form submission in
  exactly three places: the inline field error (text and glyph), the invalid
  input's border (`aria-invalid`), and the error summary that opens the form.
  Always paired with a glyph and a text message, never the message itself
  (the Colorblind-Safe State Rule). Escalated past the One Voice Rule because
  hue-free errors went unnoticed in live testing.

### Neutral
- **Night** (`oklch(0.13 0.03 250)`): the page ground; a blue-black polar
  sky. **Night Deep** (`oklch(0.10 0.03 250)`): text on violet fills.
- **Panel** (`oklch(0.17 0.03 258 / 0.92)`): the near-opaque surface for
  cards, lists, and forms — dark glass, never blurred.
- **Ink / Muted** (`oklch(0.96 0.01 250)` / `oklch(0.74 0.02 250)`): the text
  ramp — ≈15:1 and ≈7:1 on night. Muted is for secondary text only, never
  body prose.
- **Edge / Edge-Top** (`oklch(0.42 0.05 290 / 0.35)` /
  `oklch(0.70 0.06 290 / 0.28)`): 1px lit panel borders; edge-top is the
  brighter rim where light grazes the top of the glass.

### Named Rules
**The One Voice Rule.** Violet is the only chromatic color in UI chrome. If a
screen seems to need a second color, that's a deliberate design decision to
escalate — never an ad-hoc hue. Error Red is the one escalation so far, and
it is confined to form validation.

**The Light-Only Rule.** Green and rose belong to the aurora and the email
gradients. The moment either appears on a button, badge, or label, it's a bug.
Error Red is a separate token, not rose; it is allowed on form errors only.

**The Colorblind-Safe State Rule.** At least one Member has red-green color
deficiency. State (success / warning / error) is **never** encoded by
red-vs-green hue alone — status is a text label (with an icon or glyph, e.g.
"☾ Maintenance — back Sunday"). Status labels are plain ink, except form
errors, which may be Error Red because the glyph and text already carry the
message. Uptime-history marks also differ by shape and have a text
equivalent; color alone never distinguishes successful, failed, or missing
observations.

## 3. Typography

**Display Font:** **Clash Display** (600/700; fallback Avenir Next,
sans-serif) — geometric, slightly otherworldly; the voice of the sky.
**Body Font:** **Satoshi** (400/500/700; fallback system-ui, sans-serif) —
everything else: body, labels, buttons, data. 500 for labels/nav, 700 for
CTAs and emphasis.
**Label/Mono Font:** ui-monospace / JetBrains Mono for code in KB articles.

Both families load from Fontshare in one link tag
(`clash-display@600,700` + `satoshi@400,500,700`); self-host in production.

**Character:** A geometric display voice over a clean grotesk body — contrast
by construction, not by weight alone. Clash Display appears at headings, the
nav brand, service names, and email mastheads; Satoshi disappears into the
interface below it.

### Hierarchy
- **Display** (600, `clamp(2.3rem, 1.2rem + 4.6vw, 4.4rem)`, 1.12): the
  landing h1 only. Inner pages cap at ≈2.6rem.
- **Headline** (600, `clamp(1.5rem, 1.1rem + 1.6vw, 2.1rem)`, 1.12): h2 /
  page section headers. `text-wrap: balance`, letter-spacing −0.01em.
- **Title** (700, 1.2rem): h3, panel headings, service names.
- **Body** (400, 1.0625rem, 1.6): Satoshi; prose measure ≤70ch
  (`p { max-width: 68ch }`).
- **Label** (500, 0.95rem): nav items, form labels, table headers.

### Named Rules
**The Sky-Voice Rule.** Clash Display never sets body copy, buttons, inputs,
or data — it marks *names and moments* (headings, the brand, a service's
name). Satoshi carries everything a Member actually reads or operates.

## 4. Elevation

Depth on the night base is conveyed by **light, not shadow**: panels are
near-opaque night glass (`panel`, 0.92 alpha) separated from the ground by a
1px `edge` border and an inset `edge-top` top-rim highlight — light grazing
the top of dark glass. One deep, soft ambient shadow
(`0 18px 48px oklch(0.05 0.02 250 / 0.5)`) grounds panels without ever
reading as a "2014 card." Text contrast over the live sky is guaranteed by a
two-part scrim: a fixed body gradient (night at 2% up top → 75% at the foot)
plus a local radial pool of night behind any text that sits *inside* the sky
(hero ident, invite card). Aurora luminance behind text stays under ~12%.

### Shadow Vocabulary
- **Panel ambient** (`inset 0 1px 0 var(--edge-top), 0 18px 48px
  oklch(0.05 0.02 250 / 0.5)`): the standard panel treatment.
- **Violet glow** (`0 0 32px oklch(0.62 0.21 300 / 0.45)`): primary button
  hover only — elevation as light.

### Named Rules
**The One Blur Rule.** `backdrop-filter: blur(14px)` exists in exactly one
place: the sticky nav. Panels are never blurred; glass is earned, not
sprinkled.

**The Scrim Rule.** Ink is never asked to fight the light. If text sits over
the sky, it gets a scrim (global gradient or local pool) before it gets a
contrast complaint.

## 5. Components

### The Aurora Shader (signature — inside the house)
A fullscreen fixed WebGL2 canvas at `z-index:-2`, rendered at half
resolution: three curl-warped simplex-noise curtains, hue drifting
green→violet→rose (~55s cycle, ~70s master breath). Dependency-free
(`aurora.js`); mount once in the Blade layout, **outside any
Livewire-morphed region**, and set intensity per route via
`<body data-aurora>`: app pages **0.25** · KB/prose **0.1**. Pages without
the attribute get no sky (auth utility pages stay plain). Fallback chain:
no WebGL2 → static CSS frozen-aurora gradient (same palette);
`prefers-reduced-motion` → one static frame (t = 34.5s), re-rendered on
resize only; hidden tab → rAF loop cancelled. Canvas is `aria-hidden`.
Interactive elements may carry `data-pull` to aim a gentle exposure boost
at themselves on hover/focus (eased ~0.06/frame — deliberately languid).

### The Velvet House (signature — brand surfaces)
The two `brand`-register surfaces (public landing, invite acceptance) do
not run the aurora; **outside is velvet, inside is sky.** Their ground is
a seamless ~7s video loop of deep-violet stage drapes swaying gently
(`public/media/velvet-loop.mp4`, poster `velvet-hero.webp` beneath, night
scrim over), with a cursor-following spotlight — an 80vmin radial pool in
warm rose lamplight (`oklch(0.84 0.10 340 / 0.11)`, sampled from the light
falling on the drapes) lerping after the pointer (~140ms lag). Hero text
sits in a local radial pool of night (the hero-scrim), never on a bare
fold. Reduced-motion: still poster, no spotlight. Data-saver: video never
downloads. Regenerating the loop: image-to-video from the poster frame,
then crossfade the tail into the head (ffmpeg xfade) so the loop closes
mathematically.

### Buttons
- **Shape:** pill (999px radius), Satoshi 1rem.
- **Primary:** Aurora Violet fill, **night-deep text** (≈7:1), weight 700,
  padding 0.75rem 1.7rem. Hover: lighter violet (`oklch(0.68 0.20 300)`),
  1px lift, violet glow, 0.25s.
- **Ghost:** transparent, ink text, 1px `edge-top` border; hover swaps the
  border to `violet-text`.
- **Focus:** global `:focus-visible` — 2px `violet-text` outline, 3px offset.
- Reduced motion: no lift, no transition.

### Cards / Containers
- **Corner Style:** 14px radius.
- **Background:** `panel` — near-opaque, never blurred.
- **Shadow Strategy:** the panel ambient treatment (see Elevation).
- **Border:** 1px `edge`, inset `edge-top` top rim.
- **Internal Padding:** ≈1.4rem ± clamp; forms use a `display:grid` +
  ~1.15rem gap rhythm.

### Inputs / Fields
- **Style:** darker-than-night well (`oklch(0.11 0.03 252)`), 1px `edge`
  border, 9px radius, Satoshi 1rem, padding 0.7rem 0.9rem.
- **Focus:** 2px `violet-text` outline at 1px offset; border goes
  transparent.
- **States:** `readonly` renders muted; hints are muted 0.85rem with ink
  `<strong>`; live hints (password strength) update as *text*, announced via
  `aria-live="polite"` — never color alone.
- **Errors:** the invalid input gets a 2px `error` border (1px border + 1px
  ring, so text doesn't shift). The message sits below the input in `error`,
  0.85rem semibold, after a micro exclamation-circle glyph, and is linked via
  `aria-describedby`. A rejected submit also opens the form with an error
  summary: a 2px `error`-bordered panel listing the invalid fields as links,
  focused on load (`autofocus`, `tabindex="-1"`) and carrying `role="alert"`
  so it's announced once.

### Navigation
- Sticky top bar: 66%-alpha night + the one 14px backdrop blur, 1px `edge`
  bottom border. Brand in Clash Display 600 with the 26px emblem. Items:
  Satoshi 500 0.95rem, muted → ink on hover; current page gets ink text + a
  2px violet underline via `aria-current="page"` (section pages use
  `aria-current="location"`). Footer: a flat "constellation map" of muted
  links above a fine-print line, `edge` top border.
- **Service status link:** a deliberately more prominent footer action,
  labelled **Service status ↗**, linking to `https://status.solamnia.tv`
  (external UptimeRobot, separate from the hub's internal Kuma data).
  Use `violet-text`, Satoshi 500 at ≈0.95rem, a 1px `edge-top` outline,
  8px corners, and a generous target of at least 44px high. Right-align on
  desktop opposite the fine print; stack naturally on mobile. Supporting
  copy **Having trouble connecting?** may precede it on desktop. Preserve
  a visible keyboard focus ring and AA contrast on both public and signed-in
  layouts (#102).

### The Frequency Band (services list)
**Approved direction: variant B, services first (2026-11-11, #114).**
The dashboard leads with **Your services** as its page heading (Clash 600,
≈2.1rem). Omit the greeting, introductory sentence, and newsletter/help
sidebar. Existing dismissible media-server notices remain above the hub.
Keep the quiet Aurora background at app intensity (0.25).

Services occupy one full-width panel within the existing ≈70rem content
container. Preserve the night surface, 14px corners, 1px lit border, inset
top rim, and fine row dividers; the band needs no outer drop shadow.
Desktop rows align name (Clash 600), short description (muted Satoshi),
current status with recent history beneath it, and **Open →** at the right.
Keep Open visually stronger than the history marks, with a generous target
and a service-specific accessible name such as **Open Audiobooks**.

Use prominence order, consistently across viewport sizes:

1. **Plex** — Watch movies and shows
2. **Requests** — Request a movie or show
3. **E-books** — Find your next read
4. **Audiobooks** — Listen to your next book
5. **Recipes** — Find something good to cook

The config-defined order is intentional, not an alphabetical sort. Plex
opens `https://app.plex.tv`. Under 720px, each row puts the service name and
Open link first, description next, and status/history below. Preserve all
five services, readable labels, visible focus, and usable touch targets.

**Current state and recent uptime history (#115).** Replace the animated
shimmer entirely with static, meaningful marks. Current state remains a
plain-ink label plus glyph: **Up**, **Down**, or **Status unknown**. Keep
Open usable even when a service is down or monitoring is unavailable.

- Prefer **24 hourly marks covering the last 24 completed hours**, oldest
  on the left, newest on the right; current state is shown separately.
  Each mark represents an hour, not an individual heartbeat. Daily marks
  are a possible later scale, not a reason to relabel minute samples.
- An hour with complete expected observations and no failure uses a tall
  violet mark. An hour containing a failure uses a short ink mark; missing
  or incomplete coverage without a known failure uses a distinct outlined
  mark. Never infer uninterrupted uptime from absent data. Provide a small
  shape-and-text legend and an accessible summary of the history.
- Omit the **Recent checks · oldest → newest** heading from the preview.
  Instead, use a compact shared scale such as **24 hours ago → Now** with
  **1 mark = 1 hour**, so the marks retain a clear meaning. Exact interval
  and status details must be available on keyboard focus and touch as well
  as hover; avoid making every mark a separate tab stop.
- Kuma supplies the data. Confirm that the installed version can provide
  enough timestamped history and that retrieval is reasonably inexpensive
  before implementing hourly aggregation. Its recent-heartbeat response
  alone does not guarantee a full day. If reliable hourly history is not
  available at reasonable cost, omit the strip and show current state only.
  If Kuma fails, show **Status unknown** rather than fabricated history.
- **Outcome (2026-12-12):** the fallback was taken; the installed Kuma
  exposes no 24-hour history without credentials (ADR-0002). The hub shows
  current state only: **Up**, **Down**, **Having trouble**, **☾ Maintenance**,
  or **Status unknown**.

This approved design supersedes the earlier **live state only, no history**
direction. #99/#115 and ADR-0002's 2026-11-11 amendment record the hourly
history preference and current-status fallback.
#114 remains the service-link hub; status/history is separate work in #115,
and the external footer link is #102. Preview uptime values are sample data,
never production defaults.

### The Reading Column (Knowledge Base)
**Approved direction (2026-11-13, #98 shape pass).** Supersedes the p07
prototype's KB pages: categories, "Most read" chips, related articles, and
"· soon" placeholders are deferred, and the breadcrumb is gone. Members
arrive rarely and stuck — phone in one hand, remote in the other — so the
KB is quiet, scannable, and always one click from asking Chris. Aurora 0.1
on both pages; **no other motion** (no `data-reveal` anywhere in the KB).

**Index (`/kb`).** The shared ≈70rem content container, matching the
dashboard. Page heading **Knowledge base** at headline size (≈2.1rem), no
intro sentence. Search is a full-width input with no wrapping panel; results
update as you type (debounced substring match on title + body), and a muted
count line beneath it ("4 articles" / "1 article matches 'plex'") is
announced via `aria-live="polite"`. Articles form one list panel in the
Frequency Band's row language (14px corners, 1px lit edge, inset top rim,
fine dividers). Each row is a single link: title in Satoshi 500 ink, then
≈110 characters of muted excerpt from the start of the body with Markdown
stripped — so articles should open with a real sentence, not a heading.
Sorted alphabetically by title: predictable for rare visitors.
- **No match:** "Nothing on that. **Ask Chris** — the answer usually exists
  before the article does." (mail subject pre-filled with the query).
- **No published articles:** "Nothing written yet. **Ask Chris** in the
  meantime."

**Article (`/kb/{slug}`).** A ≈46rem reading column, centred. Top row: a
**← Knowledge base** back link left, the search pill right (Chips / Pills;
it opens the index with the input focused); the row stacks under 720px.
Title in Clash 600 capped at ≈2.5rem with `text-wrap: balance`, then
"Updated {Month Year}" in muted. Body at ink 0.88, ≈68ch measure. Space
above a heading is clearly larger than below it, so headings bind to their
own section. Markdown coverage:
- `##` Clash 600 ≈1.4rem (never headline size inside prose); `###` Satoshi
  700 1.1rem.
- **Ordered lists are steps:** each numeral sits in a small ring in
  `violet-text`, top-aligned with the step's first line; wrapped lines
  indent past the marker; generous space between steps. Easy to find your
  place again after looking at the TV.
- Unordered lists: small muted dots. Links: `violet-text`, underlined.
- Inline code and menu paths: mono on a slightly darker well. Code blocks:
  the input well (`oklch(0.11 0.03 252)`), 1px `edge` border, horizontal
  scroll.
- Blockquote renders as a **note**: panel tint with a full 1px `edge`
  border — never a side stripe.
- Images: max column width, 9px radius, `edge` border. Tables: wrapped for
  horizontal scroll, headers in the Label style.
- Raw HTML in a body is escaped, never rendered.

Every article ends with "Didn't fix it? **Ask Chris** →", a `mailto:` to
`admin_contact_email` with the subject "About: {title}". If that address is
unset, keep the sentence and drop the link. An unpublished article is a
plain not-found.

Navigation: **Knowledge base** in the header bar and mobile drawer;
`aria-current="page"` on the index, `"location"` on an article.
Keyboard-navigable with the global focus ring; AA contrast throughout,
including excerpts and step rings. Add a table of contents only once
articles regularly pass about six sections.

### Chips / Pills (KB search affordance)
Panel background, 1px `edge` border, pill radius, 0.92rem; hover lifts border
to `edge-top`.

### Motion vocabulary
Ambient motion is the shader alone; service status and history remain static.
Outside the Knowledge Base, headings may carry a one-time `data-reveal` (8px rise +
exposure bloom from brightness 1.9 → 1, 0.6–1.4s,
`cubic-bezier(0.2, 0.7, 0.2, 1)`), gated on an `html.js` class so nothing
hides without JavaScript, unobserved after firing. State transitions run
150–250ms. Every animation has a `prefers-reduced-motion` alternative — one
media block per concern.

## 6. Do's and Don'ts

### Do:
- **Do** keep UI chrome night + ink with Aurora Violet as the only actionable
  color; let green and rose live exclusively inside the shader and the email
  gradients.
- **Do** set primary buttons as night-deep text on violet (≈7:1) —
  white-on-violet fails AA.
- **Do** throttle the sky per page: 1.0 landing, 0.7 invite, 0.25 app, 0.1
  KB — loud only where there's nothing to read.
- **Do** ship the full shader fallback chain every time: no-WebGL static
  gradient, reduced-motion single frame, hidden-tab pause.
- **Do** guarantee text contrast with the scrim system (global gradient +
  local pools); body text clears 4.5:1 everywhere, always.
- **Do** pair state with a text label (and icon/glyph) so red-green-colorblind
  Members are never left guessing; history also uses distinct shapes and a
  text equivalent.
- **Do** keep panels near-opaque with 1px lit edges; reserve backdrop blur
  for the sticky nav alone.

### Don't:
- **Don't** use green or rose in UI chrome, badges, status, or text — the
  Light-Only Rule. And **don't** encode success/error as green-vs-red, ever.
- **Don't** spread Error Red beyond form validation — no red badges, banners,
  service status, or destructive buttons. Outside a form, state stays a
  plain-ink label with a glyph.
- **Don't** default to the "media server → Plex amber/gold" palette; the
  wonder is the polar sky, not Plex's brand.
- **Don't** let it read as corporate SaaS, sterile enterprise-admin gray, or
  an acquisition funnel aimed at strangers. These are Members, not leads.
- **Don't** be too friendly, pedantic, cluttered, or loud — no cutesy
  mascots, exclamation-point copy, gradient shouting, or option-walls.
- **Don't** put Clash Display on body copy, buttons, inputs, or data — the
  Sky-Voice Rule.
- **Don't** blur panels, stack decorative glass, or add continuous motion
  beyond the shader; no orchestrated page-load sequences
  inside the app.
- **Don't** run the shader in email — the aurora band there is the pre-baked
  CSS gradient, table-safe.
- **Don't** use muted (`oklch(0.74 0.02 250)`) for body prose; it's for
  secondary text only.
