# Handoff: scaffold `rm-portfolio` theme

**Target:** this directory (`rm-portfolio`)  
**Reference pattern (do not copy styles/product markup):**  
`C:\Users\Monotone MSI\Local Sites\namefcu\app\public\wp-content\themes\namefcu`  
**Goal:** Scaffold an empty WordPress theme that reuses namefcu’s **architecture** (asset pipeline, class bootstrap, FSE chrome wiring, site options, CSS methodology). No namefcu visual design, no credit-union content.

This folder is **greenfield** (empty aside from this handoff). Delete or archive this file after scaffold is done if you prefer a clean theme root.

---

## Locked product decisions

1. **Same methodology as namefcu:** pages/CPT-first, **no blog**. Keep Theme behavior that removes Posts from admin, reorders Pages/Media, disables comments.
2. **Port almost whole** (rename namespace/slug): `Constants`, `Theme`, `Assets`, site-options ACF class (rename from hub), `Header`, `Footer`, `functions.php` glob load, FSE `templates/` + template-part HTML shells.
3. **`Constants::GOOGLE_FONTS_CSS`:** keep the constant **slot**, value **empty string** until fonts chosen.
4. **Add `Constants::SLUG`** (e.g. `rm-portfolio`). Drive all script/style handles and options menu slug from it (`toplevel_page_{slug}`).
5. **Assets:** keep dequeue of WP global styles + `wp-block-library` / `wp-block-library-theme` (theme owns front CSS).
6. **Rename hub → site options** everywhere (folders, handles, class name, comments). No “hub” wording.
7. **Do not port namefcu CSS/JS file contents.** Empty or comment-only stubs + manifests only.
8. **Do not port** namefcu `header-content.php` / `footer-content.php` product markup, ACF JSON field groups, newsletter templates, or other site-specific classes beyond the list above (optional: thin `Editor_Mce` only if needed for `.flow` in classic editor later; skip day one unless required).

---

## Namespace / naming

| Item | Value |
|------|--------|
| Theme folder | `rm-portfolio` |
| PHP namespace | `Rm_Portfolio` (or consistent equivalent; pick one and stick) |
| Text domain / `Constants::SLUG` | `rm-portfolio` |
| Options menu slug | same as `SLUG` |
| Site options assets | `assets/src/admin/site-options/` (not `hub/`) |
| Handles | `{slug}`, `{slug}-fonts`, `{slug}-admin`, `{slug}-site-options`, etc. |

Reference implementation paths under namefcu:

- `classes/class.assets.php`
- `classes/class.constants.php`
- `classes/class.theme.php`
- `classes/class.acf-options-hub.php` → become site-options class
- `classes/class.header.php` / `class.footer.php` (wiring only)
- `functions.php` (glob `classes/class.*.php`)
- `assets/src/**` structure + manifests (`index.php` returning file lists)
- `templates/*.html`, `parts/*.html` FSE shells

---

## Parts architecture (chrome only)

**Theme `parts/` = site chrome**, not page body.

```
parts/
  header/
    header.php          ← assembler only (require atoms)
    logo.php            ← stub / example
    site-name.php       ← stub
    nav.php             ← stub
  footer/
    footer.php          ← assembler only
    …                   ← stub atoms as needed
```

Rules:

- Header/Footer **classes** only swap `core/template-part` → require the **assembler**.
- Assemblers only `require` atoms.
- **One concern per file.** No fat monolithic content files with buried helpers.
- Page **main content** will be **ACF blocks** later (not theme parts). Do not scaffold page-body parts.

### Options example (for agents)

Header/footer stubs must include **one commented or minimal example atom** showing:

- Read from ACF options (`get_field( …, 'option' )`) when ACF present
- **Fail empty** if missing (no invented defaults / Fail Fast)
- Proper escaping
- No namefcu field names copied as real product fields; use clearly labeled placeholders like `example_footer_tagline` in comments

---

## CSS methodology (mandatory for this theme)

1. **Shared components** for reusable elements (`assets/src/css/components/`, utilities, base, typography, layout).
2. **One shared owl flow** in theme utilities (port the *pattern* from namefcu `assets/src/css/utilities/_utilities.css`: `.flow`, `.flow-off`, plus cluster/stack/container as empty or minimal stubs). Do **not** duplicate flow inside future block plugins unless enqueue forces it; prefer theme as source of truth.
3. **Block CSS later:** only when **structurally specific** to that block. Blocks use shared classes (`flow`, `button`, etc.) in markup. No per-block restyling of shared atoms.
4. Day one: manifests + **comment-only / empty** CSS stubs. No namefcu visual tokens/colors/components content (variables file may define empty or minimal structural custom props like `--flow-space` so `.flow` is valid).

Also stub: `assets/src/css/editor-extra/` (strict manifest like namefcu Assets expects).

Admin: `assets/src/admin/css` + `js` stubs; `admin/site-options` CSS/JS stubs (empty/comment).

**Do not** hand-write `assets/build/` — runtime build via Assets on page load (same as namefcu).

---

## Day-one file checklist (minimum)

- [ ] `style.css` theme header
- [ ] `functions.php` class glob
- [ ] `classes/class.constants.php` (paths + empty fonts + `SLUG`)
- [ ] `classes/class.theme.php` (supports + posts/comments admin behavior)
- [ ] `classes/class.assets.php` (adapted: slug, site-options, dequeue)
- [ ] `classes/class.acf-site-options.php` (or similar name; register ACF options page with `SLUG`)
- [ ] `classes/class.header.php` / `class.footer.php` (wiring + skip link)
- [ ] `templates/` minimal FSE HTML (`index`, `page`, …)
- [ ] `parts/header.html` / `footer.html` FSE shells + PHP assembler/atoms stubs under `parts/header/`, `parts/footer/`
- [ ] `assets/src/...` tree + manifests + empty stubs
- [ ] No real namefcu CSS/JS/ACF JSON product data

---

## Out of scope (this scaffold)

- Designing portfolio visuals or choosing fonts
- Implementing real ACF field groups / block plugin
- Copying namefcu component CSS paint
- Blog / posts UI
- Anything under namefcu `legacy-reference` (do not open)

---

## Suggested skills

- Project **Fail Fast** / no invented defaults (if present in rusmiller rules)
- **responsive-css** when any real CSS rules are added (stubs/comments OK without full skill pass; first real rules → invoke skill)
- Asset violation protocol if editing PHP that enqueues assets (no jQuery, no inline script/style)
- **handoff** / plan-scope if a written plan file is created first

---

## Success criteria

Theme activates on rusmiller Local site. Assets class runs without fatals (debug or build path). Editor styles register. Admin site-options screen registers when ACF active. Header/footer template parts resolve to PHP assemblers with empty/example atoms. No namefcu branding or styles on the front.
