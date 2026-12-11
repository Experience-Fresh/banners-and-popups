<?php
/**
 * Banner and popup post types, and their settings fields.
 *
 * Each banner or popup is one post:
 *   - Title    → admin-only name
 *   - Slug     → names the popup's dismissal cookie
 *   - Content  → message
 *   - Status   → only Published entries are shown
 *   - Post meta → button and timing (_bap_*), targeting (includes/targeting.php),
 *                 style (includes/style.php)
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capability needed to create and edit banners and popups.
 *
 * @return string
 */
function bap_get_capability() {
	/**
	 * Filters the capability needed to manage banners and popups.
	 *
	 * @param string $capability Default 'manage_options' (administrators).
	 */
	return (string) apply_filters( 'bap_capability', 'manage_options' );
}

/**
 * Register the bap_banner and bap_popup post types.
 */
function bap_register_post_types() {
	$cap = bap_get_capability();

	$shared = array(
		'public'              => false,
		'show_ui'             => true,
		'show_in_rest'        => false, // Classic editor: a simple message field, no blocks.
		'show_in_nav_menus'   => false,
		'show_in_admin_bar'   => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'query_var'           => false,
		'rewrite'             => false,
		'has_archive'         => false,
		'hierarchical'        => false,
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
		'capabilities'        => array(
			'edit_posts'             => $cap,
			'edit_others_posts'      => $cap,
			'edit_private_posts'     => $cap,
			'edit_published_posts'   => $cap,
			'publish_posts'          => $cap,
			'read_private_posts'     => $cap,
			'delete_posts'           => $cap,
			'delete_private_posts'   => $cap,
			'delete_published_posts' => $cap,
			'delete_others_posts'    => $cap,
			'create_posts'           => $cap,
		),
	);

	register_post_type(
		'bap_banner',
		array_merge(
			$shared,
			array(
				'labels'        => array(
					'name'               => __( 'Banners', 'banners-and-popups' ),
					'singular_name'      => __( 'Banner', 'banners-and-popups' ),
					'menu_name'          => __( 'Banners and Popups', 'banners-and-popups' ),
					'all_items'          => __( 'Banners', 'banners-and-popups' ),
					'add_new'            => __( 'Add Banner', 'banners-and-popups' ),
					'add_new_item'       => __( 'Add New Banner', 'banners-and-popups' ),
					'edit_item'          => __( 'Edit Banner', 'banners-and-popups' ),
					'new_item'           => __( 'New Banner', 'banners-and-popups' ),
					'search_items'       => __( 'Search Banners', 'banners-and-popups' ),
					'not_found'          => __( 'No banners found.', 'banners-and-popups' ),
					'not_found_in_trash' => __( 'No banners found in Trash.', 'banners-and-popups' ),
				),
				'show_in_menu'  => true,
				'menu_icon'     => 'dashicons-megaphone',
				'menu_position' => 56,
				'supports'      => array( 'title', 'editor', 'revisions' ),
			)
		)
	);

	register_post_type(
		'bap_popup',
		array_merge(
			$shared,
			array(
				'labels'       => array(
					'name'                  => __( 'Popups', 'banners-and-popups' ),
					'singular_name'         => __( 'Popup', 'banners-and-popups' ),
					'all_items'             => __( 'Popups', 'banners-and-popups' ),
					'add_new'               => __( 'Add Popup', 'banners-and-popups' ),
					'add_new_item'          => __( 'Add New Popup', 'banners-and-popups' ),
					'edit_item'             => __( 'Edit Popup', 'banners-and-popups' ),
					'new_item'              => __( 'New Popup', 'banners-and-popups' ),
					'search_items'          => __( 'Search Popups', 'banners-and-popups' ),
					'not_found'             => __( 'No popups found.', 'banners-and-popups' ),
					'not_found_in_trash'    => __( 'No popups found in Trash.', 'banners-and-popups' ),
				),
				// Listed under the Banners and Popups menu.
				'show_in_menu' => 'edit.php?post_type=bap_banner',
				'supports'     => array( 'title', 'editor', 'revisions' ),
			)
		)
	);
}

/**
 * Banner positions, mapped to label and description. '' is the default.
 *
 * @return array<string,array{0:string,1:string}>
 */
function bap_get_banner_positions() {
	return array(
		''       => array(
			__( 'Above the header', 'banners-and-popups' ),
			__( 'Scrolls away with the page. A fixed or sticky header is moved down while the banner is visible, then slides back up.', 'banners-and-popups' ),
		),
		'pinned' => array(
			__( 'Pinned to the top of the screen', 'banners-and-popups' ),
			__( 'Always visible. A fixed or sticky header stays just below it.', 'banners-and-popups' ),
		),
		'bottom' => array(
			__( 'Pinned to the bottom of the screen', 'banners-and-popups' ),
			__( 'Always visible, and never touches the header, so it works with any theme.', 'banners-and-popups' ),
		),
	);
}

/**
 * Add an "Add Popup" link under Popups in the admin menu.
 *
 * WordPress only adds an "Add" link for the post type that owns the menu
 * (banners); popups are listed inside it, so theirs is added here. Runs after
 * core builds the post type submenus, so it lands right after "Popups".
 */
function bap_add_popup_submenu() {
	$popup = get_post_type_object( 'bap_popup' );
	if ( ! $popup ) {
		return;
	}

	add_submenu_page(
		'edit.php?post_type=bap_banner',
		$popup->labels->add_new_item,
		$popup->labels->add_new,
		$popup->cap->create_posts,
		'post-new.php?post_type=bap_popup'
	);
}

/**
 * Settings stored as post meta, mapped to their defaults: the banner's link,
 * or the popup's button and timing. Stored under the meta key "_bap_{name}".
 *
 * @param string $post_type bap_banner or bap_popup.
 * @return array<string,mixed>
 */
function bap_get_meta_fields( $post_type ) {
	if ( 'bap_popup' !== $post_type ) {
		return array(
			'link_url'     => '',
			'link_new_tab' => '',
			'position'     => '',
		);
	}

	return array(
		'button_text'    => '',
		'button_url'     => '',
		'button_new_tab' => '',
		'delay'          => 0,
		'cookie_minutes' => 1440,
	);
}

/**
 * Read one setting, falling back to its default when not saved.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Field name from bap_get_meta_fields().
 * @param mixed  $default Default value.
 * @return mixed
 */
function bap_get_meta( $post_id, $key, $default ) {
	$value = get_post_meta( $post_id, '_bap_' . $key, true );

	return '' === $value ? $default : $value;
}

/**
 * Clean a submitted setting. An empty string means "not set" (use the default).
 *
 * @param string $key Field name.
 * @param mixed  $raw Submitted value.
 * @return string
 */
function bap_sanitize_meta( $key, $raw ) {
	$raw = is_string( $raw ) ? trim( $raw ) : '';

	switch ( $key ) {
		case 'button_url':
		case 'link_url':
			return esc_url_raw( $raw );

		case 'button_new_tab':
		case 'link_new_tab':
			return '' !== $raw ? '1' : '';

		case 'position':
			// '' = above the header (default); see bap_get_banner_positions().
			return array_key_exists( $raw, bap_get_banner_positions() ) && '' !== $raw ? $raw : '';

		case 'delay':
		case 'cookie_minutes':
			return '' === $raw ? '' : (string) max( 0, (int) $raw );

		default:
			return sanitize_text_field( $raw );
	}
}
