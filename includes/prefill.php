<?php
/**
 * Offerteaanvraag vooraf invullen.
 *
 * - [hydraulic_part_request] maakt een knop/link met ?part=<artikelnummer>.
 * - Een klein script vult het onderdeel in op een veld in je (Elementor-)formulier:
 *   voeg in het formulierveld de CSS-class "wsu-hp-prefill" toe (Geavanceerd > CSS-klassen),
 *   of geef het veld de ID part, product, onderdeel of artikelnummer.
 * - Op de single-pagina van een onderdeel wordt het artikelnummer automatisch ingevuld.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL naar het offerteformulier voor een onderdeel.
 */
function wsu_hp_request_url( $post_id, $quote_url = '', $anchor = 'offerte' ) {
	$part = wsu_hp_get_value( 'artikelnummer_avt', $post_id );
	if ( '' === $part ) {
		$part = get_the_title( $post_id );
	}

	if ( '' !== $quote_url ) {
		$url      = $quote_url;
		$fragment = '';
		if ( false !== strpos( $url, '#' ) ) {
			list( $url, $fragment ) = explode( '#', $url, 2 );
			$fragment               = '#' . $fragment;
		}
		$sep = false === strpos( $url, '?' ) ? '?' : '&';
		return $url . $sep . 'part=' . rawurlencode( $part ) . $fragment;
	}

	return get_permalink( $post_id ) . '?part=' . rawurlencode( $part ) . ( $anchor ? '#' . $anchor : '' );
}

/**
 * [hydraulic_part_request text="Request quote" url="" anchor="offerte" id=""]
 */
function wsu_hp_shortcode_request( $atts ) {
	$atts = shortcode_atts(
		array(
			'text'   => 'Request quote',
			'url'    => '',
			'anchor' => 'offerte',
			'id'     => 0,
			'class'  => '',
		),
		$atts,
		'hydraulic_part_request'
	);

	$post_id = $atts['id'] ? (int) $atts['id'] : get_the_ID();
	if ( ! $post_id || WSU_HP_POST_TYPE !== get_post_type( $post_id ) ) {
		return '';
	}

	$class = trim( 'wsu-hp-request ' . sanitize_html_class( $atts['class'] ) );
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( wsu_hp_request_url( $post_id, $atts['url'], $atts['anchor'] ) ) . '">' . esc_html( $atts['text'] ) . '</a>';
}
add_shortcode( 'hydraulic_part_request', 'wsu_hp_shortcode_request' );

/**
 * Script laden als er iets in te vullen is.
 */
function wsu_hp_enqueue_prefill() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$value = isset( $_GET['part'] ) ? sanitize_text_field( wp_unslash( $_GET['part'] ) ) : '';

	if ( '' === $value && is_singular( WSU_HP_POST_TYPE ) ) {
		$value = wsu_hp_get_value( 'artikelnummer_avt', get_queried_object_id() );
		if ( '' === $value ) {
			$value = get_the_title( get_queried_object_id() );
		}
	}
	if ( '' === $value ) {
		return;
	}

	$selectors = apply_filters(
		'wsu_hp_prefill_selectors',
		array(
			'.wsu-hp-prefill input',
			'.wsu-hp-prefill textarea',
			'input[name$="[part]"]',
			'input[name$="[product]"]',
			'input[name$="[onderdeel]"]',
			'input[name$="[artikelnummer]"]',
		)
	);

	wp_enqueue_script( 'wsu-hp-prefill', WSU_HP_URL . 'assets/prefill.js', array(), WSU_HP_VERSION, true );
	wp_localize_script(
		'wsu-hp-prefill',
		'wsuHpPrefill',
		array(
			'value'     => $value,
			'selectors' => array_values( $selectors ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'wsu_hp_enqueue_prefill' );
