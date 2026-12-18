<?php
/**
 * CSV-import: Hydraulic Parts > Import
 *
 * Kolommen (kopregel verplicht, volgorde vrij, ; , of tab als scheidingsteken):
 *   artikelnummer_avt (verplicht), merk, artikelnummer_leverancier, equivalent_nummer, description, aantal
 * Ook herkend: artikelnummer, omschrijving, brand, equivalent, leverancier, quantity.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wsu_hp_import_menu() {
	add_submenu_page(
		'edit.php?post_type=' . WSU_HP_POST_TYPE,
		'Import onderdelen',
		'Import',
		'edit_others_posts',
		'wsu-hp-import',
		'wsu_hp_import_page'
	);
}
add_action( 'admin_menu', 'wsu_hp_import_menu' );

/**
 * Voorbeeldbestand downloaden.
 */
function wsu_hp_sample_csv() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Geen toegang.' );
	}
	check_admin_referer( 'wsu_hp_sample' );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="hydraulic-parts-voorbeeld.csv"' );
	echo "\xEF\xBB\xBF";
	echo "artikelnummer_avt;merk;artikelnummer_leverancier;equivalent_nummer;description;aantal\n";
	echo "DPH*1713DSPIL;ATOS;;;Voorgestuurd Cetop05 stuurventiel;<5\n";
	exit;
}
add_action( 'admin_post_wsu_hp_sample', 'wsu_hp_sample_csv' );

function wsu_hp_import_columns() {
	return array(
		'artikelnummer_avt'         => array( 'artikelnummer_avt', 'artikelnummer avt', 'artikelnummer', 'avt', 'titel', 'title', 'part number', 'partnumber' ),
		'merk'                      => array( 'merk', 'brand' ),
		'artikelnummer_leverancier' => array( 'artikelnummer_leverancier', 'artikelnummer leverancier', 'leverancier', 'supplier part number', 'mpn' ),
		'equivalent_nummer'         => array( 'equivalent_nummer', 'equivalent' ),
		'description'               => array( 'description', 'omschrijving', 'beschrijving' ),
		'aantal'                    => array( 'aantal', 'quantity', 'voorraad' ),
	);
}

function wsu_hp_field_keys() {
	return array(
		'merk'                      => 'field_wsu_hp_merk',
		'artikelnummer_avt'         => 'field_wsu_hp_artikelnummer_avt',
		'artikelnummer_leverancier' => 'field_wsu_hp_artikelnummer_leverancier',
		'equivalent_nummer'         => 'field_wsu_hp_equivalent_nummer',
		'description'               => 'field_wsu_hp_description',
		'aantal'                    => 'field_wsu_hp_aantal',
	);
}

function wsu_hp_normalize_aantal( $value ) {
	$v = strtolower( trim( $value ) );
	if ( '' === $v ) {
		return '';
	}
	if ( false !== strpos( $v, '<' ) || false !== strpos( $v, 'minder' ) || false !== strpos( $v, 'less' ) ) {
		return '<5';
	}
	if ( false !== strpos( $v, '>' ) || false !== strpos( $v, 'meer' ) || false !== strpos( $v, 'more' ) ) {
		return '>5';
	}
	return '';
}

/**
 * Leest het CSV-bestand in als array van rijen.
 */
function wsu_hp_read_csv( $path ) {
	$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $content ) {
		return array();
	}
	if ( 0 === strpos( $content, "\xEF\xBB\xBF" ) ) {
		$content = substr( $content, 3 );
	}
	if ( function_exists( 'mb_check_encoding' ) && ! mb_check_encoding( $content, 'UTF-8' ) ) {
		$content = mb_convert_encoding( $content, 'UTF-8', 'Windows-1252' );
	}

	$first = strtok( $content, "\n" );
	$delim = ',';
	$best  = substr_count( $first, ',' );
	foreach ( array( ';', "\t" ) as $d ) {
		if ( substr_count( $first, $d ) > $best ) {
			$best  = substr_count( $first, $d );
			$delim = $d;
		}
	}

	$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fwrite( $handle, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	rewind( $handle );

	$rows = array();
	while ( false !== ( $row = fgetcsv( $handle, 0, $delim ) ) ) {
		if ( 1 === count( $row ) && ( null === $row[0] || '' === trim( $row[0] ) ) ) {
			continue;
		}
		$rows[] = $row;
	}
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	return $rows;
}

/**
 * Verwerkt de import. Geeft een resultaat-array terug.
 */
