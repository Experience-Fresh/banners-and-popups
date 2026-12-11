<?php
/**
 * Per-entry styling: fields, sanitizing, and the CSS printed for the
 * banner or popup shown on a page.
 *
 * Stored as one array in post meta _bap_style. Empty values fall back to the
 * stylesheet defaults (assets/css/announcements.css).
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Style fields for a post type, mapped to their kind.
 *
 * Kinds: color, length, spacing, spacing_margin, image, css.
 *
 * @param string $post_type bap_banner or bap_popup.
 * @return array<string,string>
 */
function bap_get_style_fields( $post_type ) {
	if ( 'bap_popup' === $post_type ) {
		return array(
			'image'             => 'image',
			'background'        => 'color',
			'text_color'        => 'color',
			'button_background' => 'color',
			'button_color'      => 'color',
			'font_size'         => 'length',
			'width'             => 'length',
			'padding'           => 'spacing',
			'custom_css'        => 'css',
		);
	}

	return array(
		'background' => 'color',
		'text_color' => 'color',
		'font_size'  => 'length',
		'padding'    => 'spacing',
		'margin'     => 'spacing_margin',
		'custom_css' => 'css',
	);
}

/**
 * Saved style for a post, cleaned and with every field present.
 *
 * @param int    $post_id   Post ID.
 * @param string $post_type Post type.
 * @return array<string,mixed>
 */
function bap_get_style( $post_id, $post_type ) {
	$saved = get_post_meta( $post_id, '_bap_style', true );

	return bap_sanitize_style( is_array( $saved ) ? $saved : array(), $post_type );
}

/**
 * Clean submitted or stored style values. Invalid values become empty (default).
 *
 * @param array  $raw       Raw values.
 * @param string $post_type Post type.
 * @return array<string,mixed>
 */
function bap_sanitize_style( $raw, $post_type ) {
	$clean = array();

	foreach ( bap_get_style_fields( $post_type ) as $key => $kind ) {
		$value = isset( $raw[ $key ] ) ? $raw[ $key ] : '';

		switch ( $kind ) {
			case 'color':
				$clean[ $key ] = (string) sanitize_hex_color( is_string( $value ) ? trim( $value ) : '' );
				break;

			case 'length':
				$clean[ $key ] = bap_sanitize_css_length( $value );
				break;

			case 'spacing':
			case 'spacing_margin':
				$sides = array();
				foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
					$sides[ $side ] = bap_sanitize_css_length(
						is_array( $value ) && isset( $value[ $side ] ) ? $value[ $side ] : '',
						'spacing_margin' === $kind
					);
				}
				$clean[ $key ] = $sides;
				break;

			case 'image':
				$id            = absint( $value );
				$clean[ $key ] = $id && wp_attachment_is_image( $id ) ? $id : 0;
				break;

			case 'css':
				$clean[ $key ] = bap_sanitize_custom_css( $value );
				break;
		}
	}

	return $clean;
}

/**
 * Validate a CSS length such as 16px, 1.5rem, 50% or 0. A bare number gets px.
 *
 * @param mixed $value      Raw value.
 * @param bool  $for_margin Allow negative values and "auto".
 * @return string Valid length, or empty string.
 */
function bap_sanitize_css_length( $value, $for_margin = false ) {
	$value = strtolower( trim( is_scalar( $value ) ? (string) $value : '' ) );

	if ( '' === $value ) {
		return '';
	}
	if ( $for_margin && 'auto' === $value ) {
		return 'auto';
	}
	if ( ! preg_match( '/^(-?)(\d*\.?\d+)(px|em|rem|%|vh|vw)?$/', $value, $m ) ) {
		return '';
	}
	if ( '-' === $m[1] && ! $for_margin ) {
		return '';
	}

	return $m[1] . $m[2] . ( ! empty( $m[3] ) ? $m[3] : 'px' );
}

