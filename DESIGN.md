---
name: IPCash public site
description: Monumental, centred marketing structure in ink, white and deep green, where the app's own honest interface is the only imagery.
colors:
  ink: "#0E1A16"
  ink-raised: "#17241F"
  ink-control: "#22312B"
  ink-hover: "#24332D"
  white: "#FFFFFF"
  mist: "#F3F6F4"
  mist-deep: "#E8EEEA"
  line: "#E2E8E5"
  field-border: "#8A9893"
  slate: "#5E6B66"
  on-dark: "rgba(255,255,255,0.78)"
  green: "#00804A"
  green-deep: "#05613A"
  mint: "#DDF5EA"
  sun: "#F5B544"
  danger: "#B3261E"
  pending-wash: "#FFF1D6"
  pending-dot: "#B7790F"
typography:
  display:
    fontFamily: "Albert Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(42px, 6.2vw, 80px)"
    fontWeight: 600
    lineHeight: 1.02
    letterSpacing: "-0.035em"
  headline:
    fontFamily: "Albert Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(32px, 4.4vw, 56px)"
    fontWeight: 600
    lineHeight: 1.06
    letterSpacing: "-0.03em"
  title:
    fontFamily: "Albert Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif"
    fontSize: "20px"
    fontWeight: 600
    lineHeight: 1.25
    letterSpacing: "-0.01em"
  lede:
    fontFamily: "Albert Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(18px, 1.6vw, 21px)"
    fontWeight: 400
    lineHeight: 1.5
  body:
    fontFamily: "Albert Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif"
    fontSize: "17px"
    fontWeight: 400
    lineHeight: 1.55
  figure:
    fontFamily: "Albert Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif"
    fontSize: "40px"
    fontWeight: 700
    lineHeight: 1.1
    letterSpacing: "-0.03em"
    fontFeature: "tnum"
  label:
    fontFamily: "Albert Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif"
    fontSize: "13px"
    fontWeight: 600
    lineHeight: 1.3
rounded:
  tag: "6px"
  chip: "10px"
  control: "12px"
  row: "14px"
  card: "18px"
  media: "24px"
  round: "50%"
spacing:
  gutter: "24px"
  grid-gap: "20px"
  card-pad: "28px"
  container: "1200px"
  container-narrow: "760px"
  section: "clamp(72px, 9vw, 128px)"
  section-tight: "clamp(48px, 6vw, 80px)"
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.white}"
    rounded: "{rounded.control}"
    padding: "13px 24px"
    height: "48px"
  button-primary-hover:
    backgroundColor: "{colors.ink-hover}"
  button-primary-on-field:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
  button-primary-on-field-hover:
    backgroundColor: "{colors.mint}"
  button-ghost:
    backgroundColor: "transparent"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "13px 24px"
    height: "48px"
  button-ghost-hover:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.white}"
  segmented-option:
    backgroundColor: "transparent"
    textColor: "{colors.white}"
    rounded: "{rounded.control}"
    padding: "10px 20px"
    height: "44px"
  segmented-option-selected:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
  input-field:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "14px 16px"
    height: "50px"
  ui-panel:
    backgroundColor: "{colors.green-deep}"
    textColor: "{colors.white}"
    rounded: "{rounded.media}"
    padding: "28px 22px 22px"
  receipt:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.media}"
    padding: "24px"
    width: "400px"
  transaction-row:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.row}"
    padding: "12px 14px"
  demo-tag:
    backgroundColor: "{colors.mist-deep}"
    textColor: "{colors.slate}"
    typography: "{typography.label}"
    rounded: "{rounded.tag}"
    padding: "4px 8px"
  store-badge-soon:
    backgroundColor: "transparent"
    textColor: "{colors.ink}"
    rounded: "{rounded.row}"
    padding: "10px 22px 10px 18px"
    height: "56px"
  cta-band:
    backgroundColor: "{colors.green-deep}"
    textColor: "{colors.white}"
    rounded: "{rounded.media}"
---

# Design System: IPCash public site

## Overview

**Creative North Star: "The Monument and the Receipt"**

