<?php
/**
 * Kleine PDF-schrijver (zonder externe bibliotheek) voor de onderdelentabel.
 * A4 liggend, Helvetica, tabel met herhaalde kopregel en paginanummers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSU_HP_PDF {

	const W = 842;
	const H = 595;

	private $margin = 30;
	private $title;
	private $subtitle;
	private $columns;
	private $pages = array();
	private $cur   = '';
	private $y     = 0;

	/** Helvetica-breedtes (per 1000 em) voor ASCII 32..126. */
	private static $widths = array(
		278, 278, 355, 556, 556, 889, 667, 222, 333, 333, 389, 584, 278, 333, 278, 278,
		556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
		1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
		667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
		333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
		556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
	);

	/**
	 * @param string $title    Koptekst.
	 * @param string $subtitle Regel onder de kop (filter, datum).
	 * @param array  $columns  Lijst van array( 'label' => ..., 'width' => ... ); som = 782.
	 */
	public function __construct( $title, $subtitle, $columns ) {
		$this->title    = $this->enc( $title );
		$this->subtitle = $this->enc( $subtitle );
		$this->columns  = $columns;
		$this->new_page();
	}

	private function enc( $s ) {
		$s = (string) $s;
		if ( function_exists( 'iconv' ) ) {
			$out = @iconv( 'UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( false !== $out ) {
				return $out;
			}
		}
		return preg_replace( '/[^\x20-\x7E]/', '?', $s );
	}

	private function esc( $s ) {
		return str_replace( array( '\\', '(', ')', "\r", "\n" ), array( '\\\\', '\\(', '\\)', ' ', ' ' ), $s );
	}

	private function width( $s, $size, $bold = false ) {
		$w = 0;
		$n = strlen( $s );
		for ( $i = 0; $i < $n; $i++ ) {
			$c  = ord( $s[ $i ] );
			$w += ( $c >= 32 && $c <= 126 ) ? self::$widths[ $c - 32 ] : 556;
		}
		return $w * $size / 1000 * ( $bold ? 1.06 : 1 );
	}

	/** Breekt tekst af op celbreedte (ook lange woorden zonder spaties). */
	private function wrap( $s, $max, $size ) {
		$lines = array();
		$line  = '';
		foreach ( preg_split( '/\s+/', trim( $s ) ) as $word ) {
			if ( '' === $word ) {
				continue;
			}
			while ( $this->width( $word, $size ) > $max ) {
				$cut = strlen( $word );
				while ( $cut > 1 && $this->width( substr( $word, 0, $cut ), $size ) > $max ) {
					$cut--;
				}
				if ( '' !== $line ) {
					$lines[] = $line;
					$line    = '';
				}
				$lines[] = substr( $word, 0, $cut );
				$word    = substr( $word, $cut );
			}
			$try = '' === $line ? $word : $line . ' ' . $word;
			if ( $this->width( $try, $size ) <= $max ) {
				$line = $try;
			} else {
				$lines[] = $line;
				$line    = $word;
			}
		}
		if ( '' !== $line ) {
			$lines[] = $line;
		}
		return $lines ? $lines : array( '' );
	}

	private function text( $x, $y, $str, $size, $bold = false ) {
		$this->cur .= sprintf( "BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, $this->esc( $str ) );
	}

	private function new_page() {
		if ( '' !== $this->cur ) {
			$this->pages[] = $this->cur;
		}
		$this->cur = '';
		$m         = $this->margin;

		$this->text( $m, self::H - $m - 12, $this->title, 14, true );
		$this->text( $m, self::H - $m - 26, $this->subtitle, 8.5 );
		$this->y = self::H - $m - 40;
		$this->header_row();
	}

	private function header_row() {
		$m = $this->margin;
		$h = 18;
		$this->cur .= sprintf( "0.90 g %.2F %.2F %.2F %.2F re f 0 g\n", $m, $this->y - $h, self::W - 2 * $m, $h );
		$x = $m;
		foreach ( $this->columns as $col ) {
			$this->text( $x + 4, $this->y - 12.5, $this->enc( $col['label'] ), 8.5, true );
			$x += $col['width'];
		}
		$this->y -= $h;
	}

	/**
	 * @param array $cells Waarden in kolomvolgorde (UTF-8).
	 */
	public function row( $cells ) {
		$size    = 8;
		$leading = 10;
		$cols    = array();
		$maxl    = 1;
		foreach ( $this->columns as $i => $col ) {
			$cols[ $i ] = $this->wrap( $this->enc( isset( $cells[ $i ] ) ? $cells[ $i ] : '' ), $col['width'] - 8, $size );
			$maxl       = max( $maxl, count( $cols[ $i ] ) );
		}
		$h = $maxl * $leading + 6;

		if ( $this->y - $h < $this->margin + 18 ) {
			$this->new_page();
		}

		$x = $this->margin;
		foreach ( $this->columns as $i => $col ) {
			foreach ( $cols[ $i ] as $n => $ln ) {
				$this->text( $x + 4, $this->y - 9 - $n * $leading, $ln, $size );
			}
			$x += $col['width'];
		}
		$this->y -= $h;
		$this->cur .= sprintf( "0.82 G 0.4 w %.2F %.2F m %.2F %.2F l S 0 G\n", $this->margin, $this->y, self::W - $this->margin, $this->y );
	}

	public function output() {
		$this->pages[] = $this->cur;
		$this->cur     = '';
		$total         = count( $this->pages );

		$objects = array();
		$kids    = array();
		// 1 catalog, 2 pages, 3 F1, 4 F2, daarna per pagina: page + content.
		$first = 5;
		foreach ( $this->pages as $i => $content ) {
			$footer  = $this->enc( sprintf( 'Page %d of %d', $i + 1, $total ) );
			$content .= sprintf( "BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n", self::W - $this->margin - $this->width( $footer, 8 ), 18, $this->esc( $footer ) );

			$filter = '';
			if ( function_exists( 'gzcompress' ) ) {
				$content = gzcompress( $content, 6 );
				$filter  = ' /Filter /FlateDecode';
			}
			$page_no    = $first + $i * 2;
			$content_no = $page_no + 1;
			$kids[]     = $page_no . ' 0 R';

			$objects[ $page_no ]    = sprintf( '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::W, self::H, $content_no );
			$objects[ $content_no ] = '<< /Length ' . strlen( $content ) . $filter . " >>\nstream\n" . $content . "\nendstream";
		}
		$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		$objects[2] = '<< /Type /Pages /Kids [' . implode( ' ', $kids ) . '] /Count ' . $total . ' >>';
		$objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
		$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
		ksort( $objects );

		$pdf     = "%PDF-1.4\n";
		$offsets = array();
		foreach ( $objects as $no => $body ) {
			$offsets[ $no ] = strlen( $pdf );
			$pdf           .= $no . " 0 obj\n" . $body . "\nendobj\n";
		}
		$xref = strlen( $pdf );
		$n    = count( $objects ) + 1;
		$pdf .= "xref\n0 $n\n0000000000 65535 f \n";
		foreach ( $offsets as $off ) {
			$pdf .= sprintf( "%010d 00000 n \n", $off );
		}
		$pdf .= "trailer\n<< /Size $n /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
		return $pdf;
	}
}
