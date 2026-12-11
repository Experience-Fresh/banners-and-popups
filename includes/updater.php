<?php
/**
 * One-click updates from GitHub Releases.
 *
 * The plugin header's "Update URI" names the GitHub repository. WordPress
 * (5.8+) then skips WordPress.org for this plugin and asks us instead, via the
 * update_plugins_github.com filter. We read update.json from the repository's
 * latest release: it gives the new version and the zip to install.
 *
 * Releases are built by .github/workflows/release.yml (see RELEASING.md).
 *
 * @package BannersAndPopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether this copy is a development checkout (it has a .git folder, or a
 * .git file in a Git worktree). Release zips never include .git.
 *
 * Updates are switched off for these: updating deletes the plugin folder
 * before installing the new version, which would wipe the working copy and
 * its Git history, including through a symlink from a test site.
 *
 * @return bool
 */
function bap_is_development_copy() {
	/**
	 * Whether to treat this copy as a development checkout (no updates).
	 *
	 * @param bool $is_dev Default: whether the plugin folder contains .git.
	 */
	return (bool) apply_filters( 'bap_is_development_copy', file_exists( BAP_PLUGIN_DIR . '.git' ) );
}

/**
 * The "owner/repo" named by the Update URI header, or '' if it isn't a GitHub repository URL.
 *
 * @param string $update_uri Update URI header value.
 * @return string
 */
function bap_updater_repo( $update_uri ) {
	if ( preg_match( '#^https://github\.com/([A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+?)/?$#', (string) $update_uri, $matches ) ) {
		return $matches[1];
	}
	return '';
}

/**
 * Fetch the latest release's update.json, cached for 6 hours (1 hour after a failure).
 *
 * @param string $repo  GitHub "owner/repo".
 * @param bool   $force Skip the cache (the "Check again" button on Dashboard > Updates).
 * @return array|null Manifest, or null if unavailable.
 */
function bap_get_update_manifest( $repo, $force = false ) {
	$cache_key = 'bap_update_manifest';
	$cached    = get_site_transient( $cache_key );

	if ( ! $force && false !== $cached ) {
		return is_array( $cached ) ? $cached : null;
	}

	$manifest = null;
	$response = wp_remote_get(
		'https://github.com/' . $repo . '/releases/latest/download/update.json',
		array(
			'timeout' => 10,
			'headers' => array( 'Accept' => 'application/json' ),
		)
	);

	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if (
			is_array( $data )
			&& ! empty( $data['version'] )
			&& ! empty( $data['download_url'] )
			&& 0 === strpos( $data['download_url'], 'https://github.com/' . $repo . '/' )
		) {
			$manifest = $data;
		}
	}

	// Cache failures too (as a string), so a missing release doesn't mean a request on every check.
	set_site_transient( $cache_key, $manifest ? $manifest : 'unavailable', $manifest ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );

	return $manifest;
}

/**
 * Tell WordPress about the latest release.
 *
 * WordPress compares the version itself and shows "Update now" when it's newer.
 *
 * @param array|false $update      Update data from an earlier filter, or false.
 * @param array       $plugin_data Plugin header data.
 * @param string      $plugin_file Plugin basename.
 * @return array|false
 */
