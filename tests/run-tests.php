<?php
/**
 * Zero-dependency CLI assertion test suite for Grand-XP Theme.
 *
 * Usage:
 *   php -d zend.assertions=1 tests/run-tests.php
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

if ( '1' !== (string) ini_get( 'zend.assertions' ) ) {
	fwrite( STDERR, "Error: Run with -d zend.assertions=1 so assert() checks execute.\n" );
	exit( 1 );
}

// Minimal WordPress environment stubs for isolated CLI execution.
define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$gxp_test_actions           = array();
$gxp_test_filters           = array();
$gxp_test_theme_supports    = array();
$gxp_test_editor_styles     = array();
$gxp_test_enqueued_styles   = array();
$gxp_test_registered_blocks = array();
$gxp_test_queried_id        = 0;
$gxp_test_post_meta         = array();
$gxp_test_is_singular       = false;
$gxp_test_archive_flags     = array(
	'category'          => false,
	'tag'               => false,
	'author'            => false,
	'post_type_archive' => false,
);

function add_action( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
	global $gxp_test_actions;
	$gxp_test_actions[ $hook_name ][] = array(
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
	return true;
}

function add_filter( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
	global $gxp_test_filters;
	$gxp_test_filters[ $hook_name ][] = array(
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
	return true;
}

function add_theme_support( $feature ) {
	global $gxp_test_theme_supports;
	$gxp_test_theme_supports[] = $feature;
	return true;
}

function add_editor_style( $stylesheet ) {
	global $gxp_test_editor_styles;
	$gxp_test_editor_styles[] = $stylesheet;
}

function get_stylesheet_uri() {
	return 'https://grand-experiences.com/wp-content/themes/grand-xp-theme/style.css';
}

function get_theme_file_uri( $file = '' ) {
	return 'https://grand-experiences.com/wp-content/themes/grand-xp-theme/' . ltrim( (string) $file, '/' );
}

function wp_get_theme() {
	return new class() {
		public function get( $header ) {
			if ( 'Version' !== $header ) {
				return '';
			}
			$style = file_get_contents( ABSPATH . 'style.css' );
			if ( preg_match( '/^\s*Version:\s*(.+)$/m', $style, $matches ) ) {
				return trim( $matches[1] );
			}
			return '';
		}
	};
}

function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false ) {
	global $gxp_test_enqueued_styles;
	$gxp_test_enqueued_styles[ $handle ] = array(
		'src'  => $src,
		'deps' => $deps,
		'ver'  => $ver,
	);
}

function register_block_type( $block_type, $args = array() ) {
	global $gxp_test_registered_blocks;
	$gxp_test_registered_blocks[ $block_type ] = $args;
	return true;
}

function get_queried_object_id() {
	global $gxp_test_queried_id;
	return (int) $gxp_test_queried_id;
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	global $gxp_test_post_meta;
	if ( '' === $key ) {
		return isset( $gxp_test_post_meta[ $post_id ] ) ? $gxp_test_post_meta[ $post_id ] : array();
	}
	if ( isset( $gxp_test_post_meta[ $post_id ][ $key ] ) ) {
		return $single ? $gxp_test_post_meta[ $post_id ][ $key ] : array( $gxp_test_post_meta[ $post_id ][ $key ] );
	}
	return $single ? '' : array();
}

function is_singular( $post_types = '' ) {
	global $gxp_test_is_singular;
	return (bool) $gxp_test_is_singular;
}

function is_category() {
	global $gxp_test_archive_flags;
	return ! empty( $gxp_test_archive_flags['category'] );
}

function is_tag() {
	global $gxp_test_archive_flags;
	return ! empty( $gxp_test_archive_flags['tag'] );
}

function is_author() {
	global $gxp_test_archive_flags;
	return ! empty( $gxp_test_archive_flags['author'] );
}

function is_post_type_archive() {
	global $gxp_test_archive_flags;
	return ! empty( $gxp_test_archive_flags['post_type_archive'] );
}

function single_cat_title( $prefix = '', $display = true ) {
	return $prefix . 'News & Updates';
}

function single_tag_title( $prefix = '', $display = true ) {
	return $prefix . 'Grand River';
}

function get_the_author() {
	return 'Adam Merrifield';
}

function post_type_archive_title( $prefix = '', $display = true ) {
	return $prefix . 'Trips';
}

function esc_url( $url ) {
	return filter_var( (string) $url, FILTER_SANITIZE_URL );
}

function esc_url_raw( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( preg_match( '/^([a-zA-Z][a-zA-Z0-9+\-.]*):/', $url, $m ) ) {
		$scheme = strtolower( $m[1] );
		if ( ! in_array( $scheme, array( 'http', 'https', 'mailto', 'tel' ), true ) ) {
			return '';
		}
	}
	return filter_var( $url, FILTER_SANITIZE_URL );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

require_once ABSPATH . 'functions.php';

/**
 * Helper: Validate all Gutenberg block comments in markup have valid JSON and balanced tags.
 */