The site is built from two scales that never blur. The monument: very large, tight, centred Albert Sans headlines over full-bleed sections that alternate white, mist, ink and deep green, with generous vertical air. The receipt: small, exact, app-sized fragments rendered in HTML (balance panels, transaction rows, an operation receipt, a pocket meter, a currency converter, a sessions list) that carry all of the imagery. The structure borrows the restraint of Revolut's marketing site; the colour and the content are IPCash's own.

Every fragment proves a rule rather than decorating a section: a transfer only reads "Confirmée" once confirmed, fees sit above the total before any button, and every fragment carries a visible "Exemple" tag. There are no photos, no illustrations, no gradients, and no grid of icon cards; secondary content is set as hairline-ruled text lists. Motion explains state: the home cards rise once on load, the receipt settles from "En cours" to "Confirmée", the segmented control slides, pockets fill to their amount, and blocks get one soft entrance. Reduced motion removes the movement and keeps the states.

The logo mark is the owner's solid #324CFE tile, used at 32px with a 9px radius in the header and footer. It is a brand asset placed outside the site palette by decision: it is never sampled for UI colour, fields or accents.

**Key Characteristics:**
- Centred, monumental headings (up to 80px, -0.035em tracking) over full-bleed colour fields.
- Product UI fragments as the only imagery, each tagged "Exemple".
- Three surface families: white/mist, ink, deep green; sun yellow only as a media field.
- Rounded rectangles everywhere (12 / 18 / 24px); circles only for icon wells and status dots.
- Soft, long, low-opacity drop shadows only beneath floating UI fragments.
- One opening moment, one signature status animation, quiet state changes, all reduced-motion safe.

## Colors

A quiet, near-monochrome ink-and-white system in which deep green is the only field colour with brand weight and sun yellow appears only behind UI fragments.

### Primary
- **Forest Field** (green-deep): full-bleed section fields, the closing call-to-action band, the central hero panel, pocket meter fill and pocket names; white text on it reads at 7.5:1.
- **Action Green** (green): check marks in rule lines, confirmed status dots, step numerals, incoming amounts, inline links in forms and legal copy, and the global focus ring; 5:1 on white, so it is safe as text.

### Secondary
- **Mint** (mint): the light partner of green. Pocket cards, transaction icon wells, the "Actif" session state, success alerts, and the hover state of white buttons on dark fields.
- **Sun** (sun): a media field only, behind one hero panel and one feature visual, with ink text on top. Never used for text, borders or controls.

### Neutral
- **Ink** (ink): body text, primary buttons, dark sections, the footer and the ink media field.
- **Raised Ink** (ink-raised): cards sitting on an ink section (service status columns).
- **Control Ink** (ink-control): footer social buttons.
- **Ink Hover** (ink-hover): hover state for ink buttons and live store badges.
- **Mist** (mist) and **Deep Mist** (mist-deep): alternate section background, form card, FAQ toggle wells, fx rows; deep mist for the current nav item, light segmented track and neutral tags.
- **Line** (line): 1px dividers in the header, receipts, sessions and FAQ.
- **Field Border** (field-border): input borders and the dashed "Bientôt" store badge; 3:1 on white.
- **Slate** (slate): secondary copy, ledes on inner pages, receipt labels; 5.6:1 on white.
- **On Dark** (on-dark): secondary copy on ink and green fields.

### Semantic
- **Danger** (danger): form error borders and messages, "Révoquer" session action, the block-card confirmation button.
- **Pending** (pending-wash with pending-dot): the "En cours" status dot only.

### Named Rules
**The Three Fields Rule.** A section background is white, mist, ink or deep green. Nothing else fills a full-bleed band.

**The Sun Stays Behind Glass Rule.** Sun yellow only ever sits behind an app fragment inside a 24px media panel.

**The Foreign Mark Rule.** The #324CFE logo tile is the logo and nothing else; no blue or violet enters the interface.

## Typography

**Display Font:** Albert Sans (with -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif)
**Body Font:** Albert Sans (same stack)

**Character:** One grotesk family carries everything; hierarchy comes from size, weight and very tight negative tracking at the top of the scale, not from a second face. Albert Sans is currently loaded from Google Fonts at weights 400, 500, 600 and 700; self-hosting is pending the owner's permission.

