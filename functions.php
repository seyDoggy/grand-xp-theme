<?php
/**
 * Grand-XP Standalone Block Theme Functions
 * Visual & template-only hooks. Site-wide functionality lives in the grand-xp-core plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. THEME SETUP & EDITOR STYLES
 */
add_action( 'after_setup_theme', 'gxp_theme_setup' );
function gxp_theme_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
}

/**
 * 2. ENQUEUE THEME STYLESHEET & PRELOAD PRIMARY FONT
 */
add_action( 'wp_enqueue_scripts', 'gxp_theme_enqueue_styles' );
function gxp_theme_enqueue_styles() {
	wp_enqueue_style(
		'grand-xp-theme-style',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( 'Version' )
	);
}

add_action( 'wp_head', 'gxp_theme_preload_fonts', 1 );
function gxp_theme_preload_fonts() {
	$font_url = get_theme_file_uri( 'assets/fonts/source-sans-3-latin-wght-normal.woff2' );
	printf(
		"<link rel=\"preload\" as=\"font\" type=\"font/woff2\" href=\"%s\" crossorigin />\n",
		esc_url( $font_url )
	);
}

/**
 * 3. HEADER FAREHARBOR CTA BLOCK & BODY CLASS
 * Reads CTA config from grand-xp-core plugin when active, with safe standalone fallback.
 */
function gxp_theme_get_cta_config() {
	if ( function_exists( 'gxp_core_get_header_cta_config' ) ) {
		return gxp_core_get_header_cta_config();
	}

	// Minimal fallback if grand-xp-core plugin is temporarily inactive.
	$current_id = get_queried_object_id();
	$custom_url = $current_id ? esc_url_raw( trim( (string) get_post_meta( $current_id, 'ge_header_cta_url', true ) ) ) : '';

	if ( ! empty( $custom_url ) ) {
		$custom_text = trim( (string) get_post_meta( $current_id, 'fh_cta_text', true ) );
		return array(
			'text'    => ! empty( $custom_text ) ? $custom_text : 'Book Your Adventure',
			'url'     => $custom_url,
			'onclick' => '',
		);
	}

	if ( $current_id && get_post_meta( $current_id, 'ge_hide_header_cta', true ) ) {
		$item_id = get_post_meta( $current_id, 'fh_item_id', true );
		$flow_id = get_post_meta( $current_id, 'fh_flow_id', true );
		if ( empty( $item_id ) && empty( $flow_id ) ) {
			return null;
		}
	}

	return array(
		'text'    => 'Book Your Adventure',
		'url'     => 'https://fareharbor.com/embeds/book/grand-experiences/?full-items=yes&flow=1566060',
		'onclick' => "return !(window.FH && FH.open({ shortname: 'grand-experiences', fallback: 'simple', fullItems: 'yes', flow: 1566060, view: 'items' }));",
	);
}

add_filter( 'body_class', 'gxp_theme_add_cta_body_class' );
function gxp_theme_add_cta_body_class( $classes ) {
	if ( null !== gxp_theme_get_cta_config() ) {
		$classes[] = 'has-sticky-cta';
	}
	return $classes;
}

add_action( 'init', 'gxp_theme_register_header_cta_block' );
function gxp_theme_register_header_cta_block() {
	register_block_type(
		'grand-xp/header-cta',
		array(
			'title'           => 'Grand-XP Header CTA',
			'category'        => 'theme',
			'render_callback' => 'gxp_theme_render_header_cta',
		)
	);
}

function gxp_theme_render_header_cta() {
	// Show placeholder inside Site Editor / Block Editor preview.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<div class="header-cta-wrapper"><span class="button header-book-now">Book Your Adventure</span></div>';
	}

	$config = gxp_theme_get_cta_config();
	if ( ! $config ) {
		return '';
	}

	$onclick_attr = '';
	if ( ! empty( $config['onclick'] ) ) {
		$onclick_attr = ' onclick="' . esc_attr( $config['onclick'] ) . '"';
	}

	return sprintf(
		'<div class="header-cta-wrapper"><a href="%s"%s class="button header-book-now">%s</a></div>',
		esc_url( $config['url'] ),
		$onclick_attr,
		esc_html( $config['text'] )
	);
}

/**
 * 3b. MOBILE NAVIGATION 3-LINE HAMBURGER ICON
 * Guarantees a crisp 3-line hamburger icon on .gxp-primary-nav even if the Header
 * template part was saved in the Site Editor with WordPress's default 2-line icon.
 */
add_filter( 'render_block_core/navigation', 'gxp_theme_nav_hamburger_icon', 10, 2 );
function gxp_theme_nav_hamburger_icon( $block_content, $block ) {
	$class_name = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( false === strpos( $class_name, 'gxp-primary-nav' ) ) {
		return $block_content;
	}

	$hamburger_svg = '<svg width="26" height="26" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
		. '<rect x="3" y="5.5" width="18" height="2" rx="1" fill="currentColor" />'
		. '<rect x="3" y="11" width="18" height="2" rx="1" fill="currentColor" />'
		. '<rect x="3" y="16.5" width="18" height="2" rx="1" fill="currentColor" />'
		. '</svg>';

	return preg_replace(
		'/(<button\b[^>]*class="[^"]*\bwp-block-navigation__responsive-container-open\b[^"]*"[^>]*>\s*)<svg\b[^>]*>.*?<\/svg>/s',
		'$1' . $hamburger_svg,
		$block_content,
		1
	);
}

/**
 * 4. SMART TITLE VISIBILITY (ge_show_title)
 * Hides the template Post Title block on singular Pages & Posts unless
 * custom field 'ge_show_title' is set (preserves older title posts & newer Cover-hero posts).
 */
add_filter( 'render_block_core/post-title', 'gxp_theme_smart_post_title_visibility', 10, 2 );
function gxp_theme_smart_post_title_visibility( $block_content, $block ) {
	// Only filter the top-level singular title marked with our class, never Query Loop card titles.
	if ( ! is_singular( array( 'post', 'page' ) ) ) {
		return $block_content;
	}

	$class_name = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( false === strpos( $class_name, 'gxp-smart-title' ) ) {
		return $block_content;
	}

	$post_id    = get_queried_object_id();
	$show_title = $post_id ? get_post_meta( $post_id, 'ge_show_title', true ) : '';

	if ( empty( $show_title ) ) {
		return '';
	}

	return $block_content;
}

/**
 * 5. REMOVE ARCHIVE TITLE PREFIXES ("Category:", "Tag:", etc.)
 */
add_filter( 'get_the_archive_title', 'gxp_theme_remove_archive_prefix' );
function gxp_theme_remove_archive_prefix( $title ) {
	if ( is_category() ) {
		$title = single_cat_title( '', false );
	} elseif ( is_tag() ) {
		$title = single_tag_title( '', false );
	} elseif ( is_author() ) {
		$title = '<span class="vcard">' . get_the_author() . '</span>';
	} elseif ( is_post_type_archive() ) {
		$title = post_type_archive_title( '', false );
	}
	return $title;
}