function gxp_test_assert_valid_block_markup( $markup, $label ) {
	$pattern = '/<!--\s+(\/)?wp:([a-z0-9-]+(?:\/[a-z0-9-]+)?)(?:\s+(\{.*?\}))?\s+(\/)?-->/s';
	preg_match_all( $pattern, $markup, $matches, PREG_SET_ORDER );

	assert( count( $matches ) > 0, "{$label}: expected at least one Gutenberg block comment" );

	$stack = array();
	foreach ( $matches as $match ) {
		$is_closing      = '/' === $match[1];
		$block_name      = $match[2];
		$json_attributes = isset( $match[3] ) ? $match[3] : '';
		$is_self_closing = isset( $match[4] ) && '/' === $match[4];

		if ( '' !== $json_attributes ) {
			$decoded = json_decode( $json_attributes, true );
			assert(
				JSON_ERROR_NONE === json_last_error() && is_array( $decoded ),
				"{$label}: invalid JSON in wp:{$block_name} comment: {$json_attributes}"
			);
		}

		if ( $is_closing ) {
			assert( count( $stack ) > 0, "{$label}: unexpected closing comment /wp:{$block_name}" );
			$expected = array_pop( $stack );
			assert( $expected === $block_name, "{$label}: mismatched closing comment /wp:{$block_name}, expected /wp:{$expected}" );
		} elseif ( ! $is_self_closing ) {
			$stack[] = $block_name;
		}
	}

	assert( 0 === count( $stack ), "{$label}: unclosed block comment(s): " . implode( ', ', $stack ) );
}

/**
 * Helper: Extract palette slugs defined in theme.json.
 */
function gxp_test_get_palette_slugs() {
	$data  = json_decode( file_get_contents( ABSPATH . 'theme.json' ), true );
	$slugs = array();
	foreach ( $data['settings']['color']['palette'] as $entry ) {
		$slugs[] = $entry['slug'];
	}
	return $slugs;
}

/**
 * Helper: Assert a hook callback was registered.
 */