function bap_check_for_update( $update, $plugin_data, $plugin_file ) {
	if ( plugin_basename( BAP_PLUGIN_FILE ) !== $plugin_file || bap_is_development_copy() ) {
		return $update;
	}

	$repo = bap_updater_repo( $plugin_data['UpdateURI'] );
	if ( '' === $repo ) {
		return $update;
	}

	$force    = ! empty( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag set by core's "Check again" link.
	$manifest = bap_get_update_manifest( $repo, $force );
	if ( ! $manifest ) {
		return $update;
	}

	return array(
		'slug'         => dirname( $plugin_file ),
		'version'      => (string) $manifest['version'],
		'url'          => 'https://github.com/' . $repo,
		'package'      => (string) $manifest['download_url'],
		'requires'     => isset( $manifest['requires'] ) ? (string) $manifest['requires'] : '',
		'requires_php' => isset( $manifest['requires_php'] ) ? (string) $manifest['requires_php'] : '',
		'tested'       => isset( $manifest['tested'] ) ? (string) $manifest['tested'] : '',
	);
}
add_filter( 'update_plugins_github.com', 'bap_check_for_update', 10, 3 );

/**
 * Fill the "View version x details" popup with the release's changelog.
 *
 * @param false|object|array $result Result from an earlier filter.
 * @param string             $action API action.
 * @param object             $args   API arguments.
 * @return false|object|array
 */
function bap_plugin_information( $result, $action, $args ) {
	$slug = dirname( plugin_basename( BAP_PLUGIN_FILE ) );
	if ( 'plugin_information' !== $action || empty( $args->slug ) || $slug !== $args->slug || bap_is_development_copy() ) {
		return $result;
	}

	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$plugin_data = get_plugin_data( BAP_PLUGIN_FILE, false, false );
	$repo        = bap_updater_repo( $plugin_data['UpdateURI'] );
	$manifest    = '' !== $repo ? bap_get_update_manifest( $repo ) : null;
	if ( ! $manifest ) {
		return $result;
	}

	return (object) array(
		'name'          => $plugin_data['Name'],
		'slug'          => $slug,
		'version'       => (string) $manifest['version'],
		'author'        => $plugin_data['Author'],
		'homepage'      => 'https://github.com/' . $repo,
		'requires'      => isset( $manifest['requires'] ) ? (string) $manifest['requires'] : '',
		'requires_php'  => isset( $manifest['requires_php'] ) ? (string) $manifest['requires_php'] : '',
		'tested'        => isset( $manifest['tested'] ) ? (string) $manifest['tested'] : '',
		'last_updated'  => isset( $manifest['released'] ) ? (string) $manifest['released'] : '',
		'download_link' => (string) $manifest['download_url'],
		'sections'      => array(
			'description' => esc_html( $plugin_data['Description'] ),
			'changelog'   => isset( $manifest['changelog'] ) ? wp_kses_post( $manifest['changelog'] ) : '',
		),
	);
}
add_filter( 'plugins_api', 'bap_plugin_information', 10, 3 );

/**
 * Forget the cached manifest after this plugin is updated, so the next check is fresh.
 *
 * @param WP_Upgrader $upgrader Upgrader.
 * @param array       $options  Details of the update.
 */
function bap_clear_update_cache( $upgrader, $options ) {
	if (
		isset( $options['type'], $options['plugins'] )
		&& 'plugin' === $options['type']
		&& in_array( plugin_basename( BAP_PLUGIN_FILE ), (array) $options['plugins'], true )
	) {
		delete_site_transient( 'bap_update_manifest' );
	}
}
add_action( 'upgrader_process_complete', 'bap_clear_update_cache', 10, 2 );

/**
 * Keep the installed folder name when updating.
 *
 * The release zip unpacks to "banners-and-popups/". If a site installed the
 * plugin under another folder name (for example "banners-and-popups-main"
 * from GitHub's "Download ZIP"), WordPress would install the update in a new
 * folder and then fail to reactivate the plugin at its old path. Renaming the
 * unpacked folder to the current one keeps the path, so it stays active.
 *
 * @param string|WP_Error $source        Path of the unpacked update.
 * @param string          $remote_source Folder the package was unpacked into.
 * @param WP_Upgrader     $upgrader      Upgrader.
 * @param array           $hook_extra    Details of the update.
 * @return string|WP_Error
 */
function bap_keep_plugin_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
	global $wp_filesystem;

	$plugin = plugin_basename( BAP_PLUGIN_FILE );
	if ( is_wp_error( $source ) || empty( $hook_extra['plugin'] ) || $plugin !== $hook_extra['plugin'] || ! $wp_filesystem ) {
		return $source;
	}

	$folder = dirname( $plugin );
	if ( '.' === $folder || basename( $source ) === $folder ) {
		return $source;
	}

	$new_source = trailingslashit( $remote_source ) . $folder . '/';
	if ( $wp_filesystem->move( $source, $new_source, true ) ) {
		return $new_source;
	}

	return new WP_Error( 'bap_rename_failed', __( 'The update could not keep the plugin\'s folder name, so it was stopped. The installed version still works.', 'banners-and-popups' ) );
}
add_filter( 'upgrader_source_selection', 'bap_keep_plugin_folder', 10, 4 );

/**
 * Say on the Plugins screen when updates are off because this is a
 * development checkout, so a missing update notice isn't a mystery.
 *
 * @param string[] $meta        Links and notes under the plugin description.
 * @param string   $plugin_file Plugin basename.
 * @return string[]
 */
function bap_development_copy_note( $meta, $plugin_file ) {
	if ( plugin_basename( BAP_PLUGIN_FILE ) === $plugin_file && bap_is_development_copy() ) {
		$meta[] = esc_html__( 'Updates off: development copy (Git checkout)', 'banners-and-popups' );
	}
	return $meta;
}
add_filter( 'plugin_row_meta', 'bap_development_copy_note', 10, 2 );