### Hierarchy
- **Display** (600, clamp(42px, 6.2vw, 80px), 1.02): page H1, centred, balanced, max ~980px. Compact inner pages (contact, legal) step down to clamp(38px, 5vw, 60px).
- **Headline** (600, clamp(32px, 4.4vw, 56px), 1.06): section H2, usually centred over a short slate paragraph (19px). Feature deep dives use clamp(30px, 3.6vw, 44px); the security timeline uses clamp(22px, 2.4vw, 28px).
- **Title** (600, 20px, 1.25): H3 in lists, steps and status columns (18 to 24px by context).
- **Lede** (400, clamp(18px, 1.6vw, 21px), 1.5): one-paragraph subtitles, max 640px.
- **Body** (400, 17px, 1.55): running copy; legal pages use 1.7 line height inside a 760px column.
- **Figure** (700, 40px, tabular numerals, -0.03em): amounts inside fragments, 34 to 46px by fragment. The loaded font files stop at discrete weights, so figures use 700, the heaviest loaded weight.
- **Label** (600, 12 to 14px): demo tags, chips, status rows, footer column headings. Sentence case, no uppercase tracking.

### Named Rules
**The Tabular Money Rule.** Every amount, rate, time and percentage uses tabular numerals.

**The No Eyebrow Rule.** Headlines stand alone; nothing small and tracked sits above them.

## Layout

A centred, single-axis composition. Content sits in a 1200px container with 24px gutters (760px for legal text and mission copy). Sections breathe with clamp(72px, 9vw, 128px) vertical padding, or clamp(48px, 6vw, 80px) for tight sections. Section heads are centred, max 760px wide, with 48px below.

The home hero stacks headline, lede, store badges and a dark button, then a three-column stage of UI panels (1fr 1.1fr 1fr, bottom-aligned, centre panel taller at 480px against 420px). Below 860px the stage becomes a horizontal scroll-snap row at 88% card width, centre panel first. Two-column text/visual splits use gap clamp(40px, 6vw, 96px) and collapse to one column at 860px; feature deep dives alternate sides. Grids use a 20px gap. The header is 72px tall, sticky, translucent white with a blur; the desktop nav hides at 900px in favour of a 48px menu toggle.

## Elevation & Depth

The page itself is flat: depth comes from colour fields, not shadows. Only floating app fragments and the download menu cast shadows, and those shadows are long, soft and pulled in by a negative spread so they read as a lift off the field rather than a frame.

### Shadow Vocabulary
- **Receipt lift** (`box-shadow: 0 40px 80px -40px rgba(0,0,0,0.6)`): the operation receipt on the ink section.
- **Pocket lift** (`box-shadow: 0 40px 80px -40px rgba(0,0,0,0.5)`): the pocket card on the green section.
- **Paper lift** (`box-shadow: 0 40px 80px -48px rgba(14,26,22,0.45)`): white fx and sessions cards on light grounds; `0 24px 48px -32px rgba(14,26,22,0.35)` inside the security timeline.
- **Row lift** (`box-shadow: 0 8px 20px -14px rgba(14,26,22,0.4)`): white transaction rows inside hero panels.
- **Menu** (`box-shadow: 0 18px 36px -16px rgba(14,26,22,0.3)`): the header download menu.

### Named Rules
**The Only Fragments Float Rule.** Sections, cards, buttons and lists never cast shadows; only app fragments and menus do.

## Shapes

Softly squared rectangles throughout, sized by role: 12px for every control (buttons, inputs, segmented options, alerts), 14px for rows and store badges, 18px for content cards, 24px for media panels, receipts and the closing band. Tags are 6px, chips and nav hovers 10px. Circles are reserved for icon wells, currency discs, PIN dots and status dots. Hairline rules (1.5px ink, or 55% white on fields) separate list items in place of card boxes. Nothing is pill-shaped.

## Components

### Buttons
- **Shape:** gently squared (12px), 48px minimum height, 42px for the small size.
- **Primary:** ink fill, white text, 600 weight at 16px, 13px by 24px padding; hover lightens to ink hover; active nudges down 1px.
- **Ghost:** transparent with a 1.5px ink border; hover fills ink with white text.
- **On fields (ink, green, CTA band):** primary inverts to white with ink text, hovering to mint; ghost becomes white text with a 70% white border.
- **Focus:** a 2.5px green outline at 3px offset, white on dark and green fields.

