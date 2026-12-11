<?php
/**
 * Frontend output: banner and popup markup, and assets.
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output the auto-placed banner once per request.
 */
function bap_output_banner_markup() {
	static $rendered = false;
	if ( $rendered ) {
		return;
	}

	$rendered = true;
	bap_render_banner_markup();
}

/**
 * Fallback banner output for themes without wp_body_open.
 */
function bap_output_banner_markup_fallback() {
	if ( did_action( 'wp_body_open' ) > 0 ) {
		return;
	}
	bap_output_banner_markup();
}

/**
 * Render the banner chosen for this request.
 */
function bap_render_banner_markup() {
	$banner = bap_get_active_banner();

	if ( empty( $banner ) ) {
		return;
	}

	$has_link = '' !== $banner['link_url'];
	?>
	<div id="bap-banner" class="bap-banner<?php echo $has_link ? ' bap-banner--linked' : ''; ?>" data-position="<?php echo esc_attr( ! empty( $banner['position'] ) ? $banner['position'] : 'top' ); ?>">
		<div class="bap-banner__inner">
			<div class="bap-banner__message"><?php echo wp_kses_post( $banner['message'] ); ?></div>
		</div>
		<?php if ( $has_link ) : ?>
			<?php // Covers the whole banner; links inside the message sit above it and keep working. ?>
			<a class="bap-banner__link" href="<?php echo esc_url( $banner['link_url'] ); ?>"<?php echo $banner['link_new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>>
				<span class="bap-sr-only"><?php echo esc_html( bap_banner_link_label( $banner ) ); ?></span>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Accessible name for the whole-banner link: the message as plain text
 * (shortened), plus a note when it opens in a new tab.
 *
 * @param array $banner Prepared banner.
 * @return string
 */
function bap_banner_link_label( $banner ) {
	$label = wp_trim_words( $banner['message'], 20 );

	if ( $banner['link_new_tab'] ) {
		/* translators: %s: banner text. */
		$label = sprintf( __( '%s (opens in a new tab)', 'banners-and-popups' ), $label );
	}

	return $label;
}

/**
 * Render the popup chosen for this request.
 */
function bap_render_popup_markup() {
	$popup = bap_get_active_popup();

	if ( empty( $popup ) ) {
		return;
	}

	$has_button  = '' !== $popup['button_url'] && '' !== $popup['button_text'];
	$target_attr = $popup['button_new_tab'] ? ' target="_blank" rel="noopener"' : '';
	$classes     = $popup['image_id'] ? 'bap-popup bap-popup--has-image' : 'bap-popup';
	?>
	<dialog
		id="bap-popup"
		class="<?php echo esc_attr( $classes ); ?>"
		data-popup-key="<?php echo esc_attr( $popup['slug'] ); ?>"
		data-popup-delay="<?php echo esc_attr( $popup['delay'] ); ?>"
		data-cookie-minutes="<?php echo esc_attr( $popup['cookie_minutes'] ); ?>"
	>
		<div class="bap-popup__inner">
			<div class="bap-popup__content">
				<?php if ( '' !== $popup['message'] ) : ?>
					<div class="bap-popup__message"><?php echo wp_kses_post( $popup['message'] ); ?></div>
				<?php endif; ?>
				<?php if ( $has_button ) : ?>
					<div class="bap-popup__actions">
						<a class="bap-popup__primary" href="<?php echo esc_url( $popup['button_url'] ); ?>"<?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<?php echo esc_html( $popup['button_text'] ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $popup['image_id'] ) : ?>
				<div class="bap-popup__media">
					<?php
					echo wp_get_attachment_image(
						$popup['image_id'],
						'large',
						false,
						array(
							'class'   => 'bap-popup__image',
							'alt'     => '',
							'loading' => 'lazy',
							'sizes'   => '(max-width: 768px) 100vw, 400px',
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
		<button class="bap-popup__close" type="button" data-bap-close aria-label="<?php esc_attr_e( 'Close popup', 'banners-and-popups' ); ?>">×</button>
	</dialog>
	<?php
}

/**
 * Enqueue styles and scripts, plus the Style tab CSS for this page.
 */
function bap_enqueue_assets() {
	wp_enqueue_style(
		'bap-announcements',
		BAP_PLUGIN_URL . 'assets/css/announcements.css',
		array(),
		filemtime( BAP_PLUGIN_DIR . 'assets/css/announcements.css' )
	);

	wp_enqueue_script(
		'bap-announcements',
		BAP_PLUGIN_URL . 'assets/js/announcements.js',
		array(),
		filemtime( BAP_PLUGIN_DIR . 'assets/js/announcements.js' ),
		true
	);

	wp_localize_script(
		'bap-announcements',
		'bapAnnouncements',
		array(
			/**
			 * CSS selector of the element the auto banner is inserted before.
			 * Empty uses the built-in fallbacks (.site-header, header, main, first body child).
			 *
			 * @param string $selector CSS selector.
			 */
			'bannerTarget'  => (string) apply_filters( 'bap_banner_insert_before', '' ),

			/**
			 * Whether to move fixed and sticky headers below the banner. Return
			 * false to handle it in the theme with --bap-banner-offset instead.
			 *
			 * @param bool $offset Default true.
			 */
			'offsetHeaders' => (bool) apply_filters( 'bap_offset_headers', true ),
		)
	);

	// Style tab settings for the banner and popup shown on this page.
	$css = '';
	foreach ( array( bap_get_active_banner(), bap_get_active_popup() ) as $entry ) {
		if ( $entry ) {
			$css .= bap_build_entry_css( $entry );
		}
	}
	if ( '' !== $css ) {
		wp_add_inline_style( 'bap-announcements', $css );
	}
}
