<?php
/**
 * Loading banner and popup entries, and choosing which one a page shows.
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All published entries of one type that have something to show.
 * Newest first, so among equally specific matches the newest wins.
 *
 * @param string $type 'banner' or 'popup'.
 * @return array<int,array> Prepared entry data.
 */
function bap_get_entries( $type ) {
	static $cache = array();

	if ( isset( $cache[ $type ] ) ) {
		return $cache[ $type ];
	}

	$posts = get_posts(
		array(
			'post_type'      => 'popup' === $type ? 'bap_popup' : 'bap_banner',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);

	$entries = array();
	foreach ( $posts as $post ) {
		$entry = bap_prepare_entry( $post );
		if ( bap_entry_has_content( $entry ) ) {
			$entries[] = $entry;
		}
	}

	$cache[ $type ] = $entries;

	return $entries;
}

/**
 * Turn a banner or popup post into the data the templates use.
 *
 * @param WP_Post $post Banner or popup post.
 * @return array
 */
function bap_prepare_entry( $post ) {
	$entry = array(
		'type'    => 'bap_popup' === $post->post_type ? 'popup' : 'banner',
		'slug'    => $post->post_name,
		'message' => bap_format_message( $post->post_content ),
	);

	foreach ( bap_get_meta_fields( $post->post_type ) as $key => $default ) {
		$entry[ $key ] = bap_get_meta( $post->ID, $key, $default );
	}

	$entry['show'] = bap_get_post_rules( $post->ID, 'show' );
	$entry['hide'] = bap_get_post_rules( $post->ID, 'hide' );

	$entry['style'] = bap_get_style( $post->ID, $post->post_type );

	if ( 'popup' === $entry['type'] ) {
		$entry['image_id']       = (int) $entry['style']['image'];
		$entry['delay']          = absint( $entry['delay'] );
		$entry['cookie_minutes'] = absint( $entry['cookie_minutes'] );
		$entry['button_new_tab'] = '1' === (string) $entry['button_new_tab'];
	} else {
		$entry['link_new_tab'] = '1' === (string) $entry['link_new_tab'];
	}

	return $entry;
}

/**
 * Format editor content for display: paragraphs and typography, without
 * shortcodes or the_content filters (which could append other plugins' output).
 *
 * @param string $content Raw post content.
 * @return string HTML, or empty string when there's no visible content.
 */
function bap_format_message( $content ) {
	if ( '' === trim( wp_strip_all_tags( $content ) ) ) {
		return '';
	}

	return wpautop( wptexturize( $content ) );
}

/**
 * Whether an entry has anything to show.
 *
 * @param array $entry Prepared entry.
 * @return bool
 */
function bap_entry_has_content( $entry ) {
	if ( 'banner' === $entry['type'] ) {
		return '' !== $entry['message'];
	}

	return '' !== $entry['message']
		|| $entry['image_id'] > 0
		|| ( '' !== $entry['button_url'] && '' !== $entry['button_text'] );
}

/**
 * Choose the entry to show on this request.
 *
 * Hide rules always win. Among matches, the most specific wins (see
 * bap_rule_score()); entries without show rules match everywhere with the
 * lowest score. Ties go to the newest entry.
 *
 * @param array<int,array> $entries Prepared entries, newest first.
 * @return array|null
 */
function bap_find_matching_entry( $entries ) {
	$current_path = bap_get_current_path();
	$best_entry   = null;
	$best_score   = null;

	foreach ( $entries as $entry ) {
		$score = bap_entry_match_score( $entry, $current_path );
		// Strictly greater, so on a tie the earlier (newer) entry stays.
		if ( null !== $score && ( null === $best_score || $score > $best_score ) ) {
			$best_entry = $entry;
			$best_score = $score;
		}
	}

	return $best_entry;
}

/**
 * The banner chosen for this request, if any.
 *
 * @return array|null
 */
function bap_get_active_banner() {
	static $banner    = null;
	static $looked_up = false;

	if ( ! $looked_up ) {
		$looked_up = true;
		$banner    = bap_find_matching_entry( bap_get_entries( 'banner' ) );
	}

	return $banner;
}

/**
 * The popup chosen for this request, if any.
 *
 * @return array|null
 */
function bap_get_active_popup() {
	static $popup     = null;
	static $looked_up = false;

	if ( ! $looked_up ) {
		$looked_up = true;
		$popup     = bap_find_matching_entry( bap_get_entries( 'popup' ) );
	}

	return $popup;
}
