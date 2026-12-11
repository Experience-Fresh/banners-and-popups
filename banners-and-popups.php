<?php
/**
 * Plugin Name: Banners and Popups
 * Description: URL-targeted site banners and modal popups. Manage them under Banners and Popups in the admin menu.
 * Version: 1.0.10
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: ExF
 * Update URI: https://github.com/Experience-Fresh/banners-and-popups
 * Text Domain: banners-and-popups
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BAP_PLUGIN_FILE', __FILE__ );
define( 'BAP_PLUGIN_DIR', plugin_dir_path( BAP_PLUGIN_FILE ) );
define( 'BAP_PLUGIN_URL', plugin_dir_url( BAP_PLUGIN_FILE ) );

require_once BAP_PLUGIN_DIR . 'includes/post-types.php';
require_once BAP_PLUGIN_DIR . 'includes/targeting.php';
require_once BAP_PLUGIN_DIR . 'includes/style.php';
require_once BAP_PLUGIN_DIR . 'includes/entries.php';
require_once BAP_PLUGIN_DIR . 'includes/render.php';
require_once BAP_PLUGIN_DIR . 'includes/updater.php';

if ( is_admin() ) {
	require_once BAP_PLUGIN_DIR . 'admin/meta-boxes.php';
	require_once BAP_PLUGIN_DIR . 'admin/targeting-ui.php';
}

add_action( 'init', 'bap_register_post_types' );
add_action( 'admin_menu', 'bap_add_popup_submenu', 20 );

add_filter( 'body_class', 'bap_body_class' );
add_action( 'wp_enqueue_scripts', 'bap_maybe_enqueue_assets' );
add_action( 'wp_body_open', 'bap_output_banner_markup' );
add_action( 'wp_footer', 'bap_output_banner_markup_fallback' );
add_action( 'wp_footer', 'bap_render_popup_markup' );

/**
 * Enqueue assets only when something on this request needs them.
 *
 * Runs on wp_enqueue_scripts, after the main query is parsed, so target
 * matching (including is_page()) sees the real request.
 */
function bap_maybe_enqueue_assets() {
	if ( bap_get_active_banner() || bap_get_active_popup() ) {
		bap_enqueue_assets();
	}
}

/**
 * Add plugin-specific body class when a banner or popup is active.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function bap_body_class( $classes ) {
	if ( bap_get_active_banner() || bap_get_active_popup() ) {
		$classes[] = 'has-banners-and-popups';
	}
	return $classes;
}