/**
 * Clean custom CSS. Removes "<" so the CSS can't close the <style> tag it's
 * printed in; nothing else in normal CSS needs it.
 *
 * @param mixed $css Raw CSS.
 * @return string
 */
function bap_sanitize_custom_css( $css ) {
	return trim( str_replace( '<', '', is_string( $css ) ? $css : '' ) );
}

/**
 * Whether an entry has any style values set.
 *
 * @param array $style Sanitized style.
 * @return bool
 */
function bap_style_is_empty( $style ) {
	foreach ( $style as $value ) {
		if ( is_array( $value ) ? array_filter( $value, 'strlen' ) : ( '' !== $value && 0 !== $value ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Build the CSS for one prepared entry.
 *
 * @param array $entry Prepared entry (type, style).
 * @return string
 */
function bap_build_entry_css( $entry ) {
	$style = $entry['style'];
	$root  = 'popup' === $entry['type'] ? '#bap-popup' : '#bap-banner';
	$rules = array();

	$add = static function ( $selector, $property, $value ) use ( &$rules ) {
		if ( '' !== $value ) {
			$rules[ $selector ][] = $property . ':' . $value;
		}
	};

	$add( $root, 'background-color', $style['background'] );
	$add( $root, 'color', $style['text_color'] );

	if ( 'popup' === $entry['type'] ) {
		$add( $root, 'width', '' !== $style['width'] ? 'min(' . $style['width'] . ', calc(100vw - 2rem))' : '' );
		$add( $root . ' .bap-popup__message', 'font-size', $style['font_size'] );
		foreach ( $style['padding'] as $side => $value ) {
			$add( $root . ' .bap-popup__content', 'padding-' . $side, $value );
		}
		$add( $root . ' .bap-popup__primary', 'background-color', $style['button_background'] );
		$add( $root . ' .bap-popup__primary', 'color', $style['button_color'] );
		if ( '' !== $style['button_background'] ) {
			$hover = $root . ' .bap-popup__primary:hover,' . $root . ' .bap-popup__primary:focus-visible';
			$add( $hover, 'background-color', $style['button_background'] );
			$add( $hover, 'filter', 'brightness(0.9)' );
		}
	} else {
		$add( $root, 'font-size', $style['font_size'] );
		foreach ( $style['margin'] as $side => $value ) {
			$add( $root, 'margin-' . $side, $value );
		}
		foreach ( $style['padding'] as $side => $value ) {
			$add( $root . ' .bap-banner__inner', 'padding-' . $side, $value );
		}
	}

	$css = '';
	foreach ( $rules as $selector => $declarations ) {
		$css .= $selector . '{' . implode( ';', $declarations ) . "}\n";
	}

	// Custom CSS is wrapped in the root selector with native CSS nesting, so it
	// only ever affects this banner or popup. Inside, & (or %root%) is the root.
	if ( '' !== $style['custom_css'] ) {
		$css .= $root . "{\n" . str_replace( '%root%', '&', $style['custom_css'] ) . "\n}\n";
	}

	return $css;
}

/**
 * The theme's color palette (theme.json or editor-color-palette support),
 * as hex colors for the admin color pickers. Empty when the theme has none.
 *
 * @return string[]
 */
function bap_get_theme_palette() {
	if ( ! function_exists( 'wp_get_global_settings' ) ) {
		return array();
	}

	$palette = wp_get_global_settings( array( 'color', 'palette' ) );
	$colors  = array();

	// Only the theme's and the site's own colors, not WordPress's generic defaults.
	foreach ( array( 'theme', 'custom' ) as $origin ) {
		if ( empty( $palette[ $origin ] ) || ! is_array( $palette[ $origin ] ) ) {
			continue;
		}
		foreach ( $palette[ $origin ] as $color ) {
			$hex = isset( $color['color'] ) ? sanitize_hex_color( $color['color'] ) : '';
			if ( $hex ) {
				$colors[] = $hex;
			}
		}
	}

	return array_values( array_unique( $colors ) );
}
