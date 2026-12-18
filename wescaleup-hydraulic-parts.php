<?php
/**
 * Plugin Name:       WeScaleUp® Hydraulic Parts
 * Description:       Registreert het post type "Hydraulic Parts" met de taxonomie "Merken" en de bijbehorende ACF-velden (merk, artikelnummers, equivalent, omschrijving, aantal). Werkt samen met ACF Pro op elke site.
 * Version:           1.3.0
 * Author:            WeScaleUp®
 * Author URI:        https://wescaleup.nl
 * Requires PHP:      7.4
 * Requires at least: 6.0
 * Text Domain:       wsu-hydraulic-parts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WSU_HP_VERSION', '1.3.0' );
define( 'WSU_HP_POST_TYPE', 'hydraulic_parts' );
define( 'WSU_HP_TAXONOMY', 'merken' );
define( 'WSU_HP_FILE', __FILE__ );
define( 'WSU_HP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WSU_HP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Is ACF (Pro) actief?
 */
function wsu_hp_acf_active() {
	return function_exists( 'acf_add_local_field_group' );
}

/**
 * Post type: Hydraulic Parts
 * Slug en meta-keys zijn gelijk aan de bestaande opzet op hydrauliq.nl,
 * zodat bestaande onderdelen en Elementor-templates blijven werken.
 */
function wsu_hp_register_post_type() {
	$labels = array(
		'name'               => 'Hydraulic Parts',
		'singular_name'      => 'Hydraulic Part',
		'menu_name'          => 'Hydraulic Parts',
		'add_new'            => 'Add New Part',
		'add_new_item'       => 'Add New Part',
		'edit_item'          => 'Edit Part',
		'new_item'           => 'New Part',
		'view_item'          => 'View Part',
		'search_items'       => 'Search Parts',
		'not_found'          => 'Geen onderdelen gevonden',
		'not_found_in_trash' => 'Geen onderdelen in de prullenbak',
		'all_items'          => 'Hydraulic Parts',
	);

	register_post_type(
		WSU_HP_POST_TYPE,
		array(
			'labels'            => $labels,
			'public'            => true,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_rest'      => false,
			'menu_position'     => 25,
			'menu_icon'         => 'dashicons-admin-settings',
			'has_archive'       => false,
			'rewrite'           => array( 'slug' => 'hydraulic_parts', 'with_front' => false ),
			'supports'          => array( 'title', 'revisions' ),
			'taxonomies'        => array( WSU_HP_TAXONOMY ),
			'capability_type'   => 'post',
		)
	);
}
add_action( 'init', 'wsu_hp_register_post_type', 5 );

/**
 * Taxonomie: Merken
 * De standaard metabox is uitgezet; het merk wordt gekozen via het ACF-veld.
 */
function wsu_hp_register_taxonomy() {
	$labels = array(
		'name'              => 'Merken',
		'singular_name'     => 'Merk',
		'search_items'      => 'Zoek merken',
		'all_items'         => 'Alle merken',
		'parent_item'       => 'Hoofdcategorie',
		'parent_item_colon' => 'Hoofdcategorie:',
		'edit_item'         => 'Merk bewerken',
		'update_item'       => 'Merk bijwerken',
		'add_new_item'      => 'Nieuw merk toevoegen',
		'new_item_name'     => 'Nieuwe merknaam',
		'menu_name'         => 'Merken',
	);

	register_taxonomy(
		WSU_HP_TAXONOMY,
		array( WSU_HP_POST_TYPE ),
		array(
			'labels'            => $labels,
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => false,
			'meta_box_cb'       => false,
			'rewrite'           => array( 'slug' => 'merken', 'with_front' => false ),
		)
	);
}
add_action( 'init', 'wsu_hp_register_taxonomy', 5 );

/**
 * ACF-veldgroep (in code, dus overal identiek en zonder import).
 * Veldnamen komen overeen met de bestaande post meta.
 */
function wsu_hp_register_fields() {
	if ( ! wsu_hp_acf_active() ) {
		return;
	}

	acf_add_local_field_group(
		array(
			'key'                   => 'group_wsu_hydraulic_part_details',
			'title'                 => 'Hydraulic Part Details',
			'fields'                => array(
				array(
					'key'           => 'field_wsu_hp_merk',
					'label'         => 'Merk',
					'name'          => 'merk',
					'type'          => 'taxonomy',
					'taxonomy'      => WSU_HP_TAXONOMY,
					'field_type'    => 'select',
					'allow_null'    => 1,
					'add_term'      => 0,
					'save_terms'    => 1,
					'load_terms'    => 1,
					'return_format' => 'id',
					'multiple'      => 0,
				),
				array(
					'key'   => 'field_wsu_hp_artikelnummer_avt',
					'label' => 'Artikelnummer AVT',
					'name'  => 'artikelnummer_avt',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_wsu_hp_artikelnummer_leverancier',
					'label' => 'Artikelnummer Leverancier',
					'name'  => 'artikelnummer_leverancier',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_wsu_hp_equivalent_nummer',
					'label' => 'Equivalent',
					'name'  => 'equivalent_nummer',
					'type'  => 'text',
				),
				array(
					'key'       => 'field_wsu_hp_description',
					'label'     => 'Description',
					'name'      => 'description',
					'type'      => 'textarea',
					'rows'      => 2,
					'new_lines' => '',
				),
				array(
					'key'           => 'field_wsu_hp_aantal',
					'label'         => 'Aantal',
					'name'          => 'aantal',
					'type'          => 'select',
					'choices'       => array(
						'<5' => 'Minder dan 5',
						'>5' => 'Meer dan 5',
					),
					'allow_null'    => 1,
					'return_format' => 'value',
				),
			),
			'location'              => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => WSU_HP_POST_TYPE,
					),
				),
			),
			'menu_order'            => 0,
			'position'              => 'normal',
			'style'                 => 'default',
			'label_placement'       => 'top',
			'instruction_placement' => 'label',
			'active'                => true,
		)
	);
}
add_action( 'acf/init', 'wsu_hp_register_fields' );

