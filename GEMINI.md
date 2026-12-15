# Grand-XP Theme (`grand-xp-theme`) Conventions

Lightweight standalone WordPress Full Site Editing (FSE) block theme for **Grand Experiences** (`grand-experiences.com`). Zero WooCommerce or Storefront dependencies; site-wide functionality (shortcodes, FareHarbor integration, schema, admin utilities) lives in the companion `grand-xp-core` plugin.

## Architecture & Scope

- **WordPress / PHP Compatibility:** WordPress 6.5–7.0, `theme.json` v3, PHP 7.4+ (avoid PHP 8-only functions such as `str_contains()`).
- **Single Version Source:** The `Version:` header on line 7 of `style.css` is the single source of truth. `functions.php` reads it dynamically via `wp_get_theme()->get( 'Version' )`; do not define separate version constants.
- **Design Tokens & Styles:** Leave CSS rules in `style.css` and design tokens in `theme.json` untouched unless explicitly requested.
- **No Build Pipeline / JS:** This theme has no Node/npm build step and no enqueued JavaScript files. Prefer native block markup, `theme.json`, and lightweight PHP hooks.

## Naming & Prefixes

- **PHP Function Prefix:** `gxp_theme_` (strictly separate from the companion plugin's `gxp_core_` prefix).
- **Custom Block Namespace:** `grand-xp/` (e.g., `grand-xp/header-cta`).
- **Text Domain / Pattern Slug Prefix:** `grand-xp-theme` / `grand-xp-theme/<pattern-slug>`.
- **Theme CSS Class Prefix:** `gxp-` for theme-specific markup hooks (preserve legacy content classes such as `ge-product-header`, `experience-cards`, `header-book-now`, `header-cta-wrapper`, and `has-sticky-cta`).

## PHP Coding Standards

- Follow WordPress PHP Coding Standards (WPCS):
  - **Indentation & Endings:** Tabs for indentation, LF (`\n`) line endings, K&R opening braces on the same line, no closing `?>` tag on pure-PHP files.
  - **Direct-Access Guard:** Start every PHP file (including block patterns) with:
    ```php
    if ( ! defined( 'ABSPATH' ) ) {
    	exit;
    }
    ```
  - **Syntax:** Classic `array()` syntax (not short `[]`), Yoda conditions (`null !== $var`, `false === strpos( ... )`), spaces inside parentheses, aligned `=>` arrows and `=` assignments, single quotes by default.
  - **Hooks & Escaping:** Place `add_action()` / `add_filter()` directly above their named callback functions (no anonymous closures). Always escape dynamic output with `esc_url()`, `esc_attr()`, or `esc_html()`.

## Templates, Template Parts & Block Patterns

- **Formatting:** Tab-indented Gutenberg block comments and HTML with LF line endings and compact single-line JSON attributes.
- **Landmarks:** Templates wrap template parts in `tagName: "div"` so `parts/header.html` (`<header>`) and `parts/footer.html` (`<footer>`) emit single semantic landmarks.
- **Block Patterns (`patterns/*.php`):**
  - Use standard WordPress FSE docblock headers (`Title:`, `Slug:`, `Categories:`, `Description:`) followed by an `ABSPATH` guard and `?>` before the block markup.
  - Keep patterns fully editable in the Block Editor: do **not** add `lock` attributes.
  - Use theme palette slugs (`cream`, `forest`, `orange`, `white`, etc.) and avoid hardcoded emoji characters.

## Local Verification

Run syntax checks and the zero-dependency CLI test suite before packaging or merging (excluded from release zips via `.distignore`):

```bash
php -l functions.php patterns/*.php tests/run-tests.php
php -d zend.assertions=1 tests/run-tests.php
```
