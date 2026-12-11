<?php
/**
 * Admin edit screen: the link field below the editor (popup button or banner
 * link), one tabbed box (Rules, Style), saving, list columns and assets.
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a post type is one of ours.
 *
 * @param string $post_type Post type.
 * @return bool
 */
function bap_is_plugin_post_type( $post_type ) {
	return in_array( $post_type, array( 'bap_banner', 'bap_popup' ), true );
}

/**
 * Title placeholder.
 *
 * @param string  $text Default placeholder.
 * @param WP_Post $post Current post.
 * @return string
 */
function bap_title_placeholder( $text, $post ) {
	if ( bap_is_plugin_post_type( $post->post_type ) ) {
		return __( 'Name (only shown in the admin)', 'banners-and-popups' );
	}
	return $text;
}
add_filter( 'enter_title_here', 'bap_title_placeholder', 10, 2 );

/**
 * Label the editor as the message.
 *
 * @param WP_Post $post Current post.
 */
function bap_message_heading( $post ) {
	if ( bap_is_plugin_post_type( $post->post_type ) ) {
		printf( '<h2 class="bap-message-heading">%s</h2>', esc_html__( 'Message', 'banners-and-popups' ) );
	}
}
add_action( 'edit_form_after_title', 'bap_message_heading' );

/**
 * Register the settings box.
 */
