<?php
/**
 * Zoekshortcode: [hydraulic_parts_search]
 * Zoekt op titel, artikelnummer AVT/leverancier en equivalent, met merkfilter.
 * Werkt met AJAX (live) en valt terug op een gewoon GET-formulier zonder JavaScript.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wsu_hp_register_search_assets() {
	wp_register_style( 'wsu-hp-search', WSU_HP_URL . 'assets/search.css', array(), WSU_HP_VERSION );
	wp_register_script( 'wsu-hp-search', WSU_HP_URL . 'assets/search.js', array(), WSU_HP_VERSION, true );
	wp_localize_script(
		'wsu-hp-search',
		'wsuHpSearch',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'loading' => 'Zoeken…',
			'error'   => 'Er ging iets mis. Probeer het opnieuw.',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'wsu_hp_register_search_assets' );

/**
 * Voert de zoekopdracht uit en geeft HTML-items terug.
 */
function wsu_hp_search_results( $term, $brand, $page, $per_page, $quote_url, $texts = array() ) {
	$texts = wp_parse_args(
		$texts,
		array(
			'request' => 'Request quote',
			'none'    => 'Geen onderdelen gevonden.',
			'hint'    => 'Typ een artikelnummer of kies een merk.',
		)
	);

	$term = trim( $term );
	if ( '' === $term && ! $brand ) {
		return array( 'html' => '<p class="wsu-hp-hint">' . esc_html( $texts['hint'] ) . '</p>', 'found' => 0, 'pages' => 0 );
	}

	$args = array(
		'post_type'      => WSU_HP_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => max( 1, $page ),
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => false,
	);
	if ( '' !== $term ) {
		$args['wsu_hp_search'] = $term;
	}
	if ( $brand ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => WSU_HP_TAXONOMY,
				'field'    => 'term_id',
				'terms'    => (int) $brand,
			),
		);
	}

	$query = new WP_Query( $args );
	if ( ! $query->have_posts() ) {
		return array( 'html' => '<p class="wsu-hp-none">' . esc_html( $texts['none'] ) . '</p>', 'found' => 0, 'pages' => 0 );
	}

	$html = '';
	foreach ( $query->posts as $post ) {
		$brand_name  = wsu_hp_get_value( 'merk', $post->ID );
		$description = wsu_hp_get_value( 'description', $post->ID );
		$equivalent  = wsu_hp_get_value( 'equivalent_nummer', $post->ID );

		$html .= '<li class="wsu-hp-item">';
		$html .= '<div class="wsu-hp-item-main">';
		$html .= '<a class="wsu-hp-item-title" href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>';
		if ( $brand_name ) {
			$html .= ' <span class="wsu-hp-item-brand">' . esc_html( $brand_name ) . '</span>';
		}
		if ( $description ) {
			$html .= '<span class="wsu-hp-item-desc">' . esc_html( $description ) . '</span>';
		}
		if ( $equivalent ) {
			$html .= '<span class="wsu-hp-item-equivalent">Equivalent: ' . esc_html( $equivalent ) . '</span>';
		}
		$html .= '</div>';
		$html .= '<a class="wsu-hp-item-request" href="' . esc_url( wsu_hp_request_url( $post->ID, $quote_url ) ) . '">' . esc_html( $texts['request'] ) . '</a>';
		$html .= '</li>';
	}

	return array(
		'html'  => $html,
		'found' => (int) $query->found_posts,
		'pages' => (int) $query->max_num_pages,
	);
}

/**
 * Shortcode.
 */
