<?php
/**
 * Onderdelentabel: [hydraulic_parts_table_with_pdf]
 *
 * Tabel met alle onderdelen, zoeken, merkfilter, paginering en een Download PDF-knop.
 * Dezelfde shortcodenaam als de oude theme-versie, zodat bestaande pagina's blijven werken.
 *
 * Toegang: de AJAX- en PDF-aanroepen horen bij de pagina waarop de shortcode staat. Is die pagina
 * met een wachtwoord beveiligd, dan werken ze alleen met het ingevoerde wachtwoord (cookie).
 *
 * Attributen: per_page (50), placeholder, brand_filter (yes), show_quantity (no), pdf (yes),
 * en teksten: brand_label, pdf_label, none, prev, next, th_part, th_brand, th_description,
 * th_supplier, th_equivalent, th_quantity.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once WSU_HP_DIR . 'includes/pdf.php';

function wsu_hp_register_table_assets() {
	wp_register_style( 'wsu-hp-table', WSU_HP_URL . 'assets/table.css', array(), WSU_HP_VERSION );
	wp_register_script( 'wsu-hp-table', WSU_HP_URL . 'assets/table.js', array(), WSU_HP_VERSION, true );
	wp_localize_script(
		'wsu-hp-table',
		'wsuHpTable',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'loading' => 'Loading…',
			'error'   => 'Something went wrong. Please try again.',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'wsu_hp_register_table_assets' );

/**
 * Mag de bezoeker de gegevens van deze pagina zien (wachtwoord/zichtbaarheid)?
 */
function wsu_hp_table_access_ok( $page_id ) {
	$page_id = absint( $page_id );
	if ( ! $page_id ) {
		return false;
	}
	$page = get_post( $page_id );
	if ( ! $page ) {
		return false;
	}
	if ( 'publish' !== $page->post_status && ! current_user_can( 'read_post', $page_id ) ) {
		return false;
	}
	return ! post_password_required( $page );
}

function wsu_hp_table_columns( $show_qty, $labels = array() ) {
	$labels = wp_parse_args(
		$labels,
		array(
			'part'        => 'Part number',
			'brand'       => 'Brand',
			'description' => 'Description',
			'supplier'    => 'Supplier part number',
			'equivalent'  => 'Equivalent',
			'quantity'    => 'Quantity',
		)
	);
	$cols = array(
		array( 'key' => 'part', 'label' => $labels['part'], 'width' => 115 ),
		array( 'key' => 'brand', 'label' => $labels['brand'], 'width' => 85 ),
		array( 'key' => 'description', 'label' => $labels['description'], 'width' => $show_qty ? 270 : 322 ),
		array( 'key' => 'supplier', 'label' => $labels['supplier'], 'width' => 130 ),
		array( 'key' => 'equivalent', 'label' => $labels['equivalent'], 'width' => 130 ),
	);
	if ( $show_qty ) {
		$cols[] = array( 'key' => 'quantity', 'label' => $labels['quantity'], 'width' => 52 );
	}
	return $cols;
}

function wsu_hp_brand_map() {
	$map   = array();
	$terms = get_terms( array( 'taxonomy' => WSU_HP_TAXONOMY, 'hide_empty' => false ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$map[ $t->term_id ] = $t->name;
		}
	}
	return $map;
}

/**
 * Waarden van één onderdeel in vaste sleutels.
 */
function wsu_hp_row_values( $post, $brands ) {
	$brand_id = (int) get_post_meta( $post->ID, 'merk', true );
	$brand    = isset( $brands[ $brand_id ] ) ? $brands[ $brand_id ] : '';
	if ( '' === $brand ) {
		$brand = wsu_hp_get_value( 'merk', $post->ID );
	}
	$qty = get_post_meta( $post->ID, 'aantal', true );

	return array(
		'part'        => get_the_title( $post ),
		'brand'       => $brand,
		'description' => (string) get_post_meta( $post->ID, 'description', true ),
		'supplier'    => (string) get_post_meta( $post->ID, 'artikelnummer_leverancier', true ),
		'equivalent'  => (string) get_post_meta( $post->ID, 'equivalent_nummer', true ),
		'quantity'    => '<5' === $qty ? 'Less than 5' : ( '>5' === $qty ? 'More than 5' : '' ),
	);
}