/**
 * Admin-lijst: extra kolommen voor snel overzicht.
 */
function wsu_hp_admin_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['wsu_hp_leverancier'] = 'Art.nr. leverancier';
			$new['wsu_hp_equivalent']  = 'Equivalent';
			$new['wsu_hp_aantal']      = 'Aantal';
		}
	}
	return $new;
}
add_filter( 'manage_' . WSU_HP_POST_TYPE . '_posts_columns', 'wsu_hp_admin_columns' );

function wsu_hp_admin_column_content( $column, $post_id ) {
	$map = array(
		'wsu_hp_leverancier' => 'artikelnummer_leverancier',
		'wsu_hp_equivalent'  => 'equivalent_nummer',
		'wsu_hp_aantal'      => 'aantal',
	);
	if ( isset( $map[ $column ] ) ) {
		$value = get_post_meta( $post_id, $map[ $column ], true );
		echo '' !== $value ? esc_html( $value ) : '&mdash;';
	}
}
add_action( 'manage_' . WSU_HP_POST_TYPE . '_posts_custom_column', 'wsu_hp_admin_column_content', 10, 2 );

/**
 * Zoeken op titel + artikelnummers (admin en frontend).
 * Zet de query var 'wsu_hp_search' op de zoekterm.
 */
function wsu_hp_admin_search( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || WSU_HP_POST_TYPE !== $query->get( 'post_type' ) ) {
		return;
	}
	$term = $query->get( 's' );
	if ( '' === $term ) {
		return;
	}
	$query->set( 's', '' );
	$query->set( 'wsu_hp_search', $term );
}
add_action( 'pre_get_posts', 'wsu_hp_admin_search' );

function wsu_hp_search_sql( $search, $query ) {
	global $wpdb;
	$term = $query->get( 'wsu_hp_search' );
	if ( '' === $term || null === $term ) {
		return $search;
	}
	$like = '%' . $wpdb->esc_like( $term ) . '%';
	return $wpdb->prepare(
		" AND ( {$wpdb->posts}.post_title LIKE %s OR EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm
			WHERE pm.post_id = {$wpdb->posts}.ID
			AND pm.meta_key IN ('artikelnummer_avt','artikelnummer_leverancier','equivalent_nummer')
			AND pm.meta_value LIKE %s
		) ) ",
		$like,
		$like
	);
}
add_filter( 'posts_search', 'wsu_hp_search_sql', 10, 2 );

/**
 * Frontend helpers
 */
function wsu_hp_fields() {
	return array( 'merk', 'artikelnummer_avt', 'artikelnummer_leverancier', 'equivalent_nummer', 'description', 'aantal' );
}

/**
 * Leest een veldwaarde als nette tekst (merk = termnaam, aantal = label).
 */
function wsu_hp_get_value( $field, $post_id ) {
	$raw = get_post_meta( $post_id, $field, true );

	if ( 'merk' === $field ) {
		$term = $raw ? get_term( (int) $raw, WSU_HP_TAXONOMY ) : null;
		if ( ! $term || is_wp_error( $term ) ) {
			$terms = get_the_terms( $post_id, WSU_HP_TAXONOMY );
			$term  = ( $terms && ! is_wp_error( $terms ) ) ? reset( $terms ) : null;
		}
		return $term ? $term->name : '';
	}

	if ( 'aantal' === $field ) {
		$labels = array( '<5' => 'Minder dan 5', '>5' => 'Meer dan 5' );
		return isset( $labels[ $raw ] ) ? $labels[ $raw ] : (string) $raw;
	}

	return is_scalar( $raw ) ? trim( (string) $raw ) : '';
}

/**
 * [hydraulic_part field="artikelnummer_avt" id="" fallback="" before="" after=""]
 * Velden: merk, artikelnummer_avt, artikelnummer_leverancier, equivalent_nummer, description, aantal
 */
