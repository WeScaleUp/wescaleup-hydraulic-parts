<?php
/**
 * Product-schema (JSON-LD) op de single-pagina van een onderdeel.
 *
 * Uitzetten:      add_filter( 'wsu_hp_enable_schema', '__return_false' );
 * Aanpassen:      add_filter( 'wsu_hp_schema', function ( $schema, $post_id ) { ... return $schema; }, 10, 2 );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wsu_hp_output_schema() {
	if ( ! is_singular( WSU_HP_POST_TYPE ) || ! apply_filters( 'wsu_hp_enable_schema', true ) ) {
		return;
	}

	$post_id = get_queried_object_id();
	$sku     = wsu_hp_get_value( 'artikelnummer_avt', $post_id );
	$mpn     = wsu_hp_get_value( 'artikelnummer_leverancier', $post_id );
	$brand   = wsu_hp_get_value( 'merk', $post_id );
	$desc    = wsu_hp_get_value( 'description', $post_id );
	$equiv   = wsu_hp_get_value( 'equivalent_nummer', $post_id );

	$schema = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Product',
		'@id'      => get_permalink( $post_id ) . '#product',
		'name'     => get_the_title( $post_id ),
		'url'      => get_permalink( $post_id ),
	);

	if ( $sku ) {
		$schema['sku'] = $sku;
	}
	if ( $mpn ) {
		$schema['mpn'] = $mpn;
	}
	if ( $brand ) {
		$schema['brand'] = array( '@type' => 'Brand', 'name' => $brand );
	}
	if ( $desc ) {
		$schema['description'] = $desc;
	}
	if ( $equiv ) {
		$schema['alternateName'] = $equiv;
	}

	$schema = apply_filters( 'wsu_hp_schema', $schema, $post_id );
	if ( empty( $schema ) ) {
		return;
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON via wp_json_encode
}
add_action( 'wp_head', 'wsu_hp_output_schema', 30 );