function wsu_hp_table_query( $term, $brand, $page, $per_page ) {
	$args = array(
		'post_type'      => WSU_HP_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => max( 1, $page ),
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	if ( -1 === $per_page ) {
		$args['posts_per_page'] = 5000;
		$args['paged']          = 1;
		$args['no_found_rows']  = true;
	}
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
	return new WP_Query( $args );
}

function wsu_hp_table_rows_html( $query, $columns, $none ) {
	if ( ! $query->have_posts() ) {
		return '<tr class="wsu-hp-table-none"><td colspan="' . count( $columns ) . '">' . esc_html( $none ) . '</td></tr>';
	}
	$brands = wsu_hp_brand_map();
	$html   = '';
	foreach ( $query->posts as $post ) {
		$v     = wsu_hp_row_values( $post, $brands );
		$html .= '<tr>';
		foreach ( $columns as $col ) {
			$val = $v[ $col['key'] ];
			if ( 'part' === $col['key'] ) {
				$cell = '<a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( $val ) . '</a>';
			} else {
				$cell = esc_html( $val );
			}
			$html .= '<td data-label="' . esc_attr( $col['label'] ) . '">' . $cell . '</td>';
		}
		$html .= '</tr>';
	}
	return $html;
}

function wsu_hp_table_pager_html( $page, $pages, $found, $base, $term, $brand ) {
	if ( $found < 1 ) {
		return '';
	}
	$link = function ( $p, $label, $class ) use ( $base, $term, $brand ) {
		$args = array( 'hp_page' => $p );
		if ( '' !== $term ) {
			$args['hp_s'] = $term;
		}
		if ( $brand ) {
			$args['hp_merk'] = $brand;
		}
		return '<a class="wsu-hp-pager-' . $class . '" href="' . esc_url( add_query_arg( $args, $base ) ) . '" data-page="' . (int) $p . '">' . esc_html( $label ) . '</a>';
	};

	$html  = '<span class="wsu-hp-pager-info">' . esc_html( sprintf( 'Page %d of %d · %d parts', $page, max( 1, $pages ), $found ) ) . '</span>';
	$html .= $page > 1 ? $link( $page - 1, '‹ Previous', 'prev' ) : '';
	$html .= $page < $pages ? $link( $page + 1, 'Next ›', 'next' ) : '';
	return $html;
}

function wsu_hp_pdf_url( $page_id, $term, $brand, $show_qty ) {
	return add_query_arg(
		array(
			'action'  => 'wsu_hp_pdf',
			'page_id' => (int) $page_id,
			's'       => $term,
			'merk'    => (int) $brand,
			'qty'     => $show_qty ? 1 : 0,
		),
		admin_url( 'admin-ajax.php' )
	);
}

/**
 * Shortcode.
 */
function wsu_hp_shortcode_table( $atts ) {
	$atts = shortcode_atts(
		array(
			'per_page'       => 50,
			'placeholder'    => 'Search part number, description or equivalent…',
			'brand_filter'   => 'yes',
			'brand_label'    => 'All brands',
			'show_quantity'  => 'no',
			'pdf'            => 'yes',
			'pdf_label'      => 'Download PDF',
			'none'           => 'No parts found.',
			'th_part'        => 'Part number',
			'th_brand'       => 'Brand',
			'th_description' => 'Description',
			'th_supplier'    => 'Supplier part number',
			'th_equivalent'  => 'Equivalent',
			'th_quantity'    => 'Quantity',
		),
		$atts,
		'hydraulic_parts_table_with_pdf'
	);

	wp_enqueue_style( 'wsu-hp-table' );
	wp_enqueue_script( 'wsu-hp-table' );

	$page_id  = get_queried_object_id() ? get_queried_object_id() : get_the_ID();
	$per_page = max( 5, min( 200, (int) $atts['per_page'] ) );
	$qty      = 'yes' === $atts['show_quantity'];
	$columns  = wsu_hp_table_columns(
		$qty,
		array(
			'part'        => $atts['th_part'],
			'brand'       => $atts['th_brand'],
			'description' => $atts['th_description'],
			'supplier'    => $atts['th_supplier'],
			'equivalent'  => $atts['th_equivalent'],
			'quantity'    => $atts['th_quantity'],
		)
	);

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$term  = isset( $_GET['hp_s'] ) ? sanitize_text_field( wp_unslash( $_GET['hp_s'] ) ) : '';
	$brand = isset( $_GET['hp_merk'] ) ? absint( $_GET['hp_merk'] ) : 0;
	$page  = isset( $_GET['hp_page'] ) ? max( 1, absint( $_GET['hp_page'] ) ) : 1;
	// phpcs:enable

	$query = wsu_hp_table_query( $term, $brand, $page, $per_page );
	$base  = get_permalink( $page_id );

	$brand_select = '';
	if ( 'yes' === $atts['brand_filter'] ) {
		$terms = get_terms( array( 'taxonomy' => WSU_HP_TAXONOMY, 'hide_empty' => true ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			$brand_select = '<select class="wsu-hp-table-brand" aria-label="' . esc_attr( $atts['brand_label'] ) . '"><option value="">' . esc_html( $atts['brand_label'] ) . '</option>';
			foreach ( $terms as $t ) {
				$brand_select .= '<option value="' . esc_attr( $t->term_id ) . '"' . selected( $brand, $t->term_id, false ) . '>' . esc_html( $t->name ) . '</option>';
			}
			$brand_select .= '</select>';
		}
	}

	ob_start();
	?>
	<div class="wsu-hp-table-wrap"
		data-page-id="<?php echo esc_attr( $page_id ); ?>"
		data-per-page="<?php echo esc_attr( $per_page ); ?>"
		data-quantity="<?php echo $qty ? '1' : '0'; ?>"
		data-none="<?php echo esc_attr( $atts['none'] ); ?>"
		data-page="<?php echo esc_attr( $page ); ?>">
		<form class="wsu-hp-table-form" method="get" action="<?php echo esc_url( $base ); ?>">
			<input type="search" name="hp_s" class="wsu-hp-table-search" value="<?php echo esc_attr( $term ); ?>" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" autocomplete="off" aria-label="<?php echo esc_attr( $atts['placeholder'] ); ?>">
			<?php echo $brand_select; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zelf opgebouwd en geëscaped ?>
			<?php if ( $brand_select ) : ?>
				<noscript><input type="hidden" name="hp_merk" value="<?php echo esc_attr( $brand ); ?>"></noscript>
			<?php endif; ?>
			<button type="submit" class="wsu-hp-table-button">Search</button>
			<?php if ( 'yes' === $atts['pdf'] ) : ?>
				<a class="wsu-hp-pdf" href="<?php echo esc_url( wsu_hp_pdf_url( $page_id, $term, $brand, $qty ) ); ?>"><?php echo esc_html( $atts['pdf_label'] ); ?></a>
			<?php endif; ?>
		</form>
		<div class="wsu-hp-table-scroll">
			<table class="wsu-hp-table">
				<thead>
					<tr>
						<?php foreach ( $columns as $col ) : ?>
							<th scope="col"><?php echo esc_html( $col['label'] ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody><?php echo wsu_hp_table_rows_html( $query, $columns, $atts['none'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zelf opgebouwd en geëscaped ?></tbody>
			</table>
		</div>
		<div class="wsu-hp-pager"><?php echo wsu_hp_table_pager_html( $page, (int) $query->max_num_pages, (int) $query->found_posts, $base, $term, $brand ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zelf opgebouwd en geëscaped ?></div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'hydraulic_parts_table_with_pdf', 'wsu_hp_shortcode_table' );

/**
 * AJAX: rijen + paginering.
 */
function wsu_hp_ajax_table() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$page_id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
	if ( ! wsu_hp_table_access_ok( $page_id ) ) {
		wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
	}

	$term     = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
	$brand    = isset( $_POST['merk'] ) ? absint( $_POST['merk'] ) : 0;
	$page     = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
	$per_page = isset( $_POST['per_page'] ) ? max( 5, min( 200, absint( $_POST['per_page'] ) ) ) : 50;
	$qty      = ! empty( $_POST['qty'] );
	$none     = isset( $_POST['none'] ) ? sanitize_text_field( wp_unslash( $_POST['none'] ) ) : 'No parts found.';
	// phpcs:enable

	$columns = wsu_hp_table_columns( $qty );
	$query   = wsu_hp_table_query( $term, $brand, $page, $per_page );

	wp_send_json_success(
		array(
			'rows'  => wsu_hp_table_rows_html( $query, $columns, $none ),
			'pager' => wsu_hp_table_pager_html( $page, (int) $query->max_num_pages, (int) $query->found_posts, get_permalink( $page_id ), $term, $brand ),
			'found' => (int) $query->found_posts,
			'pdf'   => wsu_hp_pdf_url( $page_id, $term, $brand, $qty ),
		)
	);
}
add_action( 'wp_ajax_wsu_hp_table', 'wsu_hp_ajax_table' );
add_action( 'wp_ajax_nopriv_wsu_hp_table', 'wsu_hp_ajax_table' );

/**
 * PDF-download van de huidige selectie.
 */
function wsu_hp_ajax_pdf() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$page_id = isset( $_GET['page_id'] ) ? absint( $_GET['page_id'] ) : 0;
	if ( ! wsu_hp_table_access_ok( $page_id ) ) {
		wp_die( 'Forbidden', 'Forbidden', array( 'response' => 403 ) );
	}

	$term  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$brand = isset( $_GET['merk'] ) ? absint( $_GET['merk'] ) : 0;
	$qty   = ! empty( $_GET['qty'] );
	// phpcs:enable

	@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions
	$columns = wsu_hp_table_columns( $qty );
	$query   = wsu_hp_table_query( $term, $brand, 1, -1 );
	$brands  = wsu_hp_brand_map();

	$filters = array();
	if ( '' !== $term ) {
		$filters[] = 'search: "' . $term . '"';
	}
	if ( $brand && isset( $brands[ $brand ] ) ) {
		$filters[] = 'brand: ' . $brands[ $brand ];
	}
	$subtitle = implode( ' · ', array_filter( array( $filters ? implode( ', ', $filters ) : 'all parts', date_i18n( 'd-m-Y' ), count( $query->posts ) . ' parts' ) ) );

	$pdf_cols = array();
	foreach ( $columns as $col ) {
		$pdf_cols[] = array( 'label' => $col['label'], 'width' => $col['width'] );
	}
	$pdf = new WSU_HP_PDF( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . ' – Hydraulic Parts', $subtitle, $pdf_cols );
	foreach ( $query->posts as $post ) {
		$v     = wsu_hp_row_values( $post, $brands );
		$cells = array();
		foreach ( $columns as $col ) {
			$cells[] = $v[ $col['key'] ];
		}
		$pdf->row( $cells );
	}
	$out = $pdf->output();

	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: attachment; filename="hydraulic-parts-' . gmdate( 'Ymd' ) . '.pdf"' );
	header( 'Content-Length: ' . strlen( $out ) );
	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binaire PDF
	exit;
}
add_action( 'wp_ajax_wsu_hp_pdf', 'wsu_hp_ajax_pdf' );
add_action( 'wp_ajax_nopriv_wsu_hp_pdf', 'wsu_hp_ajax_pdf' );