function wsu_hp_process_import( $rows, $opts ) {
	global $wpdb;

	$result = array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'brands' => 0, 'errors' => array() );

	// Kopregel koppelen aan velden.
	$header = array_map(
		function ( $h ) {
			return strtolower( trim( (string) $h ) );
		},
		array_shift( $rows )
	);
	$map = array();
	foreach ( wsu_hp_import_columns() as $field => $aliases ) {
		foreach ( $header as $i => $h ) {
			if ( in_array( $h, $aliases, true ) ) {
				$map[ $field ] = $i;
				break;
			}
		}
	}
	if ( ! isset( $map['artikelnummer_avt'] ) ) {
		$result['errors'][] = 'Kolom "artikelnummer_avt" niet gevonden in de kopregel.';
		return $result;
	}

	// Bestaande onderdelen: op titel en op meta artikelnummer_avt.
	$existing = array();
	$posts    = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft')", WSU_HP_POST_TYPE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $posts as $p ) {
		$existing[ strtolower( $p->post_title ) ] = (int) $p->ID;
	}
	$metas = $wpdb->get_results( $wpdb->prepare( "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'artikelnummer_avt' AND p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft')", WSU_HP_POST_TYPE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $metas as $m ) {
		if ( '' !== $m->meta_value ) {
			$existing[ strtolower( $m->meta_value ) ] = (int) $m->post_id;
		}
	}

	$refs        = wsu_hp_field_keys();
	$brand_cache = array();
	@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions
	wp_defer_term_counting( true );

	foreach ( $rows as $n => $row ) {
		$line = $n + 2;
		$get  = function ( $field ) use ( $map, $row ) {
			return isset( $map[ $field ], $row[ $map[ $field ] ] ) ? trim( (string) $row[ $map[ $field ] ] ) : '';
		};

		$sku = $get( 'artikelnummer_avt' );
		if ( '' === $sku ) {
			$result['skipped']++;
			continue;
		}

		$values = array(
			'artikelnummer_leverancier' => $get( 'artikelnummer_leverancier' ),
			'equivalent_nummer'         => $get( 'equivalent_nummer' ),
			'description'               => sanitize_textarea_field( $get( 'description' ) ),
			'aantal'                    => wsu_hp_normalize_aantal( $get( 'aantal' ) ),
		);
		$values['artikelnummer_leverancier'] = sanitize_text_field( $values['artikelnummer_leverancier'] );
		$values['equivalent_nummer']         = sanitize_text_field( $values['equivalent_nummer'] );

		// Merk -> term.
		$term_id    = 0;
		$brand_name = sanitize_text_field( $get( 'merk' ) );
		if ( '' !== $brand_name ) {
			$key = strtolower( $brand_name );
			if ( ! isset( $brand_cache[ $key ] ) ) {
				$found = term_exists( $brand_name, WSU_HP_TAXONOMY );
				if ( ! $found && $opts['create_brands'] ) {
					if ( ! $opts['dry'] ) {
						$found = wp_insert_term( $brand_name, WSU_HP_TAXONOMY );
					}
					$result['brands']++;
				}
				$brand_cache[ $key ] = ( is_array( $found ) && isset( $found['term_id'] ) ) ? (int) $found['term_id'] : 0;
			}
			$term_id = $brand_cache[ $key ];
			if ( ! $term_id && ! $opts['dry'] ) {
				$result['errors'][] = "Regel $line: merk \"$brand_name\" bestaat niet (en wordt niet aangemaakt).";
			}
		}

		$post_id = isset( $existing[ strtolower( $sku ) ] ) ? $existing[ strtolower( $sku ) ] : 0;

		if ( $post_id && ! $opts['update'] ) {
			$result['skipped']++;
			continue;
		}

		if ( $opts['dry'] ) {
			$post_id ? $result['updated']++ : $result['created']++;
			if ( ! $post_id ) {
				$existing[ strtolower( $sku ) ] = -1; // dubbele regels in het bestand niet dubbel tellen
			}
			continue;
		}

		if ( ! $post_id ) {
			$post_id = wp_insert_post(
				array(
					'post_type'   => WSU_HP_POST_TYPE,
					'post_title'  => $sku,
					'post_status' => 'publish',
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				$result['errors'][] = "Regel $line: " . $post_id->get_error_message();
				continue;
			}
			$existing[ strtolower( $sku ) ] = $post_id;
			$result['created']++;
		} else {
			$result['updated']++;
		}

		update_post_meta( $post_id, 'artikelnummer_avt', $sku );
		update_post_meta( $post_id, '_artikelnummer_avt', $refs['artikelnummer_avt'] );

		foreach ( $values as $field => $value ) {
			if ( '' === $value && ! $opts['overwrite_empty'] ) {
				continue;
			}
			update_post_meta( $post_id, $field, $value );
			update_post_meta( $post_id, '_' . $field, $refs[ $field ] );
		}

		if ( $term_id ) {
			update_post_meta( $post_id, 'merk', $term_id );
			update_post_meta( $post_id, '_merk', $refs['merk'] );
			wp_set_object_terms( $post_id, array( $term_id ), WSU_HP_TAXONOMY );
		}
	}

	wp_defer_term_counting( false );
	return $result;
}

/**
 * Adminpagina.
 */
function wsu_hp_import_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Geen toegang.' );
	}

	$result = null;
	$notice = '';

	if ( isset( $_POST['wsu_hp_import_submit'] ) ) {
		check_admin_referer( 'wsu_hp_import' );

		$file = isset( $_FILES['wsu_hp_csv'] ) ? $_FILES['wsu_hp_csv'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $file || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			$notice = 'Upload mislukt. Kies een CSV-bestand.';
		} elseif ( ! in_array( strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ), array( 'csv', 'txt' ), true ) ) {
			$notice = 'Alleen .csv-bestanden zijn toegestaan.';
		} else {
			$rows = wsu_hp_read_csv( $file['tmp_name'] );
			if ( count( $rows ) < 2 ) {
				$notice = 'Het bestand bevat geen gegevens.';
			} else {
				$result = wsu_hp_process_import(
					$rows,
					array(
						'update'          => ! empty( $_POST['update'] ),
						'create_brands'   => ! empty( $_POST['create_brands'] ),
						'overwrite_empty' => ! empty( $_POST['overwrite_empty'] ),
						'dry'             => ! empty( $_POST['dry'] ),
					)
				);
				$result['dry'] = ! empty( $_POST['dry'] );
			}
		}
	}

	$sample = wp_nonce_url( admin_url( 'admin-post.php?action=wsu_hp_sample' ), 'wsu_hp_sample' );
	?>
	<div class="wrap">
		<h1>Import Hydraulic Parts</h1>

		<?php if ( $notice ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>

		<?php if ( $result ) : ?>
			<div class="notice notice-<?php echo $result['errors'] ? 'warning' : 'success'; ?>">
				<p>
					<strong><?php echo ! empty( $result['dry'] ) ? 'Testrun (er is niets opgeslagen):' : 'Import klaar:'; ?></strong>
					<?php echo (int) $result['created']; ?> nieuw,
					<?php echo (int) $result['updated']; ?> bijgewerkt,
					<?php echo (int) $result['skipped']; ?> overgeslagen,
					<?php echo (int) $result['brands']; ?> nieuwe merken.
				</p>
				<?php if ( $result['errors'] ) : ?>
					<ul style="list-style:disc;margin-left:20px">
						<?php foreach ( array_slice( $result['errors'], 0, 25 ) as $err ) : ?>
							<li><?php echo esc_html( $err ); ?></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( count( $result['errors'] ) > 25 ) : ?>
						<p>… en <?php echo (int) ( count( $result['errors'] ) - 25 ); ?> meldingen meer.</p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<p>Upload een CSV met een kopregel. Kolommen: <code>artikelnummer_avt</code> (verplicht), <code>merk</code>, <code>artikelnummer_leverancier</code>, <code>equivalent_nummer</code>, <code>description</code>, <code>aantal</code>. Het scheidingsteken (; , of tab) wordt automatisch herkend. <a href="<?php echo esc_url( $sample ); ?>">Voorbeeldbestand downloaden</a></p>

		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'wsu_hp_import' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wsu_hp_csv">CSV-bestand</label></th>
					<td><input type="file" id="wsu_hp_csv" name="wsu_hp_csv" accept=".csv,.txt" required></td>
				</tr>
				<tr>
					<th scope="row">Opties</th>
					<td>
						<label><input type="checkbox" name="update" value="1" checked> Bestaande onderdelen bijwerken (herkend op artikelnummer)</label><br>
						<label><input type="checkbox" name="create_brands" value="1" checked> Nieuwe merken automatisch aanmaken</label><br>
						<label><input type="checkbox" name="overwrite_empty" value="1"> Lege cellen laten bestaande waarden wissen</label><br>
						<label><input type="checkbox" name="dry" value="1" checked> Eerst een testrun (niets opslaan)</label>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Importeren', 'primary', 'wsu_hp_import_submit' ); ?>
		</form>
	</div>
	<?php
}
