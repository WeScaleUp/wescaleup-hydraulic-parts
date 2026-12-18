<?php
/**
 * Automatische updates via GitHub Releases.
 *
 * Instellen (wp-config.php, optioneel):
 *   define( 'WSU_HP_GITHUB_REPO',  'WeScaleUp/wescaleup-hydraulic-parts' ); // standaard
 *   define( 'WSU_HP_GITHUB_TOKEN', 'github_pat_...' );                      // alleen nodig bij een privé-repo
 *
 * Release maken: tag bijv. v1.3.0 (hoger dan de huidige versie) en voeg bij voorkeur
 * een asset "wescaleup-hydraulic-parts.zip" toe. Zonder asset wordt de zipball gebruikt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WSU_HP_SLUG', 'wescaleup-hydraulic-parts' );

function wsu_hp_updater_repo() {
	$repo = defined( 'WSU_HP_GITHUB_REPO' ) ? WSU_HP_GITHUB_REPO : 'WeScaleUp/wescaleup-hydraulic-parts';
	return apply_filters( 'wsu_hp_github_repo', $repo );
}

function wsu_hp_updater_token() {
	return defined( 'WSU_HP_GITHUB_TOKEN' ) ? WSU_HP_GITHUB_TOKEN : '';
}

/**
 * Haalt de laatste release op (gecached).
 *
 * @return array|null
 */
function wsu_hp_updater_remote() {
	$cached = get_transient( 'wsu_hp_remote_release' );
	if ( false !== $cached ) {
		return is_array( $cached ) && ! empty( $cached['version'] ) ? $cached : null;
	}

	$headers = array(
		'Accept'     => 'application/vnd.github+json',
		'User-Agent' => 'WeScaleUp-Hydraulic-Parts/' . WSU_HP_VERSION,
	);
	if ( wsu_hp_updater_token() ) {
		$headers['Authorization'] = 'Bearer ' . wsu_hp_updater_token();
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . wsu_hp_updater_repo() . '/releases/latest',
		array( 'timeout' => 10, 'headers' => $headers )
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		set_transient( 'wsu_hp_remote_release', array(), HOUR_IN_SECONDS ); // niet blijven hameren bij fouten
		return null;
	}

	$release = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $release['tag_name'] ) ) {
		set_transient( 'wsu_hp_remote_release', array(), HOUR_IN_SECONDS );
		return null;
	}

	$package = ! empty( $release['zipball_url'] ) ? $release['zipball_url'] : '';
	if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
		foreach ( $release['assets'] as $asset ) {
			if ( isset( $asset['name'] ) && preg_match( '/^' . preg_quote( WSU_HP_SLUG, '/' ) . '.*\.zip$/i', $asset['name'] ) ) {
				$package = wsu_hp_updater_token() ? $asset['url'] : $asset['browser_download_url'];
				break;
			}
		}
	}

	$data = array(
		'version' => ltrim( $release['tag_name'], 'vV' ),
		'package' => $package,
		'url'     => isset( $release['html_url'] ) ? $release['html_url'] : '',
		'body'    => isset( $release['body'] ) ? $release['body'] : '',
	);

	set_transient( 'wsu_hp_remote_release', $data, 6 * HOUR_IN_SECONDS );
	return $data;
}

/**
 * Update melden aan WordPress.
 */
function wsu_hp_updater_check( $transient ) {
	if ( ! is_object( $transient ) ) {
		return $transient;
	}

	$basename = plugin_basename( WSU_HP_FILE );
	$remote   = wsu_hp_updater_remote();

	$item = (object) array(
		'id'          => $basename,
		'slug'        => WSU_HP_SLUG,
		'plugin'      => $basename,
		'new_version' => $remote ? $remote['version'] : WSU_HP_VERSION,
		'url'         => $remote ? $remote['url'] : '',
		'package'     => $remote ? $remote['package'] : '',
	);

	if ( $remote && $remote['package'] && version_compare( $remote['version'], WSU_HP_VERSION, '>' ) ) {
		$transient->response[ $basename ] = $item;
	} else {
		$transient->no_update[ $basename ] = $item;
	}

	return $transient;
}
add_filter( 'pre_set_site_transient_update_plugins', 'wsu_hp_updater_check' );

/**
 * Details-popup ("Details bekijken").
 */
function wsu_hp_updater_info( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || WSU_HP_SLUG !== $args->slug ) {
		return $result;
	}
	$remote = wsu_hp_updater_remote();

	return (object) array(
		'name'          => 'WeScaleUp® Hydraulic Parts',
		'slug'          => WSU_HP_SLUG,
		'version'       => $remote ? $remote['version'] : WSU_HP_VERSION,
		'author'        => '<a href="https://wescaleup.nl">WeScaleUp®</a>',
		'homepage'      => 'https://wescaleup.nl',
		'download_link' => $remote ? $remote['package'] : '',
		'sections'      => array(
			'description' => 'Post type Hydraulic Parts met merken, ACF-velden, zoeken, offerte-prefill, schema en CSV-import.',
			'changelog'   => $remote && $remote['body'] ? nl2br( esc_html( $remote['body'] ) ) : '',
		),
	);
}
add_filter( 'plugins_api', 'wsu_hp_updater_info', 20, 3 );

/**
 * Authenticatie meesturen bij het downloaden uit een privé-repo.
 */
function wsu_hp_updater_http_args( $args, $url ) {
	$token = wsu_hp_updater_token();
	if ( $token && 0 === strpos( $url, 'https://api.github.com/repos/' . wsu_hp_updater_repo() . '/' ) ) {
		$args['headers']['Authorization'] = 'Bearer ' . $token;
		if ( false !== strpos( $url, '/releases/assets/' ) ) {
			$args['headers']['Accept'] = 'application/octet-stream';
		}
	}
	return $args;
}
add_filter( 'http_request_args', 'wsu_hp_updater_http_args', 10, 2 );

/**
 * Zorgt dat de uitgepakte map weer "wescaleup-hydraulic-parts" heet (zipball heeft een andere mapnaam).
 */
function wsu_hp_updater_fix_folder( $source, $remote_source, $upgrader, $hook_extra ) {
	global $wp_filesystem;

	if ( empty( $hook_extra['plugin'] ) || plugin_basename( WSU_HP_FILE ) !== $hook_extra['plugin'] ) {
		return $source;
	}

	$target = trailingslashit( $remote_source ) . WSU_HP_SLUG . '/';
	if ( trailingslashit( $source ) === $target ) {
		return $source;
	}
	if ( $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $target ), true ) ) {
		return $target;
	}
	return new WP_Error( 'wsu_hp_rename', 'Kon de pluginmap niet hernoemen tijdens de update.' );
}
add_filter( 'upgrader_source_selection', 'wsu_hp_updater_fix_folder', 10, 4 );

/**
 * Cache legen na een update.
 */
function wsu_hp_updater_clear( $upgrader, $options ) {
	if ( isset( $options['type'] ) && 'plugin' === $options['type'] ) {
		delete_transient( 'wsu_hp_remote_release' );
	}
}
add_action( 'upgrader_process_complete', 'wsu_hp_updater_clear', 10, 2 );

/**
 * "Opnieuw controleren" (Dashboard > Updates) wist ook onze cache van de laatste release.
 */
function wsu_hp_updater_clear_on_force_check() {
	delete_transient( 'wsu_hp_remote_release' );
}
add_action( 'delete_site_transient_update_plugins', 'wsu_hp_updater_clear_on_force_check' );
