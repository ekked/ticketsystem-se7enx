# Design

`[ChromeSettings] Chrome` chooses the frame of the views:

- `katalyst`: the Katalyst customer console (its rail, top bar and command palette, `design:katalyst/parts/chrome_open.tpl`),
  for a user linked to a Katalyst customer. The views then use only the console's components (`ktl-*` of
  katalyst.css): page head, cards, tabs, table, pills, facts, form fields, buttons.
- `bootstrap5`: the site's Bootstrap 5 design. The views use Bootstrap's components (card, table, badge, btn,
  form-control, form-select, alert, nav-tabs), so colours, fonts and radii follow the site's theme and dark mode follows
  Bootstrap's colour mode (`data-bs-theme` on the page, set by the site). The page is wrapped in
  `<div class="ts-bs container-xl py-4">`, never `.ts-app`, so no frame rule of `ticketsystem.css` applies there;
  `parts/open.tpl` requires `design/standard/stylesheets/ticketsystem-bootstrap5.css` for what Bootstrap has no
  component for (the post thread, the layout grids, the status tones, 44 px controls), written with `var(--bs-*)` only.
  A siteaccess has the design when its `SiteDesign` or `AdditionalSiteDesignList` names one of
  `[ChromeSettings] Bootstrap5Designs[]` (default `bootstrap5`).
- `standard`: the extension's own frame, `design/standard/stylesheets/ticketsystem.css` (`ts-*`), loaded through
  `[StylesheetSettings] FrontendCSSFileList` and `BackendCSSFileList` (it stays loaded in every frame).
- `auto` (default): katalyst for a Katalyst customer, else bootstrap5 on a siteaccess with the Bootstrap 5 design, else
  standard. `bootstrap5` forces the Bootstrap 5 frame (where the design is there; else standard and a debug warning),
  `standard` always gives the extension's own frame. The administration (admin designs) draws its own pages in every case.

Every element carries the three class sets (`ktl-*`, `ts-*` and Bootstrap's); each stylesheet styles only its own
frame (`.ts-app ...`, the few `.ktl-app .ts-*` rules for a post's head and body, `.ts-bs ...`). On a site that loads
Bootstrap's CSS and still draws with another frame (`Chrome=standard`), the Bootstrap classes match too.

The Bootstrap set of each frame class (the table of `tests/ticketsystemBootstrap5TemplatesTest.php`, which checks every
element of the frame templates against it; a template written later carries the set from its first day):

| Frame class | Bootstrap classes added |
|---|---|
| `ts-card` | `card card-body mb-3` |
| `ts-card-head` | `d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3` |
| `ts-pagehead` | `d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3` |
| `ts-h1` | `h3 mb-1` |
| `ts-h2` | `h5 mb-0` |
| `ts-h3` | `h6` |
| `ts-lede` | `text-body-secondary mb-0` |
| `ts-crumbs` | `small mb-2` |
| `ts-grid` | `d-grid gap-3`; columns from `md`/`lg` in `ticketsystem-bootstrap5.css` |
| `ts-fields-2` | `d-grid gap-3` |
| `ts-table-wrap` | `table-responsive` |
| `ts-table` | `table table-hover align-middle` |
| `ts-pill` | `badge rounded-pill`; the tone (`is-ok` …) colours it from `--bs-*-bg-subtle` |
| `ts-badge` | `badge` |
| `ts-btn` | `btn` plus `btn-primary` (`is-primary`), `btn-outline-secondary` (`is-ghost`), else `btn-outline-primary` |
| `ts-field` | `mb-3` |
| `ts-field-error` | `invalid-feedback d-block` |
| `ts-notice` | `alert` plus `alert-danger`, `-success`, `-warning`, `-info` for `is-bad`, `is-ok`, `is-warn`, `is-info` |
| `ts-tabs` | `nav nav-tabs mb-3` |
| `ts-tab` | `nav-link`; the current tab also `active` |
| `ts-muted` | `text-body-secondary` |
| `ts-small` | `small` |
| `ts-actions` | `d-flex flex-wrap align-items-center gap-2` |
| `ts-icon` | `bi` and `bi-<name>` for `ts-bi-<name>`; `ticketsystem-bootstrap5.css` turns the masks off |
| `ts-posts` | `list-unstyled` |
| `ts-rows` | `list-unstyled` |
| `ts-empty` | `text-body-secondary` |
| `ts-pager` | `d-flex flex-wrap gap-2` |
| `ts-choice` | `form-check` |
| `ts-files` | `list-inline` |
| `ts-input`, `ts-textarea` | `form-control`; `form-select` on a select, `form-check-input` on a checkbox or radio |

A label with `for` gets `form-label`; an invalid control keeps `is-invalid`, which Bootstrap uses as well. The templates
of ticketsystem 1.x and the administration (`design/admin4`) are not frame templates and carry no Bootstrap classes.


Rules kept everywhere:

- No `<style>` and no `style=""` in a template. Colours, radii, spaces and sizes are tokens (`--ts-*`), each colour
  with its dark value (`prefers-color-scheme`).
- Mobile first: 16 px text, 44 px controls, the list is a stack of blocks on phones and a table from 720 px, the
  ticket's details move beside the conversation from 960 px (Bootstrap 5 frame: a table that scrolls inside its box,
  details beside the conversation from 992 px). No sideways scroll.
- Plain words, American English, i18n context `extension/ticketsystem`.

Icons:

- Administration (admin4, admin4l): `<span class="a4-icon a4-bi-<name>" aria-hidden="true"></span>` at the start of a
  button or link, from the icons admin4 defines (`components.css`); see [views.md](views.md).
- Standard, Bootstrap 5 and Katalyst frames: `<span class="ts-icon ts-bi-<name> bi bi-<name>" aria-hidden="true"></span>`
  (the Bootstrap 5 frame draws the glyph of the site's Bootstrap Icons, `bi bi-<name>`). The glyphs are
  copies of Bootstrap Icons 1.13.2 (MIT, licence file next to them) in `design/standard/images/bootstrap-icons/`,
  drawn as CSS masks by `ticketsystem.css`, so they take the text colour, follow dark mode and forced colours, and need
  no font. Katalyst's own `ktl-icon` elements stay. A new icon adds its SVG copy and its `.ts-bi-<name>` rule.

The original templates of ticketsystem 1.x (the ticket's full view and edit forms in the administration) are kept in
`design/standard/override/templates`.