function wsu_hp_shortcode_field( $atts ) {
	$atts = shortcode_atts(
		array(
			'field'    => 'artikelnummer_avt',
			'id'       => 0,
			'fallback' => '',
			'before'   => '',
			'after'    => '',
		),
		$atts,
		'hydraulic_part'
	);

	$post_id = $atts['id'] ? (int) $atts['id'] : get_the_ID();
	if ( ! $post_id || ! in_array( $atts['field'], wsu_hp_fields(), true ) ) {
		return '';
	}

	$value = wsu_hp_get_value( $atts['field'], $post_id );
	if ( '' === $value ) {
		return '' !== $atts['fallback'] ? esc_html( $atts['fallback'] ) : '';
	}

	$out = esc_html( $value );
	if ( 'description' === $atts['field'] ) {
		$out = nl2br( $out );
	}
	return wp_kses_post( $atts['before'] ) . $out . wp_kses_post( $atts['after'] );
}
add_shortcode( 'hydraulic_part', 'wsu_hp_shortcode_field' );

/**
 * [hydraulic_part_details id=""] - complete blok met alle gegevens van een onderdeel.
 * Teksten zijn aan te passen met attributen, bijv. label_part="Part number".
 */
function wsu_hp_shortcode_details( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'                   => 0,
			'show_brand'           => 'yes',
			'label_part'           => 'Part number',
			'label_description'    => 'Description',
			'label_supplier'       => 'Supplier part number',
			'label_equivalent'     => 'Equivalent',
			'label_quantity'       => 'Quantity',
			'show_quantity'        => 'no',
			'empty_supplier'       => 'No supplier part number available',
			'empty_equivalent'     => 'No equivalent available',
		),
		$atts,
		'hydraulic_part_details'
	);

	$post_id = $atts['id'] ? (int) $atts['id'] : get_the_ID();
	if ( ! $post_id || WSU_HP_POST_TYPE !== get_post_type( $post_id ) ) {
		return '';
	}

	$rows = array();
	$add  = function ( $class, $label, $value, $empty = '' ) use ( &$rows ) {
		if ( '' === $value && '' === $empty ) {
			return;
		}
		if ( '' === $value ) {
			$rows[] = '<div class="wsu-hp-row wsu-hp-' . esc_attr( $class ) . ' wsu-hp-empty"><span class="wsu-hp-value">' . esc_html( $empty ) . '</span></div>';
			return;
		}
		$rows[] = '<div class="wsu-hp-row wsu-hp-' . esc_attr( $class ) . '"><span class="wsu-hp-label">' . esc_html( $label ) . ':</span> <span class="wsu-hp-value">' . nl2br( esc_html( $value ) ) . '</span></div>';
	};

	$brand = wsu_hp_get_value( 'merk', $post_id );
	if ( 'yes' === $atts['show_brand'] && '' !== $brand ) {
		$rows[] = '<div class="wsu-hp-row wsu-hp-brand"><span class="wsu-hp-value">' . esc_html( $brand ) . '</span></div>';
	}
	$add( 'part', $atts['label_part'], wsu_hp_get_value( 'artikelnummer_avt', $post_id ) );
	$add( 'description', $atts['label_description'], wsu_hp_get_value( 'description', $post_id ) );
	$add( 'supplier', $atts['label_supplier'], wsu_hp_get_value( 'artikelnummer_leverancier', $post_id ), $atts['empty_supplier'] );
	$add( 'equivalent', $atts['label_equivalent'], wsu_hp_get_value( 'equivalent_nummer', $post_id ), $atts['empty_equivalent'] );
	if ( 'yes' === $atts['show_quantity'] ) {
		$add( 'quantity', $atts['label_quantity'], wsu_hp_get_value( 'aantal', $post_id ) );
	}

	return '<div class="wsu-hp-details">' . implode( '', $rows ) . '</div>';
}
add_shortcode( 'hydraulic_part_details', 'wsu_hp_shortcode_details' );

/**
 * Extra onderdelen: zoeken, offerte vooraf invullen, import, schema, updates.
 */
require_once WSU_HP_DIR . 'includes/search.php';
require_once WSU_HP_DIR . 'includes/table.php';
require_once WSU_HP_DIR . 'includes/prefill.php';
require_once WSU_HP_DIR . 'includes/schema.php';
require_once WSU_HP_DIR . 'includes/import.php';
require_once WSU_HP_DIR . 'includes/updater.php';

/**
 * Melding als ACF ontbreekt.
 */
function wsu_hp_missing_acf_notice() {
	if ( wsu_hp_acf_active() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>WeScaleUp® Hydraulic Parts</strong> heeft Advanced Custom Fields (Pro) nodig. Installeer en activeer ACF Pro, anders zijn de velden van de onderdelen niet beschikbaar.</p></div>';
}
add_action( 'admin_notices', 'wsu_hp_missing_acf_notice' );

/**
 * Rewrite rules verversen bij (de)activatie.
 */
function wsu_hp_activate() {
	wsu_hp_register_post_type();
	wsu_hp_register_taxonomy();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'wsu_hp_activate' );

function wsu_hp_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'wsu_hp_deactivate' );