### Segmented control
The signature control under each visual. A 6px padded track (16px radius, 10% white on dark fields, deep mist on light) holding 44px options at 12px radius; the selected option is white with ink text on dark, ink with white text on light. It switches the fragment above it as an ARIA tab list.

### Operation receipt
A 400px white sheet at 24px radius: slate title with "Exemple" tag, a large tabular amount, a ruled definition list where fees appear before the total, then two status steps. On first view, under the Transfert / Dépôt / Retrait control, it starts at "En cours" (amber dot) and settles once to "Confirmée" (green dot with check) after 1.6s; reduced motion shows the settled state directly.

### UI panels and media fields
Tall 24px-radius panels in green-deep, ink or sun that hold a label, a large figure, a chip and white transaction rows. Feature deep dives reuse the same fields at 440px minimum height. Every fragment carries a demo tag.

### Transaction row
White 14px-radius row: a 36px mint circle with a green-deep SVG icon, a 14px title with slate sub-line, and a tabular amount, green when incoming.

### Hairline text list
The replacement for icon cards. Two or three columns of items, each opened by a 1.5px ink rule, a 21px title and slate copy; a small "Bientôt" tag (deep mist, 6px radius) marks partner-dependent services.

### Inputs / Fields
- **Style:** white fill, 1.5px field-border stroke, 12px radius, 14px by 16px padding, 50px minimum height, 15px 600 labels above.
- **Focus:** 2.5px green outline at 1px offset, border shifts to ink.
- **Error:** danger border and a 14px 600 danger message.

### Store badges
56px ink badges at 14px radius with an SVG store logo. While no store link exists they render as non-clickable dashed field-border outlines reading "Bientôt sur", inverted to white on dark fields.

### Navigation
Sticky translucent header; ink logo wordmark (21px, 700); 15.5px 500 links with a 10px-radius mist hover and deep-mist current state. Mobile: a three-bar toggle morphing to a cross, opening a full-width list of 17px links with mist dividers. Footer: ink field, five-column grid, on-dark column headings at 14px.

### Service status
No site-wide banner (removed by the owner on 2 December 2026). The not-yet-open status lives in the FAQ answer "IPCash est-il déjà disponible ?", on the legal notice, and in the dashed "Bientôt" store badges.

### Motion
- **Opening:** the three home cards rise 56px once on load (0.9s, centre card first, 200ms to 460ms delays); a plain fade under reduced motion.
- **Segmented control:** one fill slides between options (0.35s); the new panel fades in from 10px.
- **Receipt:** the amber dot pulses while "En cours", then the green check scales in (0.35s).
- **Pockets:** the meter fills (0.8s) and the amount counts up (0.6s), ending on the exact written value.
- **Feedback:** hovering a home card lifts its transaction rows 3px; FAQ answers open over 0.35s where the browser can animate auto height; the header gains a shadow once scrolled; footer links fade their underline in.

## Do's and Don'ts

### Do:
- **Do** set H1 and H2 centred in Albert Sans 600 with negative tracking (-0.035em and -0.03em).
- **Do** illustrate with HTML app fragments on green-deep, ink or sun 24px panels, each tagged "Exemple".
- **Do** show fees before totals and pending before confirmed in every money fragment.
- **Do** keep controls at 12px radius and 44px or more of hit area.
- **Do** use tabular numerals for every amount, rate and time.
- **Do** honour prefers-reduced-motion on every entrance and on the receipt animation.
- **Do** use inline SVG icons drawn at a 2px stroke.

### Don't:
- **Don't** use purple or blue-violet gradients, or any background gradient.
- **Don't** make pill-shaped buttons.
- **Don't** show invented metrics, reviews, customer counts or ratings.
- **Don't** use emoji or icon fonts; SVG only.
- **Don't** put em or en dashes in copy.
- **Don't** add scroll animation beyond the single soft entrance (a 12px fade-up for text, a 28px rise at 0.98 scale for fragments, list stagger capped at 120ms). No parallax, no hover effect on non-interactive text.
- **Don't** use photos or AI-generated imagery.
- **Don't** build grids of icon cards; use hairline text lists.
- **Don't** sample the #324CFE logo tile for any interface colour.
- **Don't** set small tracked labels or eyebrows above headlines.