function wsu_hp_shortcode_search( $atts ) {
	$atts = shortcode_atts(
		array(
			'per_page'     => 20,
			'placeholder'  => 'Zoek op artikelnummer of equivalent…',
			'brand_filter' => 'yes',
			'brand_label'  => 'Alle merken',
			'button'       => 'Zoeken',
			'more'         => 'Toon meer',
			'request'      => 'Request quote',
			'none'         => 'Geen onderdelen gevonden.',
			'hint'         => 'Typ een artikelnummer of kies een merk.',
			'quote_url'    => '',
		),
		$atts,
		'hydraulic_parts_search'
	);

	wp_enqueue_style( 'wsu-hp-search' );
	wp_enqueue_script( 'wsu-hp-search' );

	$per_page = max( 1, min( 100, (int) $atts['per_page'] ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$term  = isset( $_GET['hp_s'] ) ? sanitize_text_field( wp_unslash( $_GET['hp_s'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$brand = isset( $_GET['hp_merk'] ) ? absint( $_GET['hp_merk'] ) : 0;

	$texts   = array( 'request' => $atts['request'], 'none' => $atts['none'], 'hint' => $atts['hint'] );
	$results = wsu_hp_search_results( $term, $brand, 1, $per_page, $atts['quote_url'], $texts );

	$brand_select = '';
	if ( 'yes' === $atts['brand_filter'] ) {
		$terms = get_terms( array( 'taxonomy' => WSU_HP_TAXONOMY, 'hide_empty' => true ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			$brand_select  = '<select name="hp_merk" class="wsu-hp-brand-select" aria-label="Merk"><option value="">' . esc_html( $atts['brand_label'] ) . '</option>';
			foreach ( $terms as $t ) {
				$brand_select .= '<option value="' . esc_attr( $t->term_id ) . '"' . selected( $brand, $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
			}
			$brand_select .= '</select>';
		}
	}

	ob_start();
	?>
	<div class="wsu-hp-search"
		data-per-page="<?php echo esc_attr( $per_page ); ?>"
		data-quote-url="<?php echo esc_attr( $atts['quote_url'] ); ?>"
		data-request="<?php echo esc_attr( $atts['request'] ); ?>"
		data-none="<?php echo esc_attr( $atts['none'] ); ?>"
		data-hint="<?php echo esc_attr( $atts['hint'] ); ?>">
		<form class="wsu-hp-search-form" method="get" action="">
			<input type="search" name="hp_s" class="wsu-hp-search-input" value="<?php echo esc_attr( $term ); ?>" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" autocomplete="off" aria-label="<?php echo esc_attr( $atts['placeholder'] ); ?>">
			<?php echo $brand_select; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zelf opgebouwd en geëscaped ?>
			<button type="submit" class="wsu-hp-search-button"><?php echo esc_html( $atts['button'] ); ?></button>
		</form>
		<div class="wsu-hp-search-status" aria-live="polite"></div>
		<ul class="wsu-hp-list"><?php echo $results['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zelf opgebouwd en geëscaped ?></ul>
		<?php if ( $results['pages'] > 1 ) : ?>
			<button type="button" class="wsu-hp-more" data-page="1" data-pages="<?php echo esc_attr( $results['pages'] ); ?>"><?php echo esc_html( $atts['more'] ); ?></button>
		<?php else : ?>
			<button type="button" class="wsu-hp-more" data-page="1" data-pages="1" hidden><?php echo esc_html( $atts['more'] ); ?></button>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'hydraulic_parts_search', 'wsu_hp_shortcode_search' );

/**
 * AJAX-endpoint (publiek, alleen-lezen gegevens van gepubliceerde onderdelen).
 */
function wsu_hp_ajax_search() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$term      = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
	$brand     = isset( $_POST['merk'] ) ? absint( $_POST['merk'] ) : 0;
	$page      = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
	$per_page  = isset( $_POST['per_page'] ) ? max( 1, min( 100, absint( $_POST['per_page'] ) ) ) : 20;
	$quote_url = isset( $_POST['quote_url'] ) ? esc_url_raw( wp_unslash( $_POST['quote_url'] ) ) : '';
	$texts     = array(
		'request' => isset( $_POST['request'] ) ? sanitize_text_field( wp_unslash( $_POST['request'] ) ) : 'Request quote',
		'none'    => isset( $_POST['none'] ) ? sanitize_text_field( wp_unslash( $_POST['none'] ) ) : 'Geen onderdelen gevonden.',
		'hint'    => isset( $_POST['hint'] ) ? sanitize_text_field( wp_unslash( $_POST['hint'] ) ) : 'Typ een artikelnummer of kies een merk.',
	);
	// phpcs:enable

	wp_send_json_success( wsu_hp_search_results( $term, $brand, $page, $per_page, $quote_url, $texts ) );
}
add_action( 'wp_ajax_wsu_hp_search', 'wsu_hp_ajax_search' );
add_action( 'wp_ajax_nopriv_wsu_hp_search', 'wsu_hp_ajax_search' );
