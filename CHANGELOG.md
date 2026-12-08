# Changelog

All notable changes to CPH Elements are documented here. Versions correspond to GitHub releases (used by the in-plugin updater).

## [1.14.1] — 2026-12-08

### News Grid
- **Text-only posts:** when a post has no featured image, the card, featured block and list row no longer render an empty image box. New modifier classes `cph-news-card--no-image`, `cph-news-featured__card--no-image`, `cph-news-list-item--no-image` close the layout up around the text.
- **Fix:** List view toggle and Load More threw `btiNewsGridData is not defined`. The AJAX data was localized at the same `wp_enqueue_scripts` priority (60) the loader uses to register the script, so it ran first and was dropped; it now runs at 61.

## [1.14.0] — 2026-10-26

### Gallery Slider (element 1.5.0)
- **New: Show Play/Pause Button** (`show_playpause`, Behavior tab, visible only when Autoplay is on). Default `yes`, so existing sliders keep the button; uncheck to hide it per instance. With the button hidden, reduced-motion visitors get a slider that starts paused and can only be advanced manually.

## [1.13.0] — 2026-07-27

### Gallery Slider (element 1.4.0) — Accessibility
Addresses two accessibility-audit failures: the slider was a focusable element with no role or accessible name, and autoplaying sliders had no way to stop the motion (WCAG 2.2.2 "Pause, Stop, Hide", Level A).

- **New: Pause/Play button** — rendered inside `.cph-gallery-slider__nav` (between the prev/next arrows) **only when Autoplay is on**, so sliders without autoplay are unchanged. Toggling it stops/starts the autoplay timer and swaps its icon, `aria-label` ("Pause slideshow" / "Play slideshow"), and `aria-pressed`. An explicit pause outranks pause-on-hover — leaving the slider no longer restarts a slideshow the visitor deliberately stopped.
- **Reduced motion** — when the visitor's system asks for reduced motion, autoplay now starts **paused** with the button already in its play state, instead of moving on its own.
- **New: Accessible Label** (`aria_label`, Extra tab) — the name screen readers announce for the carousel, e.g. "Amenities photo gallery". Blank falls back to "Image gallery".
- **Carousel semantics** — the wrapper carries `role="region"`, `aria-roledescription="carousel"` and the accessible label (it was already made focusable via `tabindex="0"` for keyboard arrow-key navigation, but had neither role nor name). Each real slide carries `role="group"`, `aria-roledescription="slide"` and an "N of M" label.
- **Off-centre slides are hidden from assistive tech** — only the centred slide is exposed; the rest (and every infinite-loop clone) get `aria-hidden` plus `inert` where supported, so a keyboard user can't tab into content they can't see. Attributes only — slide transforms are untouched.
- **Pagination dots** are no longer mis-typed as a `tablist`/`tab` set (there are no tab panels). The container is a labelled `role="group"` and each dot reports its state with `aria-pressed` instead of `aria-selected`. Existing "Go to slide N" labels are unchanged.
- Decorative arrow SVGs are now `aria-hidden="true" focusable="false"`.
- Button styling reuses the arrows' colour scheme via new `--arrow-color` / `--arrow-outline-color` / `--arrow-bg-color` custom properties on the wrapper, and matches the arrows' height at every breakpoint (always circular, so it reads as secondary next to the 140×50 pill). Visible `:focus-visible` outline included.

## [1.12.0] — 2026-07-07

### Portfolio Grid — Logo Max Height control
- **New: Logo Max Height** (Style tab → Logo) — caps logo height while preserving aspect ratio, so tall/narrow logos no longer blow out the card. Renders as a `--logo-max-height` CSS var (defaults to `none` when blank — existing grids render identically). Relabeled "Logo Width" → "Logo Max Width" for clarity. *(Entry backfilled 2026-07-27 — released without a changelog entry.)*

## [1.11.0] — 2026-07-02