function bap_add_meta_boxes() {
	add_meta_box( 'bap_settings', __( 'Banner settings', 'banners-and-popups' ), 'bap_render_settings_meta_box', 'bap_banner', 'normal', 'high' );
	add_meta_box( 'bap_settings', __( 'Popup settings', 'banners-and-popups' ), 'bap_render_settings_meta_box', 'bap_popup', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'bap_add_meta_boxes' );

/**
 * Render the tabbed settings box.
 *
 * Without JavaScript all panels are shown one after another.
 *
 * @param WP_Post $post Current post.
 */
function bap_render_settings_meta_box( $post ) {
	$tabs = array(
		'rules' => array( __( 'Rules', 'banners-and-popups' ), 'bap_render_rules_panel' ),
		'style' => array( __( 'Style', 'banners-and-popups' ), 'bap_render_style_panel' ),
	);
	?>
	<div class="bap-tabs" data-storage-key="<?php echo esc_attr( 'bap-tab-' . $post->post_type ); ?>">
		<div class="nav-tab-wrapper bap-tabs__nav" role="tablist">
			<?php foreach ( $tabs as $key => $tab ) : ?>
				<button type="button" class="nav-tab bap-tabs__tab" role="tab" id="bap-tab-<?php echo esc_attr( $key ); ?>" aria-controls="bap-panel-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $tab[0] ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php foreach ( $tabs as $key => $tab ) : ?>
			<div class="bap-tabs__panel" role="tabpanel" id="bap-panel-<?php echo esc_attr( $key ); ?>" aria-labelledby="bap-tab-<?php echo esc_attr( $key ); ?>">
				<?php call_user_func( $tab[1], $post ); ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Saved popup settings (button and timing), with defaults.
 *
 * @param WP_Post $post Current post.
 * @return array<string,mixed>
 */
function bap_get_settings_values( $post ) {
	$values = array();
	foreach ( bap_get_meta_fields( $post->post_type ) as $key => $default ) {
		$values[ $key ] = bap_get_meta( $post->ID, $key, $default );
	}
	return $values;
}

/* -----------------------------------------------------------------------------
 * Rules tab: Show on / Hide on, plus timing for popups
 * -------------------------------------------------------------------------- */

/**
 * Render the Rules tab.
 *
 * @param WP_Post $post Current post.
 */
function bap_render_rules_panel( $post ) {
	bap_render_targeting_panel( $post );

	$values = bap_get_settings_values( $post );

	if ( 'bap_banner' === $post->post_type ) {
		?>
		<h3 class="bap-section-title bap-section-title--rules"><?php esc_html_e( 'Position', 'banners-and-popups' ); ?></h3>
		<fieldset class="bap-positions">
			<legend class="screen-reader-text"><?php esc_html_e( 'Position', 'banners-and-popups' ); ?></legend>
			<?php foreach ( bap_get_banner_positions() as $value => $position ) : ?>
				<label class="bap-position">
					<input type="radio" name="bap[position]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $values['position'], $value ); ?>>
					<span>
						<strong><?php echo esc_html( $position[0] ); ?></strong>
						<span class="description"><?php echo esc_html( $position[1] ); ?></span>
					</span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<?php
		return;
	}
	?>
	<h3 class="bap-section-title bap-section-title--rules"><?php esc_html_e( 'Timing', 'banners-and-popups' ); ?></h3>
	<table class="form-table bap-style-table" role="presentation">
		<tr>
			<th scope="row"><label for="bap-delay"><?php esc_html_e( 'Delay (ms)', 'banners-and-popups' ); ?></label></th>
			<td>
				<input type="number" class="small-text" id="bap-delay" name="bap[delay]" value="<?php echo esc_attr( $values['delay'] ); ?>" min="0" step="1">
				<p class="description"><?php esc_html_e( 'Milliseconds before the popup opens. 0 opens it immediately.', 'banners-and-popups' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="bap-cookie-minutes"><?php esc_html_e( 'Hide after closing (minutes)', 'banners-and-popups' ); ?></label></th>
			<td>
				<input type="number" class="small-text" id="bap-cookie-minutes" name="bap[cookie_minutes]" value="<?php echo esc_attr( $values['cookie_minutes'] ); ?>" min="0" step="1">
				<p class="description"><?php esc_html_e( 'How long a visitor won\'t see it again after closing it. 0 = show on every visit. 1440 = 1 day, 10080 = 1 week.', 'banners-and-popups' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

/* -----------------------------------------------------------------------------
 * Link field below the editor: the popup's button, or the banner's link.
 * Edited in the core "Insert/edit link" dialog (like ACF's link field).
 * -------------------------------------------------------------------------- */

/**
 * Settings for the link field of a post type.
 *
 * @param string $post_type bap_banner or bap_popup.
 * @return array
 */
function bap_link_field_config( $post_type ) {
	if ( 'bap_popup' === $post_type ) {
		return array(
			'heading'     => __( 'Button', 'banners-and-popups' ),
			'text'        => 'button_text',
			'url'         => 'button_url',
			'new_tab'     => 'button_new_tab',
			'text_label'  => __( 'Button text', 'banners-and-popups' ),
			'url_label'   => __( 'Button link', 'banners-and-popups' ),
			'add'         => __( 'Add button', 'banners-and-popups' ),
			'edit'        => __( 'Edit button', 'banners-and-popups' ),
			'description' => __( 'Shown below the message. The button only appears when it has both text and a link.', 'banners-and-popups' ),
		);
	}

	return array(
		'heading'     => __( 'Link', 'banners-and-popups' ),
		'text'        => '',
		'url'         => 'link_url',
		'new_tab'     => 'link_new_tab',
		'text_label'  => '',
		'url_label'   => __( 'Banner link', 'banners-and-popups' ),
		'add'         => __( 'Add link', 'banners-and-popups' ),
		'edit'        => __( 'Edit link', 'banners-and-popups' ),
		'description' => __( 'Optional. Makes the whole banner clickable. Links inside the message still go to their own pages.', 'banners-and-popups' ),
	);
}

/**
 * Render the link field below the editor.
 *
 * With JavaScript the inputs are hidden and edited through the core
 * "Insert/edit link" dialog (URL or page search, text, new tab). Without
 * JavaScript the plain inputs are shown.
 *
 * @param WP_Post $post Current post.
 */
function bap_render_link_field( $post ) {
	if ( ! bap_is_plugin_post_type( $post->post_type ) ) {
		return;
	}

	$config = bap_link_field_config( $post->post_type );
	$values = bap_get_settings_values( $post );
	$text   = '' !== $config['text'];

	wp_nonce_field( 'bap_save_settings', 'bap_settings_nonce' );
	?>
	<div class="bap-link-field" id="bap-link-field" data-has-text="<?php echo $text ? '1' : '0'; ?>">
		<h2 class="bap-message-heading"><?php echo esc_html( $config['heading'] ); ?></h2>

		<div class="bap-link-field__box">
			<div class="bap-link-field__summary" hidden>
				<p class="bap-link-field__preview" hidden>
					<?php if ( $text ) : ?>
						<strong class="bap-link-field__text"></strong>
					<?php endif; ?>
					<a class="bap-link-field__url" href="#" target="_blank" rel="noopener noreferrer"></a>
					<span class="bap-link-field__new-tab description" hidden><?php esc_html_e( '(opens in a new tab)', 'banners-and-popups' ); ?></span>
				</p>
				<p class="bap-link-field__actions">
					<button type="button" class="button bap-link-field__edit" data-label-add="<?php echo esc_attr( $config['add'] ); ?>" data-label-edit="<?php echo esc_attr( $config['edit'] ); ?>"><?php echo esc_html( $config['add'] ); ?></button>
					<button type="button" class="button-link button-link-delete bap-link-field__remove" hidden><?php esc_html_e( 'Remove', 'banners-and-popups' ); ?></button>
				</p>
			</div>

			<table class="form-table bap-link-field__inputs" role="presentation">
				<?php if ( $text ) : ?>
					<tr>
						<th scope="row"><label for="bap-link-text"><?php echo esc_html( $config['text_label'] ); ?></label></th>
						<td><input type="text" class="regular-text bap-link-field__text-input" id="bap-link-text" name="bap[<?php echo esc_attr( $config['text'] ); ?>]" value="<?php echo esc_attr( $values[ $config['text'] ] ); ?>"></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><label for="bap-link-url"><?php echo esc_html( $config['url_label'] ); ?></label></th>
					<td>
						<input type="text" class="large-text code bap-link-field__url-input" id="bap-link-url" name="bap[<?php echo esc_attr( $config['url'] ); ?>]" value="<?php echo esc_attr( $values[ $config['url'] ] ); ?>" placeholder="https://">
						<p>
							<label>
								<input type="checkbox" class="bap-link-field__new-tab-input" name="bap[<?php echo esc_attr( $config['new_tab'] ); ?>]" value="1" <?php checked( '1', (string) $values[ $config['new_tab'] ] ); ?>>
								<?php esc_html_e( 'Open in a new tab', 'banners-and-popups' ); ?>
							</label>
						</p>
					</td>
				</tr>
			</table>

			<p class="description"><?php echo esc_html( $config['description'] ); ?></p>
		</div>

		<?php // wpLink writes the chosen link here; the script reads it back into the fields above. ?>
		<textarea id="bap-link-textarea" class="screen-reader-text" tabindex="-1" aria-hidden="true"></textarea>
	</div>
	<?php
}
add_action( 'edit_form_after_editor', 'bap_render_link_field' );

/**
 * Make sure the link dialog markup is on the page, even if the editor's
 * link button has been removed.
 */
function bap_print_link_dialog() {
	$screen = get_current_screen();
	if ( $screen && bap_is_plugin_post_type( $screen->post_type ) && 'post' === $screen->base && class_exists( '_WP_Editors' ) ) {
		_WP_Editors::wp_link_dialog();
	}
}
add_action( 'admin_footer', 'bap_print_link_dialog' );

/**
 * Save the link field (popup button or banner link) and popup timing.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function bap_save_settings( $post_id, $post ) {
	if ( ! bap_can_save( $post_id, 'bap_settings_nonce', 'bap_save_settings' ) ) {
		return;
	}

	$submitted = isset( $_POST['bap'] ) && is_array( $_POST['bap'] ) ? wp_unslash( $_POST['bap'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- nonce checked in bap_can_save(); each value is sanitized below.

	foreach ( array_keys( bap_get_meta_fields( $post->post_type ) ) as $key ) {
		$value = bap_sanitize_meta( $key, isset( $submitted[ $key ] ) ? $submitted[ $key ] : '' );

		if ( '' === $value ) {
			delete_post_meta( $post_id, '_bap_' . $key );
		} else {
			update_post_meta( $post_id, '_bap_' . $key, wp_slash( $value ) );
		}
	}
}
add_action( 'save_post_bap_banner', 'bap_save_settings', 10, 2 );
add_action( 'save_post_bap_popup', 'bap_save_settings', 10, 2 );

/**
 * Common checks before saving a panel.
 *
 * @param int    $post_id Post ID.
 * @param string $field   Nonce field name.
 * @param string $action  Nonce action.
 * @return bool
 */
function bap_can_save( $post_id, $field, $action ) {
	if ( ! isset( $_POST[ $field ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ $field ] ) ), $action ) ) {
		return false;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return false;
	}
	return current_user_can( 'edit_post', $post_id );
}

/* -----------------------------------------------------------------------------
 * Style
 * -------------------------------------------------------------------------- */

/**
 * Render the Style panel.
 *
 * @param WP_Post $post Current post.
 */
function bap_render_style_panel( $post ) {
	$is_popup = 'bap_popup' === $post->post_type;
	$style    = bap_get_style( $post->ID, $post->post_type );
	$can_css  = current_user_can( 'edit_css' );
	$root     = $is_popup ? __( 'this popup', 'banners-and-popups' ) : __( 'this banner', 'banners-and-popups' );

	wp_nonce_field( 'bap_save_style', 'bap_style_nonce' );
	?>
	<p class="description bap-style-intro"><?php esc_html_e( 'Leave a field empty to use the default.', 'banners-and-popups' ); ?></p>

	<?php if ( $is_popup ) : ?>
		<h3 class="bap-section-title"><?php esc_html_e( 'Image', 'banners-and-popups' ); ?></h3>
		<div class="bap-image-field">
			<input type="hidden" class="bap-image-field__id" name="bap_style[image]" value="<?php echo esc_attr( $style['image'] ? $style['image'] : '' ); ?>">
			<div class="bap-image-field__preview"><?php echo $style['image'] ? wp_get_attachment_image( $style['image'], 'medium' ) : ''; ?></div>
			<p>
				<button type="button" class="button bap-image-field__select" data-label-add="<?php esc_attr_e( 'Select image', 'banners-and-popups' ); ?>" data-label-replace="<?php esc_attr_e( 'Replace image', 'banners-and-popups' ); ?>"><?php echo $style['image'] ? esc_html__( 'Replace image', 'banners-and-popups' ) : esc_html__( 'Select image', 'banners-and-popups' ); ?></button>
				<button type="button" class="button-link button-link-delete bap-image-field__remove" <?php echo $style['image'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove image', 'banners-and-popups' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'Shown beside the message. Without an image, the popup is a simple box.', 'banners-and-popups' ); ?></p>
		</div>
	<?php endif; ?>

	<h3 class="bap-section-title"><?php esc_html_e( 'Colors', 'banners-and-popups' ); ?></h3>
	<?php
	$color_rows = array(
		array(
			'label'      => $is_popup ? __( 'Popup', 'banners-and-popups' ) : __( 'Banner', 'banners-and-popups' ),
			'background' => array( 'background', '#1f2937', $is_popup ? __( 'Behind the whole popup', 'banners-and-popups' ) : __( 'Behind the whole banner', 'banners-and-popups' ) ),
			'text'       => array( 'text_color', '#ffffff', $is_popup ? __( 'Message and close button', 'banners-and-popups' ) : __( 'Message and links', 'banners-and-popups' ) ),
		),
	);
	if ( $is_popup ) {
		$color_rows[] = array(
			'label'      => __( 'Button', 'banners-and-popups' ),
			'background' => array( 'button_background', '#2563eb', __( 'Button fill', 'banners-and-popups' ) ),
			'text'       => array( 'button_color', '#ffffff', __( 'Button label', 'banners-and-popups' ) ),
		);
	}
	?>
	<table class="bap-color-grid">
		<thead>
			<tr>
				<td></td>
				<th scope="col"><?php esc_html_e( 'Background', 'banners-and-popups' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Text', 'banners-and-popups' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $color_rows as $row ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
					<?php
					/* translators: 1: "Popup", "Banner" or "Button"; 2: "background" or "text". */
					bap_color_cell( $row['background'], sprintf( __( '%1$s %2$s color', 'banners-and-popups' ), $row['label'], __( 'background', 'banners-and-popups' ) ), $style );
					/* translators: 1: "Popup", "Banner" or "Button"; 2: "background" or "text". */
					bap_color_cell( $row['text'], sprintf( __( '%1$s %2$s color', 'banners-and-popups' ), $row['label'], __( 'text', 'banners-and-popups' ) ), $style );
					?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<h3 class="bap-section-title"><?php esc_html_e( 'Typography', 'banners-and-popups' ); ?></h3>
	<table class="form-table bap-style-table" role="presentation">
		<tr>
			<th scope="row"><label for="bap-style-font-size"><?php esc_html_e( 'Font size', 'banners-and-popups' ); ?></label></th>
			<td>
				<?php bap_length_input( 'bap_style[font_size]', 'bap-style-font-size', $style['font_size'], $is_popup ? '1.5rem' : __( 'Theme', 'banners-and-popups' ) ); ?>
				<p class="description"><?php esc_html_e( 'The font is always the theme\'s, so it matches the site.', 'banners-and-popups' ); ?></p>
			</td>
		</tr>
	</table>

	<h3 class="bap-section-title"><?php esc_html_e( 'Spacing', 'banners-and-popups' ); ?></h3>
	<table class="form-table bap-style-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Padding', 'banners-and-popups' ); ?></th>
			<td><?php bap_spacing_inputs( 'padding', __( 'Padding', 'banners-and-popups' ), $style['padding'], $is_popup ? array( '40px', '40px', '40px', '40px' ) : array( '8px', '16px', '8px', '16px' ), false ); ?></td>
		</tr>
		<?php if ( ! $is_popup ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Margin', 'banners-and-popups' ); ?></th>
				<td><?php bap_spacing_inputs( 'margin', __( 'Margin', 'banners-and-popups' ), $style['margin'], array( '0', '0', '0', '0' ), true ); ?></td>
			</tr>
		<?php endif; ?>
		<?php if ( $is_popup ) : ?>
			<tr>
				<th scope="row"><label for="bap-style-width"><?php esc_html_e( 'Width', 'banners-and-popups' ); ?></label></th>
				<td>
					<?php bap_length_input( 'bap_style[width]', 'bap-style-width', $style['width'], '520px' ); ?>
					<p class="description"><?php esc_html_e( 'Default: 520px, or 800px with an image. Never wider than the screen.', 'banners-and-popups' ); ?></p>
				</td>
			</tr>
		<?php endif; ?>
	</table>
	<p class="description"><?php esc_html_e( 'Sizes accept px, em, rem, %, vh or vw. A plain number means px.', 'banners-and-popups' ); ?></p>

	<h3 class="bap-section-title"><label for="bap-style-custom-css"><?php esc_html_e( 'Custom CSS', 'banners-and-popups' ); ?></label></h3>
	<textarea class="large-text code bap-custom-css" id="bap-style-custom-css" name="bap_style[custom_css]" rows="8" placeholder="<?php echo esc_attr( "border-radius: 8px;\n\na {\n  color: inherit;\n}\n\n&:hover {\n  opacity: 0.95;\n}" ); ?>" <?php echo $can_css ? '' : 'readonly'; ?>><?php echo esc_textarea( $style['custom_css'] ); ?></textarea>
	<p class="description">
		<?php
		printf(
			/* translators: 1: "this banner" or "this popup", 2: the & selector. */
			esc_html__( 'Everything here is scoped to %1$s automatically: write properties directly, nest selectors for the inside (e.g. a { … }), and use %2$s for the element itself (e.g. %2$s:hover). Only applies on pages where it shows.', 'banners-and-popups' ),
			esc_html( $root ),
			'<code>&amp;</code>'
		);
		?>
		<?php if ( ! $can_css ) : ?>
			<br><?php esc_html_e( 'Only users who can edit site CSS can change this.', 'banners-and-popups' ); ?>
		<?php endif; ?>
	</p>
	<?php
}

/**
 * Render one color picker cell with its sublabel.
 *
 * @param array  $field Field: key, stylesheet default (for the picker's Default button), sublabel.
 * @param string $label Accessible label, e.g. "Popup background color".
 * @param array  $style Saved style.
 */
function bap_color_cell( $field, $label, $style ) {
	list( $key, $default, $sublabel ) = $field;
	$id = 'bap-style-' . str_replace( '_', '-', $key );
	?>
	<td>
		<input type="text" class="bap-color-field" id="<?php echo esc_attr( $id ); ?>" name="bap_style[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $style[ $key ] ); ?>" data-default-color="<?php echo esc_attr( $default ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" aria-describedby="<?php echo esc_attr( $id . '-desc' ); ?>">
		<p class="description bap-color-grid__sublabel" id="<?php echo esc_attr( $id . '-desc' ); ?>"><?php echo esc_html( $sublabel ); ?></p>
	</td>
	<?php
}

/**
 * Render a CSS length input.
 *
 * @param string $name        Field name.
 * @param string $id          Field ID.
 * @param string $value       Saved value.
 * @param string $placeholder Default shown when empty.
 * @param bool   $for_margin  Allow negative values and "auto".
 * @param string $label       Accessible label, when there's no visible <label>.
 */
function bap_length_input( $name, $id, $value, $placeholder, $for_margin = false, $label = '' ) {
	$pattern = $for_margin ? '-?[0-9]*\.?[0-9]+(px|em|rem|%|vh|vw)?|auto' : '[0-9]*\.?[0-9]+(px|em|rem|%|vh|vw)?';
	?>
	<input type="text" class="bap-length" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" pattern="<?php echo esc_attr( $pattern ); ?>" title="<?php esc_attr_e( 'A number, optionally followed by px, em, rem, %, vh or vw', 'banners-and-popups' ); ?>"<?php echo '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : ''; ?>>
	<?php
}

/**
 * Render top/right/bottom/left inputs.
 *
 * @param string   $key          Field key (padding or margin).
 * @param string   $label        Group label.
 * @param string[] $values       Saved values by side.
 * @param string[] $placeholders Defaults: top, right, bottom, left.
 * @param bool     $for_margin   Allow negative values and "auto".
 */
function bap_spacing_inputs( $key, $label, $values, $placeholders, $for_margin ) {
	$sides = array(
		'top'    => __( 'Top', 'banners-and-popups' ),
		'right'  => __( 'Right', 'banners-and-popups' ),
		'bottom' => __( 'Bottom', 'banners-and-popups' ),
		'left'   => __( 'Left', 'banners-and-popups' ),
	);
	?>
	<fieldset class="bap-spacing">
		<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
		<?php $i = 0; ?>
		<?php foreach ( $sides as $side => $side_label ) : ?>
			<span class="bap-spacing__side">
				<?php
				bap_length_input(
					'bap_style[' . $key . '][' . $side . ']',
					'bap-style-' . $key . '-' . $side,
					$values[ $side ],
					$placeholders[ $i++ ],
					$for_margin,
					$label . ' ' . $side_label
				);
				?>
				<span class="bap-spacing__label" aria-hidden="true"><?php echo esc_html( $side_label ); ?></span>
			</span>
		<?php endforeach; ?>
	</fieldset>
	<?php
}

/**
 * Save the Style panel.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function bap_save_style( $post_id, $post ) {
	if ( ! bap_can_save( $post_id, 'bap_style_nonce', 'bap_save_style' ) ) {
		return;
	}

	$raw = isset( $_POST['bap_style'] ) && is_array( $_POST['bap_style'] ) ? wp_unslash( $_POST['bap_style'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- nonce checked in bap_can_save(); sanitized by bap_sanitize_style().

	// Custom CSS can only be changed by users allowed to edit site CSS.
	if ( ! current_user_can( 'edit_css' ) ) {
		$existing          = bap_get_style( $post_id, $post->post_type );
		$raw['custom_css'] = $existing['custom_css'];
	}

	$style = bap_sanitize_style( $raw, $post->post_type );

	if ( bap_style_is_empty( $style ) ) {
		delete_post_meta( $post_id, '_bap_style' );
	} else {
		update_post_meta( $post_id, '_bap_style', wp_slash( $style ) );
	}
}
add_action( 'save_post_bap_banner', 'bap_save_style', 10, 2 );
add_action( 'save_post_bap_popup', 'bap_save_style', 10, 2 );

/* -----------------------------------------------------------------------------
 * Assets
 * -------------------------------------------------------------------------- */

/**
 * Load admin scripts and styles on banner and popup edit screens.
 *
 * @param string $hook_suffix Current admin page.
 */
function bap_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || ! bap_is_plugin_post_type( $screen->post_type ) ) {
		return;
	}

	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_media();
	// SCSS mode highlights nested rules; the saved CSS is plain native nesting.
	$code_editor = current_user_can( 'edit_css' ) ? wp_enqueue_code_editor( array( 'type' => 'text/x-scss' ) ) : false;

	// The core link dialog, used by the link field below the editor.
	wp_enqueue_script( 'wplink' );
	wp_enqueue_style( 'editor-buttons' );

	wp_enqueue_style(
		'bap-admin',
		BAP_PLUGIN_URL . 'assets/css/admin.css',
		array( 'wp-color-picker' ),
		filemtime( BAP_PLUGIN_DIR . 'assets/css/admin.css' )
	);
	wp_enqueue_script(
		'bap-admin',
		BAP_PLUGIN_URL . 'assets/js/admin.js',
		array( 'jquery', 'wp-color-picker', 'wp-api-fetch' ),
		filemtime( BAP_PLUGIN_DIR . 'assets/js/admin.js' ),
		true
	);
	wp_localize_script(
		'bap-admin',
		'bapAdmin',
		array(
			// Theme palette swatches for the color pickers; at most 16 so they stay clickable.
			'palette'    => array_slice( bap_get_theme_palette(), 0, 16 ),
			'codeEditor' => $code_editor,
			'i18n'       => array(
				'noResults'   => __( 'No matching pages.', 'banners-and-popups' ),
				'untitled'    => __( '(no title)', 'banners-and-popups' ),
				'chooseImage' => __( 'Choose popup image', 'banners-and-popups' ),
				'useImage'    => __( 'Use this image', 'banners-and-popups' ),
				'noText'      => __( '(no text: the button won\'t show)', 'banners-and-popups' ),
				'noLink'      => __( '(no link: the button won\'t show)', 'banners-and-popups' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'bap_admin_assets' );

/* -----------------------------------------------------------------------------
 * List screen
 * -------------------------------------------------------------------------- */

/**
 * Add a Shows on column after the title.
 *
 * @param array<string,string> $columns List table columns.
 * @return array<string,string>
 */
function bap_admin_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['bap_target'] = __( 'Shows on', 'banners-and-popups' );
		}
	}
	return $new;
}
add_filter( 'manage_bap_banner_posts_columns', 'bap_admin_columns' );
add_filter( 'manage_bap_popup_posts_columns', 'bap_admin_columns' );

/**
 * Output the custom column values.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function bap_admin_column_content( $column, $post_id ) {
	if ( 'bap_target' !== $column ) {
		return;
	}

	$show = bap_describe_rules( bap_get_post_rules( $post_id, 'show' ) );
	$hide = bap_describe_rules( bap_get_post_rules( $post_id, 'hide' ) );

	echo $show ? implode( '<br>', array_map( 'esc_html', $show ) ) : esc_html__( 'Every page', 'banners-and-popups' );
	if ( $hide ) {
		echo '<br><span class="description">' . esc_html(
			/* translators: %s: list of pages or paths. */
			sprintf( __( 'Except %s', 'banners-and-popups' ), implode( ', ', $hide ) )
		) . '</span>';
	}
}
add_action( 'manage_bap_banner_posts_custom_column', 'bap_admin_column_content', 10, 2 );
add_action( 'manage_bap_popup_posts_custom_column', 'bap_admin_column_content', 10, 2 );