function gxp_test_has_hook( $registry, $hook_name, $callback, $expected_priority = null ) {
	if ( empty( $registry[ $hook_name ] ) ) {
		return false;
	}
	foreach ( $registry[ $hook_name ] as $entry ) {
		if ( $entry['callback'] === $callback ) {
			if ( null === $expected_priority || $entry['priority'] === $expected_priority ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * 1. Verify theme version header, theme.json schema/tokens, and self-hosted fonts.
 */
function gxp_test_version_and_theme_json() {
	$style = file_get_contents( ABSPATH . 'style.css' );
	assert( false !== $style, 'style.css must be readable' );
	assert( 1 === preg_match( '/^\s*Version:\s*1\.1\.3\s*$/m', $style ), 'style.css must declare Version: 1.1.3' );
	assert( 1 === preg_match( '/^\s*Text Domain:\s*grand-xp-theme\s*$/m', $style ), 'style.css must declare Text Domain: grand-xp-theme' );
	assert( '1.1.3' === wp_get_theme()->get( 'Version' ), 'wp_get_theme()->get("Version") must read 1.1.3 from style.css' );
	assert( false !== strpos( $style, '.wp-block-group.alignfull.has-background:has(> .wp-block-cover:first-child)' ), 'style.css must zero top padding on alignfull background Group wrappers starting with a Cover block' );
	assert( false !== strpos( $style, 'margin-left: calc(var(--wp--style--root--padding-left, 1.25rem) * -1) !important;' ), 'style.css must bleed hero Cover blocks edge-to-edge across root padding' );

	$theme_json_raw = file_get_contents( ABSPATH . 'theme.json' );
	$theme_json     = json_decode( $theme_json_raw, true );
	assert( JSON_ERROR_NONE === json_last_error() && is_array( $theme_json ), 'theme.json must be valid JSON' );
	assert( 3 === $theme_json['version'], 'theme.json must use schema version 3' );

	$palette_slugs = gxp_test_get_palette_slugs();
	foreach ( array( 'cream', 'forest', 'olive', 'orange', 'white' ) as $required_slug ) {
		assert( in_array( $required_slug, $palette_slugs, true ), "theme.json palette must include {$required_slug}" );
	}

	foreach ( $theme_json['settings']['typography']['fontFamilies'] as $family ) {
		foreach ( $family['fontFace'] as $face ) {
			foreach ( $face['src'] as $src ) {
				$rel_path = preg_replace( '/^file:\.\//', '', $src );
				assert( file_exists( ABSPATH . $rel_path ), "Font file referenced in theme.json must exist: {$rel_path}" );
			}
		}
	}

	$part_names = array();
	foreach ( $theme_json['templateParts'] as $part ) {
		$part_names[] = $part['name'];
		assert( file_exists( ABSPATH . 'parts/' . $part['name'] . '.html' ), "Template part file must exist for {$part['name']}" );
	}
	assert( in_array( 'header', $part_names, true ) && in_array( 'footer', $part_names, true ), 'theme.json must register header and footer templateParts' );
}

/**
 * 2. Verify parts/footer.html reflects the 2027 Bingemans relocation and preserves structure.
 */
function gxp_test_footer_2027_relocation() {
	$footer = file_get_contents( ABSPATH . 'parts/footer.html' );
	assert( false !== $footer, 'parts/footer.html must be readable' );

	gxp_test_assert_valid_block_markup( $footer, 'parts/footer.html' );

	// Column 1: Bingemans HQ address replaces old Paris HQ address; contact info preserved.
	assert( false !== strpos( $footer, '[copyright] Grand Experiences Inc.' ), 'Footer must preserve copyright shortcode' );
	assert( false !== strpos( $footer, 'Serving Paris, Brantford, Cambridge, Kitchener-Waterloo, Toronto and Hamilton.' ), 'Footer must preserve service area line' );
	assert( false !== strpos( $footer, '(226) 240-8315' ), 'Footer must preserve phone number' );
	assert( false !== strpos( $footer, '[safe_email address="info@grand-experiences.com"]' ), 'Footer must preserve safe_email shortcode' );
	assert( false !== strpos( $footer, '425 Bingemans Centre Dr,<br>Kitchener, ON N2B 3X7<br>Canada' ), 'Footer must display Bingemans HQ address' );
	assert( false === strpos( $footer, '109 Grand River' ), 'Footer must not contain legacy 109 Grand River street address' );
	assert( false === strpos( $footer, 'N3L 2M4' ), 'Footer must not contain legacy N3L 2M4 postal code' );

	// Column 2: Our Services links.
	assert( false === strpos( $footer, '/guided-trips/' ), 'Footer Our Services must remove legacy /guided-trips/ link' );
	$services_links = array(
		'<a href="/self-guided-trips/">Self-Guided River Trips &amp; Canoe/Kayak Rentals</a>',
		'<a href="/schools-and-groups/">Group River Adventures</a>',
		'<a href="/paddling-instruction/">River Paddling Lessons</a>',
		'<a href="/grand-river-paddling/">Grand River Canoeing Guide</a>',
		'<a href="/summer-jobs/">Summer Jobs</a>',
	);
	$last_pos = -1;
	foreach ( $services_links as $link ) {
		$pos = strpos( $footer, $link );
		assert( false !== $pos, "Footer Our Services must contain {$link}" );
		assert( $pos > $last_pos, "Footer Our Services link out of order: {$link}" );
		$last_pos = $pos;
	}

	// Column 3: River Trips & Our Locations.
	assert( false === strpos( $footer, '/paris-to-brant-grand-river-guided-adventure/' ), 'Footer must remove legacy Paris guided link' );
	assert( false === strpos( $footer, '/glen-morris-to-paris-guided-adventure/' ), 'Footer must remove legacy Glen Morris guided link' );
	assert( false === strpos( $footer, '/big-creek-eco-adventure-guided-trip/' ), 'Footer must remove legacy Big Creek guided link' );

	$trip_links = array(
		'<a href="/the-heritage-run-kaufman-flats-to-bingemans-canoe-or-kayak-trip/">The Heritage Run: Kaufman Flats to Bingemans</a>',
		'<a href="/the-urban-escape-bridgeport-to-bingemans-canoe-or-kayak-trip/">The Urban Escape: Bridgeport to Bingemans</a>',
		'<a href="/grand-river-tubing-the-bingemans-loop/">Grand River Tubing: The Bingemans Loop</a>',
	);
	foreach ( $trip_links as $link ) {
		assert( false !== strpos( $footer, $link ), "Footer River Trips must contain {$link}" );
	}

	$kw_loc_pos    = strpos( $footer, '<a href="/kitchener-waterloo-canoe-kayak-tubing/">Kitchener-Waterloo</a>' );
	$paris_loc_pos = strpos( $footer, '<a href="/paris-ontario-canoeing-kayaking/">Paris, Ontario (Group &amp; School Charters Only)</a>' );
	assert( false !== $kw_loc_pos, 'Footer Locations must contain Kitchener-Waterloo link' );
	assert( false !== $paris_loc_pos, 'Footer Locations must contain updated Paris charter-only link' );
	assert( $kw_loc_pos < $paris_loc_pos, 'Kitchener-Waterloo must appear before Paris in Footer Locations' );

	// Column 4: Policies preserved untouched.
	foreach ( array( '/payment-cancellation-policy/', '/safety-risk-management/', '/weather-policy/', '/terms-and-conditions/', '/privacy-policy/', '/our-values/' ) as $policy_path ) {
		assert( false !== strpos( $footer, $policy_path ), "Footer Policies must preserve {$policy_path}" );
	}
}

/**
 * 3. Verify all three 2027 block patterns under patterns/.
 */
function gxp_test_2027_block_patterns() {
	$palette_slugs = gxp_test_get_palette_slugs();
	$expected      = array(
		'patterns/paris-2027-banner.php'        => array(
			'Title'       => '2027 Paris Hero Relocation Notice',
			'Slug'        => 'grand-xp-theme/paris-2027-banner',
			'Categories'  => 'featured, banner',
			'Description' => 'Compact hero callout replacing the price and FareHarbor button on legacy Paris trip pages.',
		),
		'patterns/paris-2027-notice.php'        => array(
			'Title'       => '2027 Paris Day Trip Replacement Notice',
			'Slug'        => 'grand-xp-theme/paris-2027-notice',
			'Categories'  => 'featured, text',
			'Description' => 'Full-width booking replacement block for legacy Paris location and self-guided trip pages.',
		),
		'patterns/paris-2027-guided-notice.php' => array(
			'Title'       => '2027 Guided & Group Charter Notice',
			'Slug'        => 'grand-xp-theme/paris-2027-guided-notice',
			'Categories'  => 'featured, text',
			'Description' => 'Group charter callout block for legacy guided trip pages (Big Creek, Lower Grand, Nith River).',
		),
	);

	foreach ( $expected as $rel_path => $headers ) {
		$full_path = ABSPATH . $rel_path;
		assert( file_exists( $full_path ), "Pattern file must exist: {$rel_path}" );

		$source = file_get_contents( $full_path );
		assert( false !== strpos( $source, "if ( ! defined( 'ABSPATH' ) )" ), "{$rel_path} must include an ABSPATH direct-access guard" );
		assert( false === strpos( $source, "\r\n" ), "{$rel_path} must use LF line endings" );

		foreach ( $headers as $header_key => $header_val ) {
			assert(
				false !== strpos( $source, " * {$header_key}: {$header_val}\n" ),
				"{$rel_path} must declare header {$header_key}: {$header_val}"
			);
		}

		// Render pattern markup via include (matching WordPress core pattern loading).
		ob_start();
		include $full_path;
		$markup = ob_get_clean();

		gxp_test_assert_valid_block_markup( $markup, $rel_path );

		// Patterns must remain fully editable (zero lock attributes) and contain zero emojis.
		assert( false === strpos( $markup, '"lock"' ), "{$rel_path} must not contain block lock attributes" );
		assert( 0 === preg_match( '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $markup ), "{$rel_path} must not contain emojis" );

		// Every color slug referenced in block JSON must exist in theme.json palette.
		if ( preg_match_all( '/"(?:backgroundColor|textColor)":"([^"]+)"/', $markup, $color_matches ) ) {
			foreach ( $color_matches[1] as $slug ) {
				assert( in_array( $slug, $palette_slugs, true ), "{$rel_path} references unknown color slug: {$slug}" );
			}
		}
	}

	// Specific content/structure assertions per pattern.
	ob_start();
	include ABSPATH . 'patterns/paris-2027-banner.php';
	$banner = ob_get_clean();
	assert( false !== strpos( $banner, '"contentSize":"680px"' ), 'Banner pattern must constrain contentSize to 680px' );
	assert( false !== strpos( $banner, '"backgroundColor":"cream"' ), 'Banner pattern must use cream background' );
	assert( false !== strpos( $banner, '"textColor":"forest"' ), 'Banner pattern must use forest text color' );
	assert( false !== strpos( $banner, '#d76025' ), 'Banner pattern must include #d76025 border color' );
	assert( false !== strpos( $banner, 'href="/kitchener-waterloo-canoe-kayak-tubing/"' ), 'Banner pattern CTA must link to Kitchener corridor page' );

	ob_start();
	include ABSPATH . 'patterns/paris-2027-notice.php';
	$notice = ob_get_clean();
	assert( false === strpos( $notice, '<!-- wp:group' ), 'Day-trip notice pattern must be wrapper-free (no outer wp:group)' );
	assert( false === strpos( $notice, 'alignwide' ), 'Day-trip notice pattern must not use alignwide wrapper' );
	assert( false !== strpos( $notice, 'Where Did Our Paris Day Trips Go? Welcome to Our New Home on the Upper Grand' ), 'Day-trip notice must include H2 headline' );
	assert( false !== strpos( $notice, 'Featured Kitchener Corridor Trips Departing Daily' ), 'Day-trip notice must include H3 subheading' );
	assert( 6 === substr_count( $notice, '<!-- wp:list-item -->' ), 'Day-trip notice must contain 6 list items across two lists' );
	assert( false !== strpos( $notice, 'href="/the-heritage-run-kaufman-flats-to-bingemans-canoe-or-kayak-trip/"' ), 'Day-trip notice must link The Heritage Run' );
	assert( false !== strpos( $notice, 'href="/the-urban-escape-bridgeport-to-bingemans-canoe-or-kayak-trip/"' ), 'Day-trip notice must link The Urban Escape' );
	assert( false !== strpos( $notice, 'href="/grand-river-tubing-the-bingemans-loop/"' ), 'Day-trip notice must link The Bingemans Loop' );
	assert( false !== strpos( $notice, 'href="/kitchener-waterloo-canoe-kayak-tubing/"' ), 'Day-trip notice must include Bingemans CTA link' );
	assert( false !== strpos( $notice, 'href="/schools-and-groups/"' ), 'Day-trip notice must include group charter CTA link' );
	assert( false !== strpos( $notice, '"className":"is-style-outline"' ), 'Day-trip notice must include outline secondary button' );

	ob_start();
	include ABSPATH . 'patterns/paris-2027-guided-notice.php';
	$guided = ob_get_clean();
	assert( false === strpos( $guided, '<!-- wp:group' ), 'Guided notice pattern must be wrapper-free (no outer wp:group)' );
	assert( false === strpos( $guided, 'alignwide' ), 'Guided notice pattern must not use alignwide wrapper' );
	assert( false !== strpos( $guided, 'Planning a Group or Custom Expedition for 2027?' ), 'Guided notice must include H3 headline' );
	assert( false !== strpos( $guided, '<strong>Big Creek</strong>' ), 'Guided notice must mention Big Creek' );
	assert( false !== strpos( $guided, '<strong>Lower Grand in Paris</strong>' ), 'Guided notice must mention Lower Grand in Paris' );
	assert( false !== strpos( $guided, '<strong>Nith River</strong>' ), 'Guided notice must mention Nith River' );
	assert( false !== strpos( $guided, 'href="/schools-and-groups/"' ), 'Guided notice primary CTA must link to /schools-and-groups/' );
	assert( false !== strpos( $guided, 'href="/kitchener-waterloo-canoe-kayak-tubing/"' ), 'Guided notice secondary CTA must link to Kitchener page' );
	assert( false !== strpos( $guided, '"className":"is-style-outline"' ), 'Guided notice must include outline secondary button' );
}

/**
 * 4. Verify all templates and template parts have valid block markup and landmarks.
 */
function gxp_test_templates_and_parts() {
	$part_files = glob( ABSPATH . 'parts/*.html' );
	assert( count( $part_files ) >= 2, 'parts/ must contain header and footer template parts' );
	foreach ( $part_files as $file ) {
		gxp_test_assert_valid_block_markup( file_get_contents( $file ), 'parts/' . basename( $file ) );
	}

	$header = file_get_contents( ABSPATH . 'parts/header.html' );
	assert( false !== strpos( $header, '<!-- wp:grand-xp/header-cta /-->' ), 'parts/header.html must include grand-xp/header-cta block' );
	assert( false !== strpos( $header, '"className":"gxp-primary-nav"' ), 'parts/header.html must include gxp-primary-nav class' );
	assert( false === strpos( $header, '"ref":' ), 'parts/header.html must not hardcode a wp_navigation ref ID' );

	$template_files = glob( ABSPATH . 'templates/*.html' );
	assert( count( $template_files ) >= 7, 'templates/ must contain all 7 core templates' );
	foreach ( $template_files as $file ) {
		$label   = 'templates/' . basename( $file );
		$content = file_get_contents( $file );
		gxp_test_assert_valid_block_markup( $content, $label );
		assert( false !== strpos( $content, '<!-- wp:template-part {"slug":"header","tagName":"div"} /-->' ), "{$label} must include header template part" );
		assert( false !== strpos( $content, '<!-- wp:template-part {"slug":"footer","tagName":"div"} /-->' ), "{$label} must include footer template part" );
	}
}

/**
 * 5. Verify functions.php hooks, asset enqueueing, header CTA fallback, and block render filters.
 */
function gxp_test_functions_hooks_and_callbacks() {
	global $gxp_test_actions,
		$gxp_test_filters,
		$gxp_test_theme_supports,
		$gxp_test_editor_styles,
		$gxp_test_enqueued_styles,
		$gxp_test_registered_blocks,
		$gxp_test_queried_id,
		$gxp_test_post_meta,
		$gxp_test_is_singular,
		$gxp_test_archive_flags;

	// Hook registrations.
	assert( gxp_test_has_hook( $gxp_test_actions, 'after_setup_theme', 'gxp_theme_setup' ), 'after_setup_theme must register gxp_theme_setup' );
	assert( gxp_test_has_hook( $gxp_test_actions, 'wp_enqueue_scripts', 'gxp_theme_enqueue_styles' ), 'wp_enqueue_scripts must register gxp_theme_enqueue_styles' );
	assert( gxp_test_has_hook( $gxp_test_actions, 'wp_head', 'gxp_theme_preload_fonts', 1 ), 'wp_head (priority 1) must register gxp_theme_preload_fonts' );
	assert( gxp_test_has_hook( $gxp_test_actions, 'init', 'gxp_theme_register_header_cta_block' ), 'init must register gxp_theme_register_header_cta_block' );
	assert( gxp_test_has_hook( $gxp_test_filters, 'body_class', 'gxp_theme_add_cta_body_class' ), 'body_class must register gxp_theme_add_cta_body_class' );
	assert( gxp_test_has_hook( $gxp_test_filters, 'render_block_core/navigation', 'gxp_theme_nav_hamburger_icon' ), 'render_block_core/navigation must register gxp_theme_nav_hamburger_icon' );
	assert( gxp_test_has_hook( $gxp_test_filters, 'render_block_core/post-title', 'gxp_theme_smart_post_title_visibility' ), 'render_block_core/post-title must register gxp_theme_smart_post_title_visibility' );
	assert( gxp_test_has_hook( $gxp_test_filters, 'get_the_archive_title', 'gxp_theme_remove_archive_prefix' ), 'get_the_archive_title must register gxp_theme_remove_archive_prefix' );

	// Theme setup, stylesheet enqueue, and font preload.
	gxp_theme_setup();
	assert( in_array( 'wp-block-styles', $gxp_test_theme_supports, true ), 'Theme setup must add wp-block-styles support' );
	assert( in_array( 'editor-styles', $gxp_test_theme_supports, true ), 'Theme setup must add editor-styles support' );
	assert( in_array( 'style.css', $gxp_test_editor_styles, true ), 'Theme setup must register style.css as editor style' );

	gxp_theme_enqueue_styles();
	assert( isset( $gxp_test_enqueued_styles['grand-xp-theme-style'] ), 'Main stylesheet handle must be enqueued' );
	assert( '1.1.3' === $gxp_test_enqueued_styles['grand-xp-theme-style']['ver'], 'Enqueued stylesheet version must match style.css Version (1.1.3)' );

	ob_start();
	gxp_theme_preload_fonts();
	$preload_html = ob_get_clean();
	assert( false !== strpos( $preload_html, 'rel="preload" as="font" type="font/woff2"' ), 'Font preload tag must be emitted' );
	assert( false !== strpos( $preload_html, 'assets/fonts/source-sans-3-latin-wght-normal.woff2' ), 'Font preload must point to normal variable WOFF2 font' );

	// Header CTA block registration & standalone fallback behavior.
	gxp_theme_register_header_cta_block();
	assert( isset( $gxp_test_registered_blocks['grand-xp/header-cta'] ), 'grand-xp/header-cta block must be registered' );
	assert( 'gxp_theme_render_header_cta' === $gxp_test_registered_blocks['grand-xp/header-cta']['render_callback'], 'Header CTA block must use gxp_theme_render_header_cta callback' );

	$gxp_test_queried_id = 10;
	$gxp_test_post_meta  = array();
	$default_cta_html    = gxp_theme_render_header_cta();
	assert( false !== strpos( $default_cta_html, 'header-book-now' ), 'Default CTA must render button link' );
	assert( false !== strpos( $default_cta_html, 'flow=1566060' ), 'Default fallback CTA must reference FareHarbor flow 1566060' );
	assert( false !== strpos( $default_cta_html, 'flow: 1566060' ), 'Default fallback CTA onclick must reference FareHarbor flow 1566060' );
	assert( false !== strpos( $default_cta_html, 'onclick="' ), 'Default FareHarbor CTA must include onclick Lightframe handler' );
	assert( in_array( 'has-sticky-cta', gxp_theme_add_cta_body_class( array() ), true ), 'body_class must include has-sticky-cta when CTA is active' );

	$gxp_test_post_meta[10] = array( 'ge_hide_header_cta' => '1' );
	assert( '' === gxp_theme_render_header_cta(), 'CTA must be suppressed when ge_hide_header_cta is set without item/flow/url override' );
	assert( ! in_array( 'has-sticky-cta', gxp_theme_add_cta_body_class( array() ), true ), 'body_class must omit has-sticky-cta when CTA is suppressed' );

	$gxp_test_post_meta[10] = array(
		'ge_hide_header_cta' => '1',
		'fh_item_id'         => '12345',
	);
	assert( '' !== gxp_theme_render_header_cta(), 'CTA must still render when fh_item_id overrides ge_hide_header_cta' );

	// Custom ge_header_cta_url omits onclick handler, honors fh_cta_text, and overrides ge_hide_header_cta.
	$gxp_test_post_meta[10] = array(
		'ge_header_cta_url' => '/schools-and-groups/',
	);
	$custom_url_html        = gxp_theme_render_header_cta();
	assert( '<div class="header-cta-wrapper"><a href="/schools-and-groups/" class="button header-book-now">Book Your Adventure</a></div>' === $custom_url_html, 'Custom ge_header_cta_url must render clean anchor without onclick attribute' );
	assert( false === strpos( $custom_url_html, 'onclick=' ), 'Custom ge_header_cta_url must omit onclick attribute completely' );
	assert( in_array( 'has-sticky-cta', gxp_theme_add_cta_body_class( array() ), true ), 'body_class must include has-sticky-cta when ge_header_cta_url is active' );

	$gxp_test_post_meta[10] = array(
		'ge_hide_header_cta' => '1',
		'ge_header_cta_url'  => 'https://grand-experiences.com/contact-us/',
		'fh_cta_text'        => 'Contact Us',
	);
	$custom_override_html   = gxp_theme_render_header_cta();
	assert( '<div class="header-cta-wrapper"><a href="https://grand-experiences.com/contact-us/" class="button header-book-now">Contact Us</a></div>' === $custom_override_html, 'Custom ge_header_cta_url must override ge_hide_header_cta and honor fh_cta_text' );

	// Disallowed URL scheme in ge_header_cta_url must be ignored.
	$gxp_test_post_meta[10] = array(
		'ge_hide_header_cta' => '1',
		'ge_header_cta_url'  => 'javascript:alert(1)',
	);
	assert( '' === gxp_theme_render_header_cta(), 'Disallowed URL scheme must not override ge_hide_header_cta' );

	$gxp_test_post_meta[10] = array(
		'ge_header_cta_url' => 'javascript:alert(1)',
	);
	$invalid_url_fallback   = gxp_theme_render_header_cta();
	assert( false !== strpos( $invalid_url_fallback, 'flow=1566060' ), 'Disallowed URL scheme must fall back to default FareHarbor CTA' );
	assert( false === strpos( $invalid_url_fallback, 'javascript:' ), 'Disallowed URL scheme must never appear in rendered CTA href' );

	// Mobile 3-line hamburger SVG replacement.
	$nav_markup = '<nav><button class="wp-block-navigation__responsive-container-open"><svg><rect /></svg></button></nav>';
	$filtered   = gxp_theme_nav_hamburger_icon( $nav_markup, array( 'attrs' => array( 'className' => 'gxp-primary-nav' ) ) );
	assert( 3 === substr_count( $filtered, '<rect ' ), 'gxp-primary-nav hamburger SVG must contain 3 horizontal bars' );

	$other_nav = gxp_theme_nav_hamburger_icon( $nav_markup, array( 'attrs' => array( 'className' => 'footer-nav' ) ) );
	assert( $nav_markup === $other_nav, 'Non-primary navigation blocks must remain unmodified' );

	// Smart post title visibility (ge_show_title).
	$title_html          = '<h1 class="wp-block-post-title gxp-smart-title">Sample</h1>';
	$smart_block         = array( 'attrs' => array( 'className' => 'gxp-smart-title' ) );
	$card_block          = array( 'attrs' => array( 'className' => '' ) );
	$gxp_test_is_singular = true;
	$gxp_test_queried_id = 20;
	$gxp_test_post_meta  = array();
	assert( '' === gxp_theme_smart_post_title_visibility( $title_html, $smart_block ), 'Smart title must hide when ge_show_title is unset' );
	assert( $title_html === gxp_theme_smart_post_title_visibility( $title_html, $card_block ), 'Non-smart titles (Query Loop cards) must never be hidden' );

	$gxp_test_post_meta[20] = array( 'ge_show_title' => '1' );
	assert( $title_html === gxp_theme_smart_post_title_visibility( $title_html, $smart_block ), 'Smart title must render when ge_show_title is truthy' );

	$gxp_test_is_singular = false;
	$gxp_test_post_meta   = array();
	assert( $title_html === gxp_theme_smart_post_title_visibility( $title_html, $smart_block ), 'Smart title filter must not alter non-singular views' );

	// Archive title prefix removal.
	$gxp_test_archive_flags = array( 'category' => true );
	assert( 'News & Updates' === gxp_theme_remove_archive_prefix( 'Category: News & Updates' ), 'Category archive prefix must be stripped' );

	$gxp_test_archive_flags = array( 'tag' => true );
	assert( 'Grand River' === gxp_theme_remove_archive_prefix( 'Tag: Grand River' ), 'Tag archive prefix must be stripped' );

	$gxp_test_archive_flags = array( 'author' => true );
	assert( '<span class="vcard">Adam Merrifield</span>' === gxp_theme_remove_archive_prefix( 'Author: Adam Merrifield' ), 'Author archive prefix must be stripped' );

	$gxp_test_archive_flags = array( 'post_type_archive' => true );
	assert( 'Trips' === gxp_theme_remove_archive_prefix( 'Archives: Trips' ), 'Post type archive prefix must be stripped' );
}

$tests = array(
	'gxp_test_version_and_theme_json',
	'gxp_test_footer_2027_relocation',
	'gxp_test_2027_block_patterns',
	'gxp_test_templates_and_parts',
	'gxp_test_functions_hooks_and_callbacks',
);

$passed = 0;
$failed = 0;

foreach ( $tests as $test_fn ) {
	try {
		$test_fn();
		echo "[PASS] {$test_fn}\n";
		++$passed;
	} catch ( Throwable $e ) {
		fwrite( STDERR, "[FAIL] {$test_fn}: {$e->getMessage()}\n" );
		++$failed;
	}
}

echo "\nTotal: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
