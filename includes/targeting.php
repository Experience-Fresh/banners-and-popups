<?php
/**
 * Targeting: where a banner or popup shows.
 *
 * Each entry has "Show on" and "Hide on" rule lists, stored as post meta
 * _bap_show_rules and _bap_hide_rules. A rule is
 * [ 'type' => page|page_tree|prefix, 'value' => post ID or path ].
 * Internally a "none" rule means "show nowhere".
 *
 * An empty Show on list means every page. Hide on always wins.
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule types, with their admin labels.
 *
 * @return array<string,string>
 */
function bap_get_rule_types() {
	return array(
		'page_tree' => __( 'This page and its subpages', 'banners-and-popups' ),
		'page'      => __( 'This page only', 'banners-and-popups' ),
		'prefix'    => __( 'URLs starting with', 'banners-and-popups' ),
	);
}

/**
 * Rules for a post.
 *
 * An empty "show" list means every page.
 *
 * @param int    $post_id Post ID.
 * @param string $which   'show' or 'hide'.
 * @return array<int,array>
 */
function bap_get_post_rules( $post_id, $which ) {
	$stored = get_post_meta( $post_id, '_bap_' . $which . '_rules', true );
	$stored = is_array( $stored ) ? $stored : array();
	$rules  = bap_sanitize_rules( $stored );

	// Every chosen page was deleted: show nowhere, not everywhere.
	if ( 'show' === $which && $stored && ! $rules ) {
		return array(
			array(
				'type'  => 'none',
				'value' => '',
			),
		);
	}

	return $rules;
}

/**
 * Validate a rule list: known types, positive post IDs, normalised paths.
 *
 * @param array $rules          Raw rules.
 * @param bool  $require_exists Drop rules whose page no longer exists. Off when
 *                              saving or editing, so a deleted page stays
 *                              visible in the admin instead of silently
 *                              turning the entry into "every page".
 * @return array<int,array>
 */
function bap_sanitize_rules( $rules, $require_exists = true ) {
	$clean = array();

	foreach ( (array) $rules as $rule ) {
		if ( ! is_array( $rule ) || ! isset( $rule['type'], $rule['value'] ) ) {
			continue;
		}

		if ( 'page' === $rule['type'] || 'page_tree' === $rule['type'] ) {
			$id = absint( $rule['value'] );
			if ( $id && ( ! $require_exists || get_post( $id ) ) ) {
				$clean[] = array(
					'type'  => $rule['type'],
					'value' => $id,
				);
			}
		} elseif ( 'prefix' === $rule['type'] ) {
			$path = bap_normalize_target( sanitize_text_field( (string) $rule['value'] ) );
			if ( '' !== $path ) {
				$clean[] = array(
					'type'  => 'prefix',
					'value' => $path,
				);
			}
		}
	}

	return $clean;
}

/**
 * Normalise a path or URL into "/path/" form ("/" for the home page).
 *
 * @param string $target Raw path or URL.
 * @return string
 */
function bap_normalize_target( $target ) {
	$target = trim( (string) $target );

	if ( '' === $target ) {
		return '';
	}

	$parsed = wp_parse_url( $target );
	if ( is_array( $parsed ) && isset( $parsed['path'] ) ) {
		$target = $parsed['path'];
	} elseif ( is_array( $parsed ) && isset( $parsed['host'] ) ) {
		$target = '/'; // A bare site URL means the home page.
	}

	$target = '/' . ltrim( $target, '/' );
	if ( '/' !== $target ) {
		$target = rtrim( $target, '/' ) . '/';
	}

	return $target;
}

/**
 * Current request path in "/path/" form.
 *
 * @return string
 */
function bap_get_current_path() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$path        = wp_parse_url( $request_uri, PHP_URL_PATH );

	return bap_normalize_target( $path ? $path : '/' );
}

/**
 * Whether a path prefix matches the current path.
 *
 * "/" matches only the home page. Other paths match themselves and everything
 * below them, and also a page with that path.
 *
 * @param string $target       Normalised path.
 * @param string $current_path Normalised current path.
 * @return bool
 */
