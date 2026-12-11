<?php
/**
 * Admin Rules tab: Show on / Hide on rule rows.
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Show on / Hide on rules.
 *
 * @param WP_Post $post Current post.
 */
function bap_render_targeting_panel( $post ) {
	wp_nonce_field( 'bap_save_targeting', 'bap_targeting_nonce' );
	bap_render_rules_ui( $post );
}

/**
 * Render the Show on / Hide on rule rows.
 *
 * @param WP_Post $post Current post.
 */
function bap_render_rules_ui( $post ) {
	$groups = array(
		'show' => array(
			'label' => __( 'Show on', 'banners-and-popups' ),
			'empty' => __( 'No rules: shows on every page.', 'banners-and-popups' ),
		),
		'hide' => array(
			'label' => __( 'Hide on', 'banners-and-popups' ),
			'help'  => __( 'Hide on rules always win: pages matching any of these never show it, even if they match a Show on rule.', 'banners-and-popups' ),
			'empty' => __( 'No rules: not hidden anywhere.', 'banners-and-popups' ),
		),
	);
	?>
	<div class="bap-rules-ui">
		<?php foreach ( $groups as $which => $group ) : ?>
			<?php
			$rules = get_post_meta( $post->ID, '_bap_' . $which . '_rules', true );
			$rules = bap_sanitize_rules( is_array( $rules ) ? $rules : array(), false );
			$name  = 'bap_rules[' . $which . ']';
			?>
			<div class="bap-targeting-group bap-rules" data-name="<?php echo esc_attr( $name ); ?>">
				<p class="bap-targeting-label"><?php echo esc_html( $group['label'] ); ?></p>
				<?php if ( ! empty( $group['help'] ) ) : ?>
					<p class="description bap-rules__help"><?php echo esc_html( $group['help'] ); ?></p>
				<?php endif; ?>
				<p class="description bap-rules__empty"><?php echo esc_html( $group['empty'] ); ?></p>
				<ul class="bap-rules__list">
					<?php
					foreach ( $rules as $index => $rule ) {
						bap_render_rule_row( $name, (string) $index, $rule );
					}
					?>
				</ul>
				<button type="button" class="button bap-rules__add"><?php esc_html_e( 'Add rule', 'banners-and-popups' ); ?></button>
			</div>
		<?php endforeach; ?>

		<template id="bap-rule-template">
			<?php bap_render_rule_row( '__NAME__', '__INDEX__', array() ); ?>
		</template>
	</div>
	<?php
}

/**
 * Render one rule row.
 *
 * @param string $name  Field name prefix, e.g. bap_rules[show].
 * @param string $index Row key.
 * @param array  $rule  Rule (empty for a new row).
 */
function bap_render_rule_row( $name, $index, $rule ) {
	$type    = isset( $rule['type'] ) ? $rule['type'] : 'page_tree';
	$is_page = in_array( $type, array( 'page', 'page_tree' ), true );
	$page_id = $is_page && ! empty( $rule['value'] ) ? (int) $rule['value'] : 0;
	$title   = '';
	if ( $page_id ) {
		$title = get_post( $page_id ) ? get_the_title( $page_id ) : __( '(deleted page)', 'banners-and-popups' );
	}
	$path    = 'prefix' === $type && isset( $rule['value'] ) ? $rule['value'] : '';
	$field   = $name . '[' . $index . ']';
	?>
	<li class="bap-rule">
		<label class="screen-reader-text" for="bap-rule-type-<?php echo esc_attr( $index . '-' . md5( $name ) ); ?>"><?php esc_html_e( 'Rule type', 'banners-and-popups' ); ?></label>
		<select class="bap-rule__type" id="bap-rule-type-<?php echo esc_attr( $index . '-' . md5( $name ) ); ?>" name="<?php echo esc_attr( $field . '[type]' ); ?>">
			<?php foreach ( bap_get_rule_types() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>

		<span class="bap-rule__page">
			<input type="hidden" class="bap-rule__page-id" name="<?php echo esc_attr( $field . '[page]' ); ?>" value="<?php echo esc_attr( $page_id ? $page_id : '' ); ?>">
			<input type="text" class="regular-text bap-rule__search" value="<?php echo esc_attr( $title ); ?>" data-selected-id="<?php echo esc_attr( $page_id ? $page_id : '' ); ?>" data-selected-title="<?php echo esc_attr( $title ); ?>" placeholder="<?php esc_attr_e( 'Search pages…', 'banners-and-popups' ); ?>" aria-label="<?php esc_attr_e( 'Search pages', 'banners-and-popups' ); ?>" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list">
			<ul class="bap-rule__results" role="listbox" hidden></ul>
		</span>

		<span class="bap-rule__prefix">
			<input type="text" class="regular-text code" name="<?php echo esc_attr( $field . '[path]' ); ?>" value="<?php echo esc_attr( $path ); ?>" placeholder="/blog/" aria-label="<?php esc_attr_e( 'Path or URL', 'banners-and-popups' ); ?>">
		</span>

		<button type="button" class="button-link button-link-delete bap-rule__remove"><?php esc_html_e( 'Remove', 'banners-and-popups' ); ?></button>
	</li>
	<?php
}

/**
 * Turn submitted rule rows into a rule list.
 *
 * @param mixed $rows Submitted rows.
 * @return array<int,array>
 */
function bap_rules_from_submission( $rows ) {
	$rules = array();

	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		if ( ! is_array( $row ) || empty( $row['type'] ) ) {
			continue;
		}
		$rules[] = array(
			'type'  => (string) $row['type'],
			'value' => 'prefix' === $row['type']
				? ( isset( $row['path'] ) ? (string) $row['path'] : '' )
				: ( isset( $row['page'] ) ? (string) $row['page'] : '' ),
		);
	}

	return bap_sanitize_rules( $rules, false );
}

/**
 * Save the Show on / Hide on rules.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function bap_save_targeting( $post_id, $post ) {
	if ( ! isset( $_POST['bap_targeting_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bap_targeting_nonce'] ) ), 'bap_save_targeting' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$rows = isset( $_POST['bap_rules'] ) && is_array( $_POST['bap_rules'] ) ? wp_unslash( $_POST['bap_rules'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by bap_rules_from_submission().

	foreach ( array( 'show', 'hide' ) as $which ) {
		$rules = bap_rules_from_submission( isset( $rows[ $which ] ) ? $rows[ $which ] : array() );
		if ( $rules ) {
			update_post_meta( $post_id, '_bap_' . $which . '_rules', wp_slash( $rules ) );
		} else {
			delete_post_meta( $post_id, '_bap_' . $which . '_rules' );
		}
	}
}
add_action( 'save_post_bap_banner', 'bap_save_targeting', 10, 2 );
add_action( 'save_post_bap_popup', 'bap_save_targeting', 10, 2 );