### New element: Mira Mar Animated Hero (element 1.0.0)
- **`[miramar_animated_hero]`** — layered CSS-only animated hero ported from the Mira Mar brochure design export: gradient sky, two drifting cloud bands (seamless 3-tile loop), bird flock pass, building facade cutout, and logo. No JavaScript; respects `prefers-reduced-motion` (animations off, birds hidden).
- Params: **Show Birds** / **Show Logo** (yes/no), **Cloud Drift Duration** (default 90s), **Bird Pass Duration** (default 60s; flock visible for the first 60% of the cycle), **Max Width** (empty = fill column), extra class.
- Authored on a 1140×1419 stage and converted to percentage-based positioning (`aspect-ratio` wrapper) so it scales fluidly at any width. All img sizing rules carry `!important` — Salient's `.row .col img:not([srcset]) { width: auto }` and `.main-content img { height: auto }` otherwise force natural image sizes (clouds crop with a hard line at the band edge).
- Site-specific artwork ships in the element's `assets/img/` — allow-list `animated-hero` only on Mira Mar (`wp-content/cph-config.php`).

## [1.10.0] — 2026-07-02

### Gallery Slider (element 1.3.0) — Image captions
- **New: Show Caption** (Content → Captions) — displays each image's Media Library caption on its slide (CPT source uses the featured image's caption). Images without a caption render without one.
- **Caption Placement** — *Below Image (outside)*: caption sits under the image (default 10px gap); the rounded clip moves to a new `.cph-gallery-slider__media` wrapper so the caption isn't clipped, and the image area flexes to fit within the carousel height. *Over Image (overlay)*: caption overlays near the bottom (default 20px from bottom/side edges), white with a soft text shadow.
- **Caption Alignment** — left / center / right.
- **Caption Tag** — p (default), span, or h1–h6 (whitelisted; inherits the theme's styling for the chosen tag).
- **Caption Color / Font Size / Offset** — optional overrides; blank inherits the theme (color/size) or the placement default (offset). All emitted only when set.
- Implementation: with captions **off**, slide markup and CSS are byte-identical to 1.9.6 (no `__media` wrapper). Captions live inside the slide so infinite-loop clones carry them automatically; `pointer-events: none` keeps drag/swipe working over the caption.

## [1.9.6] — 2026-06-23

### Gallery Slider (element 1.2.3) — Arrow Size control
- **New: Arrow Size (height)** — responsive (Desktop / Tablet / Phone) — under Navigation → Arrow Buttons. Sets the arrow button **height**; width follows each shape's aspect ratio (pill `140:50`, circle/minimal `1:1`) so the SVG glyph never distorts. Accepts any CSS length (`px`, `vw`, `vh`, `rem`, …); blank = each shape's prior default (pill 50px, circle 50px, minimal 40px). Tablet inherits desktop, phone inherits tablet.
- Implementation: per-shape sizing is now `height: var(--arrow-size, <default>)` + `aspect-ratio` + `width: auto` instead of hard-coded `width`/`height`. The fixed responsive breakpoint sizes (1440+, ≤999px, ≤690px) became `var(--arrow-size, <original-px>)` fallbacks, so sliders that don't set a size render byte-identically, while a set size carries through all breakpoints. `--arrow-size` is only emitted when set.

## [1.9.5] — 2026-06-22

### Icon Grid (element 1.1.0)
First substantive update to the Icon Grid since launch — a column-layout bugfix plus links, a sub-label, a hover animation, and theme-driven typography.

- **Fixed: columns collapsed to one-per-row.** When an `el_class` containing `icon-` (e.g. the natural `icon-grid`) was added, Salient's bundled FontAwesome rule `[class*=" icon-"] { display: inline; }` overrode the grid container's `display: grid`, dropping every item onto its own row. The container rule is now `div.cph-icon-grid` (specificity (0,1,1)) so the grid layout always wins.
- **New: Sub Label** (`sub_label`) — optional second line below the main label (e.g. "10 MILES"), with its own color, font size, and top margin (the latter independent of the icon↔label gap).
- **New: per-item Link URL** (`url`) + **Open in New Tab** (`url_blank`) — makes the whole cell a link (`<a>` wrapper, `rel="noopener noreferrer"` when opening a new tab).
- **New: Hover Animation** (`hover_animation`) — None / **Zoom Icon on Hover** (icon scales to 1.08 on hover/focus, 0.4s ease). Best paired with linked cells.
- **Theme-driven typography.** The label font was hard-coded to `area-normal`; it now defaults to `inherit` (picks up the theme font) with an optional **Label Font Family** override. Added **Font Weight** (dropdown) and **Letter Spacing** controls for both the label and sub-label.
- Implementation: cell content is now wrapped in `.cph-icon-grid__inner` (renders as `<a>` when linked, else `<div>`), and label + sub-label sit in a `.cph-icon-grid__text` block so sub-label spacing is independent of the flex gap. All new styling is driven by CSS custom properties that only emit when set, so existing grids are unchanged.

## [1.9.2] — 2026-06-21

### Gallery Slider (element 1.2.2) — infinite loop bugfixes
Fixes a regression in the true infinite loop (1.9.0) where reaching the wrap point could leave the carousel showing an empty centre until the next click.

- **Fixed: empty slide / stall at the loop wrap.** The seamless recenter repositioned the track but the wrap animation's in-flight per-slide opacity/transform tweens (targeting the clone) could win the render-tick race and re-apply the clone's "active" styling — leaving the lit slide off-screen and the centre empty until the next interaction. The recenter now kills those in-flight tweens before restyling. (Race-dependent, which made it intermittent.)
- **Fixed: excessive blur on off-screen clones.** With `enable_blur` on, every slide got `blur(blurAmount × distance)`; the loop clones pushed that to huge radii on full-size images, thrashing the GPU during the wrap. Slides beyond the visible window (±2) are now hidden cheaply with no blur/shadow — also a general performance win.
- **Fixed: resize could strand the track.** A viewport resize mid-transition (relevant when slide width is a %) was blocked by the animation guard, leaving the track at the old geometry. Resize now kills any in-flight tween, recenters, and repositions unconditionally.
- Loop clone images load eagerly (they share the real slides' URLs, so it's effectively free from cache) so a wrap is never blank.

## [1.9.0] — 2026-06-21

### Gallery Slider (element 1.2.0)
- **True infinite loop is now the default.** Previously, advancing past the last slide rewound the track all the way back to the first slide (a visible reverse sweep). The loop now continues seamlessly in the same direction — the first slide enters from the trailing edge — by cloning a full set of slides on each side and silently recentering after a move crosses into the clone buffer. Applies to arrows, autoplay, keyboard, pagination, and drag/swipe.
- **New: Infinite Loop Rewind** (`infinite_rewind`) — checkbox in the Behavior tab (shown when Infinite Loop is on, off by default). Restores the legacy rewind behavior for anyone who prefers it.
- Clones are marked `aria-hidden` and stripped of `data-index`; pagination dots still map 1:1 to the real slides.
- No change when Infinite Loop is off (non-looping clamp behavior is unchanged).

## [1.8.0] — 2026-06-21

### Gallery Slider (element 1.1.0)
- **New: Arrow Layout** (`arrow_layout`) — dropdown in the Navigation tab (shown when Navigation Style is Arrows or Both). **Overlay (Sides)** is the default and keeps the existing behavior (arrows over the left/right edges of the images). **Below Slider (Centered)** places the two arrow buttons in a centered row beneath the carousel.
- **New: Arrow Gap** (`arrow_gap`, default `16px`) — spacing between the two arrow buttons, shown only when Arrow Layout = Below.
- In Below layout, the existing **Arrow Position** value (responsive) controls the space between the slider and the arrow row (margin-top); in Overlay it still controls distance from the edge.
- Implementation: arrows are now wrapped in a `.cph-gallery-slider__nav` container (`display: contents` in overlay mode, so overlay positioning is unchanged); below mode moves clipping/height onto the viewport so the wrapper can grow. Fully backward-compatible — existing sliders default to Overlay.

## [1.7.2] — 2026-06-20

### File Download Card (element 1.2.2)
- **New: Action icon displays on hover** (`icon_on_hover`) — checkbox at the bottom of the Display Options tab, checked by default. When checked, the preview action icon (play / download / search / link arrow) fades in only on hover (existing behavior). Uncheck to keep the icon visible at all times — useful for video cards so visitors can distinguish videos from files at a glance.

## [1.7.1] — 2026-06-17

### File Download Card (element 1.2.1)
- **New: Extra Text** (`extra_text`) — optional text field for Link cards, rendered in the slot where file type/size appears on download cards so link cards line up with file cards in a row. Link mode only.

## [1.7.0] — 2026-06-17

### File Download Card (element 1.2.0)
- **New: Card Type** — `card_type` param toggles the card between **File Download** (existing behavior) and **Link** (links the user to another page or website)
- **New: Link mode fields** (shown only when Card Type = Link):
  - `link_url` text field — replaces the file picker; accepts relative paths (`/residences/`) or full URLs
  - `link_target` — Same Tab / New Tab; applies to both the button and the preview image
  - `is_external` checkbox — adds an outbound (↗) arrow icon to the button and preview-image overlay to signal the link leaves the site (internal links use a → arrow)
- New-tab links get `rel="noopener noreferrer"`; external same-tab links get `rel="noopener"`
- File picker, Preview Image Click Action, and file meta (type • size) now hide in Link mode; FancyBox is no longer enqueued for link cards
- File Download mode is unchanged

## [1.6.0] — 2026-06-08

### Arrow Button (new element 1.0.0)
- **New element** `cph_arrow_button` — pill-shaped outlined arrow link button, rebuilt as a standalone element (self-contained, no longer dependent on Portfolio Grid's `.cph-card__arrow` CSS)
- **Controls:** Link (`vc_link`), accessible label, alignment, pill width, stroke width, color, hover color, and hover effect (slide / grow / none)
- **Spacing & Transform** — reuses Salient's native Row controls (`SalientWPbakeryParamGroups::spacing_group()` + the Row Transform block) for responsive Padding, Margin, and Transform (Translate X/Y, Scale, Rotate) with the device toggle and constrain locks
- **Admin:** dedicated `arrow-button-admin.js` reproduces Salient's `createDeviceGroup()` wrap-and-toggle for this element's panel, since Salient only wires those groups for `vc_row`/`vc_section`/`vc_column`
- Hover color applied via explicit SVG `stroke` (immune to theme `a:hover` rules); responsive spacing emitted as per-instance scoped CSS at Salient's 999px/690px breakpoints

## [1.5.0] — 2026-06-05

### File Download Card (element 1.1.0)
- **New: Image Position** — 9-way `object-position` control (`image_position` param) for the cover-fit preview image; Center Center default
- **New: Preview Image Click Action** — `image_click` param: `lightbox` (default) or `download` (ported from the Mira Mar salient-child theme version)
- **New: Video preview support** — MP4/MOV/WEBM/OGG/AVI files get a play-icon overlay and open in a FancyBox video player (ported from theme version)
- **New: Title auto-populate** — admin JS that fills the Title field from the selected filename was missing from the plugin port; restored as `assets/js/file-download-card-admin.js`
- **Fix:** meta line separator rendered as literal `&bull;` text (double-escaped entity); now a literal `•`

### Core
- **New: site-level config** — `wp-content/cph-config.php` is now checked before the plugin-dir copy for the element allow-list. Site-specific, survives plugin updates, and works with symlinked dev installs
- `cph-config-sample.php` element list updated to all 13 current elements

## [1.4.0] — 2026-06-03

### Features
- **Team Grid + Horizontal Scroller:** per-member "Don't link this profile" checkbox; members with no Biography automatically non-clickable
- **Portfolio Grid:** Card Label feature (per-post meta box, per-slot toggles, custom location text); category and status filters now multi-select
- **Stats Bubbles:** Auto Bubble Size mode

### Fixes
- **Stats Grid:** dividers now render correctly for 2, 3, and 4 columns
- **Team popup:** removed doubled paragraph spacing in bio content

## [1.3.2] — 2026-03-27

### Fixes
- Portfolio grid filters: cards with GSAP entrance animations stuck at opacity 0 after filtering
- Loading spinner visibility on card image containers

### New
- Loading spinner overlay on masonry cards and zigzag image panels
- GitHub updater prefers attached .zip assets over zipball for correct directory naming

## [1.0.0] — 2026-01-27

Initial release with 10 WPBakery elements and auto-discovery loader.
