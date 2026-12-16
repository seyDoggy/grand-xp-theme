# Grand-XP Theme

Lightweight, standalone WordPress Block Theme for **Grand Experiences** (`grand-experiences.com`).

Built to replace the Storefront child theme with **zero WooCommerce or Storefront dependencies**, self-hosted **Source Sans 3** variable fonts, and full `theme.json` (v3) editor/frontend parity for WordPress 6.5–7.x.

## Companion Plugin

Pair this theme with the **Grand-XP Core Functionality** plugin (`grand-xp-core`), which provides:
- Page Sections admin taxonomy (`page_section`) & Pages filter dropdown
- Quick & Bulk Edit custom fields (`ge_show_title`, `fh_item_id`, `fh_flow_id`, `fh_cta_text`, `ge_header_cta_url`, `ge_hide_header_cta`)
- Duplicate Post/Page
- FareHarbor lazy API & `[fareharbor]` / `[lightframe]` shortcodes
- Font Awesome 6.5.1 + `[fa]` shortcode
- LocalBusiness JSON-LD schema
- `[copyright]` & `[safe_email]` shortcodes

## Header CTA Block (`grand-xp/header-cta`)

The dynamic `grand-xp/header-cta` block in `parts/header.html` reads per-page CTA configuration from `grand-xp-core` (with a safe standalone fallback if the plugin is temporarily inactive):

- Setting **`ge_header_cta_url`** on a Page or Post renders a standard link to that URL (relative or absolute) and omits the FareHarbor `onclick` Lightframe handler.
- Pairing **`ge_header_cta_url`** with **`fh_cta_text`** customizes the button label.
- When `ge_header_cta_url` is empty, the CTA resolves to `fh_item_id`, `fh_flow_id`, or the default FareHarbor flow (unless hidden via `ge_hide_header_cta`).

## Staging Cutover Checklist

1. **Install & activate `grand-xp-core.zip`** first (safe to activate while `grand-xp-storefront` is still active—uses a separate `gxp_core_` PHP prefix to avoid any function collision).
2. **Install & activate `grand-xp-theme.zip`** in **Appearance → Themes**.
3. **Assign your existing menu** in **Appearance → Editor → Patterns → Header**: click the Navigation block and select your existing primary menu (WordPress imports classic menus directly into the Navigation block).
4. **Verify your Site Logo** in the Header template part (automatically pulls your existing Customizer Site Logo).
5. **Purge LiteSpeed Cache** (including UCSS/CCSS) so old Storefront styles aren't served from cache.
6. **Spot-check:**
   - Homepage & a trip page (header, dropdowns, FareHarbor CTA, `.experience-cards`, mobile sticky CTA)
   - An older blog post (with `ge_show_title` set) and a newer blog post (with full-bleed Cover hero)
   - `/category/news/` (2-column green card grid + pagination)
   - A MailPoet page and `/contact-us/`