function bap_target_matches_path( $target, $current_path ) {
	if ( '/' === $target ) {
		return '/' === $current_path;
	}

	if ( 0 === strpos( $current_path, $target ) ) {
		return true;
	}

	$slug = trim( $target, '/' );

	return '' !== $slug && is_page( $slug );
}

/**
 * A published post's permalink path, or '' if it isn't published.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bap_get_post_path( $post_id ) {
	static $cache = array();

	if ( ! isset( $cache[ $post_id ] ) ) {
		$cache[ $post_id ] = 'publish' === get_post_status( $post_id ) ? bap_normalize_target( get_permalink( $post_id ) ) : '';
	}

	return $cache[ $post_id ];
}

/**
 * Whether the current request is this post (including a static front page or posts page).
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function bap_is_current_post( $post_id ) {
	$object = get_queried_object();

	return $object instanceof WP_Post && (int) $object->ID === (int) $post_id;
}

/**
 * Whether the current request is a descendant of this post.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function bap_current_post_descends_from( $post_id ) {
	$object = get_queried_object();

	return $object instanceof WP_Post && in_array( (int) $post_id, array_map( 'intval', get_post_ancestors( $object ) ), true );
}

/**
 * Score a rule against the current request, or null if it doesn't match.
 * Higher scores are more specific.
 *
 * @param array  $rule         Rule.
 * @param string $current_path Normalised current path.
 * @return int|null
 */
function bap_rule_score( $rule, $current_path ) {
	switch ( $rule['type'] ) {
		case 'page':
			// An exact page always beats paths and page trees.
			return bap_is_current_post( $rule['value'] ) ? 100000 + strlen( bap_get_post_path( $rule['value'] ) ) : null;

		case 'page_tree':
			$path = bap_get_post_path( $rule['value'] );
			if ( '' === $path ) {
				return null;
			}
			if ( bap_is_current_post( $rule['value'] ) || bap_current_post_descends_from( $rule['value'] ) || bap_target_matches_path( $path, $current_path ) ) {
				return strlen( $path );
			}
			return null;

		case 'prefix':
			return bap_target_matches_path( $rule['value'], $current_path ) ? strlen( $rule['value'] ) : null;

		default:
			return null;
	}
}

/**
 * How well an entry matches the current request: null if it doesn't show here,
 * 0 if it shows everywhere, higher for more specific matches.
 *
 * @param array  $entry        Prepared entry with 'show' and 'hide' rules.
 * @param string $current_path Normalised current path.
 * @return int|null
 */
function bap_entry_match_score( $entry, $current_path ) {
	foreach ( $entry['hide'] as $rule ) {
		if ( null !== bap_rule_score( $rule, $current_path ) ) {
			return null;
		}
	}

	if ( empty( $entry['show'] ) ) {
		return 0;
	}

	$best = null;
	foreach ( $entry['show'] as $rule ) {
		$score = bap_rule_score( $rule, $current_path );
		if ( null !== $score && ( null === $best || $score > $best ) ) {
			$best = $score;
		}
	}

	return $best;
}

/**
 * Plain-language summary of a rule list, for the admin list screens.
 *
 * @param array $rules Rules.
 * @return string[] One line per rule; empty for "every page".
 */
function bap_describe_rules( $rules ) {
	$types = bap_get_rule_types();
	$lines = array();

	foreach ( $rules as $rule ) {
		switch ( $rule['type'] ) {
			case 'page':
			case 'page_tree':
				$title = get_the_title( $rule['value'] );
				$title = '' !== $title ? $title : __( '(no title)', 'banners-and-popups' );
				/* translators: 1: rule type, e.g. "This page only". 2: page title. */
				$lines[] = sprintf( __( '%1$s: %2$s', 'banners-and-popups' ), $types[ $rule['type'] ], $title );
				break;

			case 'prefix':
				$lines[] = '/' === $rule['value'] ? __( 'Home page only', 'banners-and-popups' ) : $rule['value'];
				break;

			case 'none':
				$lines[] = __( 'Nowhere: the chosen pages were deleted', 'banners-and-popups' );
				break;
		}
	}

	return $lines;
}
