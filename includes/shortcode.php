<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── [povinna_publicita] ──────────────────────────────────────────────

function pp_shortcode( $atts ): string {
	$a = shortcode_atts( [
		'sekce'            => 'dotace,sponzori',
		'roky'             => '',
		'poskytovatel'     => '',
		'castky'           => 'ano',
		'udaje'            => 'ano',
		'vzhled'           => 'tabulka',
		'logo'             => '',
		'logo_odkaz'       => 'zvetsit',
		'nadpis_dotace'    => __( 'Dotace a granty', 'povinna-publicita' ),
		'nadpis_sponzori'  => __( 'Za sponzoring děkujeme', 'povinna-publicita' ),
		'nadpis_uroven'    => '3',
		'rozbalit'         => 'ano',
		'archiv'           => '',
	], (array) $atts, 'povinna_publicita' );

	$sekce   = array_map( 'trim', explode( ',', strtolower( (string) $a['sekce'] ) ) );
	$uroven  = min( 6, max( 2, (int) $a['nadpis_uroven'] ) );
	$vzhled  = 'seznam' === $a['vzhled'] ? 'seznam' : 'tabulka';
	// Výchozí umístění loga podle vzhledu: tabulka = u každé dotace,
	// seznam = jednou v záhlaví skupiny.
	$logo    = in_array( $a['logo'], [ 'skupina', 'radek' ], true ) ? $a['logo'] : ( 'tabulka' === $vzhled ? 'radek' : 'skupina' );
	$moznosti = [
		'vzhled'       => $vzhled,
		'roky'         => max( 0, (int) $a['roky'] ),
		'rozbalit'     => pp_atribut_ano( $a['rozbalit'] ),
		'poskytovatel' => sanitize_title( (string) $a['poskytovatel'] ),
		'castky'       => pp_atribut_ano( $a['castky'] ),
		'udaje'        => pp_atribut_ano( $a['udaje'] ),
		'logo'         => $logo,
		'logo_odkaz'   => in_array( $a['logo_odkaz'], [ 'web', 'zadny' ], true ) ? $a['logo_odkaz'] : 'zvetsit',
		'tag'          => 'h' . $uroven,
	];

	$html = '';
	if ( in_array( 'dotace', $sekce, true ) ) {
		$html .= pp_html_dotace( (string) $a['nadpis_dotace'], $moznosti );
	}
	if ( in_array( 'sponzori', $sekce, true ) ) {
		$html .= pp_html_sponzori( (string) $a['nadpis_sponzori'], $moznosti );
	}

	// Odkaz na archivní stránku má stejný popisek jako rozbalení starších
	// dotací pod tabulkou — když je rozbalení k dispozici, odkaz se vynechá.
	$archiv = pp_sanitize_url_relativni( (string) $a['archiv'] );
	if ( '' !== $html && '' !== $archiv && ! str_contains( $html, 'class="pp-rozbalit"' ) ) {
		$html .= sprintf(
			'<p class="pp-archiv"><a href="%s">%s</a></p>',
			esc_url( $archiv ),
			esc_html__( 'Všechny podpořené projekty →', 'povinna-publicita' )
		);
	}

	if ( '' === $html ) return '';

	// Pro případ, že shortcode nebyl odhalen už při načítání stránky
	// (pp_enqueue_frontend) — styl se pak vypíše v patičce.
	wp_enqueue_style( 'povinna-publicita' );

	return '<div class="pp-publicita pp-vzhled-' . esc_attr( $vzhled ) . '">' . $html . '</div>';
}

function pp_atribut_ano( $hodnota ): bool {
	return in_array( strtolower( trim( (string) $hodnota ) ), [ 'ano', '1', 'true', 'yes' ], true );
}

/** Odkaz na archiv smí být absolutní (https://…) i relativní (/podporuji-nas/). */
function pp_sanitize_url_relativni( string $url ): string {
	$url = trim( $url );
	if ( '' === $url ) return '';
	if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
		return esc_url_raw( home_url( $url ) );
	}
	return pp_sanitize_url( $url );
}

/** 20000 → „20 000“ (běžná mezera, pro formulář v adminu). */
function pp_format_castka_bez_meny( int $castka ): string {
	return number_format( $castka, 0, ',', ' ' );
}

/** 20000 → „20 000 Kč“ (nezlomitelné mezery, ať se částka nerozdělí na dva řádky). */
function pp_format_castka( int $castka ): string {
	return number_format( $castka, 0, ',', "\u{00A0}" ) . "\u{00A0}Kč";
}

/** České řazení názvů (Č za C, Ř za R…), pokud je k dispozici intl. */
function pp_porovnat_nazvy( string $a, string $b ): int {
	static $collator = null;
	if ( null === $collator ) {
		$collator = class_exists( 'Collator' ) ? new Collator( 'cs_CZ' ) : false;
	}
	return $collator ? (int) $collator->compare( $a, $b ) : strcasecmp( remove_accents( $a ), remove_accents( $b ) );
}

/** Termy podle `pp_poradi`, potom podle názvu. */
function pp_seradit_skupiny( array $termy ): array {
	usort( $termy, static function ( WP_Term $a, WP_Term $b ): int {
		$pa = (int) get_term_meta( $a->term_id, 'pp_poradi', true );
		$pb = (int) get_term_meta( $b->term_id, 'pp_poradi', true );
		return $pa <=> $pb ?: pp_porovnat_nazvy( $a->name, $b->name );
	} );
	return $termy;
}

// ── DOTACE ───────────────────────────────────────────────────────────

function pp_html_dotace( string $nadpis, array $m ): string {
	$args = [
		'post_type'              => 'pp_dotace',
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'suppress_filters'       => false,
	];
	if ( '' !== $m['poskytovatel'] ) {
		$args['tax_query'] = [ [ 'taxonomy' => 'pp_poskytovatel', 'field' => 'slug', 'terms' => $m['poskytovatel'] ] ];
	}
	$dotace = get_posts( $args );
	if ( ! $dotace ) return '';

	// Seskupit podle poskytovatele; dotace bez roku nebo poskytovatele se nevypisují.
	$skupiny = [];
	$termy   = [];
	$max_rok = 0;
	foreach ( $dotace as $post ) {
		$rok  = (int) get_post_meta( $post->ID, 'pp_rok', true );
		$term = pp_poskytovatel_dotace( $post->ID );
		if ( ! $rok || ! $term ) continue;

		$termy[ $term->term_id ]     = $term;
		$skupiny[ $term->term_id ][] = [ 'post' => $post, 'rok' => $rok ];
		$max_rok = max( $max_rok, $rok );
	}

	// roky="N": posledních N let podle nejnovějšího roku v datech.
	// S rozbalit="ano" se starší dotace vypíšou skryté a odkaz pod tabulkou
	// je rozbalí (<details> + CSS :has, bez JavaScriptu); jinak se vynechají.
	$starsich = 0;
	if ( $m['roky'] > 0 ) {
		$od = $max_rok - $m['roky'] + 1;
		foreach ( $skupiny as $id => $polozky ) {
			if ( $m['rozbalit'] ) {
				foreach ( $polozky as $i => $p ) {
					$skupiny[ $id ][ $i ]['starsi'] = $p['rok'] < $od;
					$starsich += (int) ( $p['rok'] < $od );
				}
				continue;
			}
			$skupiny[ $id ] = array_values( array_filter( $polozky, static fn( array $p ): bool => $p['rok'] >= $od ) );
			if ( ! $skupiny[ $id ] ) unset( $skupiny[ $id ], $termy[ $id ] );
		}
	}
	if ( ! $skupiny ) return '';

	$html = '<section class="pp-sekce pp-sekce-dotace">';
	if ( '' !== trim( $nadpis ) ) {
		$html .= sprintf( '<%1$s class="pp-nadpis">%2$s</%1$s>', $m['tag'], esc_html( $nadpis ) );
	}

	foreach ( pp_seradit_skupiny( array_values( $termy ) ) as $term ) {
		$polozky = $skupiny[ $term->term_id ];
		usort( $polozky, static fn( array $a, array $b ): int =>
			$b['rok'] <=> $a['rok'] ?: pp_porovnat_nazvy( $a['post']->post_title, $b['post']->post_title )
		);
		$html .= pp_html_skupina( $term, $polozky, $m );
	}

	if ( $starsich > 0 ) {
		$html .= sprintf(
			'<details class="pp-rozbalit"><summary><span class="pp-rozbalit-vice">%s <span class="pp-rozbalit-pocet">(%s)</span></span><span class="pp-rozbalit-mene">%s</span></summary></details>',
			esc_html__( 'Všechny podpořené projekty', 'povinna-publicita' ),
			/* translators: %d: počet skrytých starších dotací */
			esc_html( sprintf( _n( 'další %d', 'dalších %d', $starsich, 'povinna-publicita' ), $starsich ) ),
			esc_html__( 'Skrýt starší projekty', 'povinna-publicita' )
		);
	}

	return $html . '</section>';
}

function pp_html_skupina( WP_Term $term, array $polozky, array $m ): string {
	$adresa = trim( (string) get_term_meta( $term->term_id, 'pp_adresa', true ) );
	$ico    = trim( (string) get_term_meta( $term->term_id, 'pp_ico', true ) );
	$text   = trim( (string) get_term_meta( $term->term_id, 'pp_text_publicity', true ) );

	$logo   = 'skupina' === $m['logo'] ? pp_html_logo( $term, 'pp-logo', $m['logo_odkaz'] ) : '';
	$texty  = '';
	if ( '' === $logo && '' === $text && ! $m['udaje'] ) {
		// Bez loga i textu by skupina neměla žádné jméno.
		$texty .= '<p class="pp-skupina-nazev">' . esc_html( $term->name ) . '</p>';
	}
	if ( '' !== $text ) {
		$texty .= '<p class="pp-text-publicity">' . esc_html( $text ) . '</p>';
	}
	if ( $m['udaje'] ) {
		// Název poskytovatele odkazuje na jeho web (logo může místo toho
		// otevírat zvětšený náhled).
		$web   = (string) get_term_meta( $term->term_id, 'pp_web', true );
		$casti = [
			'' !== $web
				? sprintf( '<a href="%s" rel="noopener" target="_blank">%s</a>', esc_url( $web ), esc_html( $term->name ) )
				: esc_html( $term->name ),
		];
		if ( '' !== $adresa ) {
			$casti[] = esc_html( $adresa );
		}
		if ( '' !== $ico ) {
			/* translators: %s: IČO */
			$casti[] = esc_html( sprintf( __( 'IČO: %s', 'povinna-publicita' ), $ico ) );
		}
		$texty .= sprintf(
			'<p class="pp-udaje"><span class="pp-udaje-popisek">%s</span> %s</p>',
			esc_html__( 'Poskytovatel:', 'povinna-publicita' ),
			implode( ', ', $casti ) // Části jsou escapované výše.
		);
	}

	$hlavicka = '';
	if ( '' !== $logo ) {
		$hlavicka .= '<div class="pp-skupina-logo">' . $logo . '</div>';
	}
	if ( '' !== $texty ) {
		$hlavicka .= '<div class="pp-skupina-texty">' . $texty . '</div>';
	}

	$jen_starsi = ! array_filter( $polozky, static fn( array $p ): bool => empty( $p['starsi'] ) );
	$html  = '<div class="pp-skupina pp-skupina-' . esc_attr( $term->slug ) . ( $jen_starsi ? ' pp-starsi' : '' ) . '">';
	if ( '' !== $hlavicka ) {
		$html .= '<div class="pp-skupina-hlavicka">' . $hlavicka . '</div>';
	}

	if ( 'tabulka' === $m['vzhled'] ) {
		$html .= '<ul class="pp-tabulka">';
		foreach ( $polozky as $p ) {
			$html .= pp_html_polozka( $p['post'], $p['rok'], $term, $m, ! empty( $p['starsi'] ) );
		}
		return $html . '</ul></div>';
	}

	$html .= '<ul class="pp-seznam">';
	foreach ( $polozky as $p ) {
		$html .= pp_html_radek( $p['post'], $term, $m, ! empty( $p['starsi'] ) );
	}
	return $html . '</ul></div>';
}

/**
 * Řádek „tabulky“: nahoře název projektu, pod ním identifikátory
 * (rok · č. smlouvy · částka) a vpravo klikací logo poskytovatele.
 */
function pp_html_polozka( WP_Post $post, int $rok, WP_Term $term, array $m, bool $starsi = false ): string {
	$nazev  = esc_html( get_the_title( $post ) );
	$odkaz  = (string) get_post_meta( $post->ID, 'pp_odkaz', true );
	$cislo  = trim( (string) get_post_meta( $post->ID, 'pp_cislo_smlouvy', true ) );
	$castka = (int) get_post_meta( $post->ID, 'pp_castka', true );

	if ( '' !== $odkaz ) {
		$nazev = sprintf( '<a href="%s">%s</a>', esc_url( $odkaz ), $nazev );
	}

	$udaje = '<span class="pp-polozka-rok">' . esc_html( (string) $rok ) . '</span>';
	if ( '' !== $cislo ) {
		/* translators: %s: číslo smlouvy */
		$udaje .= '<span class="pp-polozka-cislo">' . esc_html( sprintf( __( 'č. smlouvy %s', 'povinna-publicita' ), $cislo ) ) . '</span>';
	}
	if ( $m['castky'] && $castka > 0 ) {
		$udaje .= '<span class="pp-polozka-castka">' . esc_html( pp_format_castka( $castka ) ) . '</span>';
	}

	$html  = '<li class="pp-polozka' . ( $starsi ? ' pp-starsi' : '' ) . '">';
	$html .= '<p class="pp-polozka-nazev">' . $nazev . '</p>';
	$html .= '<p class="pp-polozka-udaje">' . $udaje . '</p>';

	if ( 'radek' === $m['logo'] ) {
		$logo = pp_html_logo( $term, 'pp-logo pp-logo-polozka', $m['logo_odkaz'] );
		if ( '' === $logo ) {
			// Poskytovatel bez nahraného loga: aspoň jeho jméno.
			$web  = (string) get_term_meta( $term->term_id, 'pp_web', true );
			$logo = '' !== $web
				? sprintf( '<a class="pp-polozka-poskytovatel" href="%s" rel="noopener" target="_blank">%s</a>', esc_url( $web ), esc_html( $term->name ) )
				: '<span class="pp-polozka-poskytovatel">' . esc_html( $term->name ) . '</span>';
		}
		$html .= '<div class="pp-polozka-logo">' . $logo . '</div>';
	}
	return $html . '</li>';
}

/** Vzhled „seznam“: „Název projektu, č. 26SMR04-0033 · 20 000 Kč“ */
function pp_html_radek( WP_Post $post, WP_Term $term, array $m, bool $starsi = false ): string {
	$nazev  = esc_html( get_the_title( $post ) );
	$odkaz  = (string) get_post_meta( $post->ID, 'pp_odkaz', true );
	$cislo  = trim( (string) get_post_meta( $post->ID, 'pp_cislo_smlouvy', true ) );
	$castka = (int) get_post_meta( $post->ID, 'pp_castka', true );

	if ( '' !== $odkaz ) {
		$nazev = sprintf( '<a href="%s">%s</a>', esc_url( $odkaz ), $nazev );
	}

	$html = '<li class="pp-dotace' . ( $starsi ? ' pp-starsi' : '' ) . '">';
	if ( 'radek' === $m['logo'] ) {
		$html .= pp_html_logo( $term, 'pp-logo pp-logo-radek', $m['logo_odkaz'] );
	}
	$html .= '<span class="pp-dotace-nazev">' . $nazev . '</span>';
	if ( '' !== $cislo ) {
		/* translators: %s: číslo smlouvy */
		$html .= ', <span class="pp-dotace-cislo">' . esc_html( sprintf( __( 'č. %s', 'povinna-publicita' ), $cislo ) ) . '</span>';
	}
	if ( $m['castky'] && $castka > 0 ) {
		$html .= ' <span class="pp-oddelovac" aria-hidden="true">·</span> <span class="pp-dotace-castka">' . esc_html( pp_format_castka( $castka ) ) . '</span>';
	}
	return $html . '</li>';
}

/**
 * <img> loga. Prázdný řetězec, když logo chybí.
 * U rastrových obrázků přidá rozměry (méně poskakování layoutu),
 * SVG rozměry v metadatech nemá — výšku drží CSS.
 *
 * $odkaz: `web` = odkaz na web poskytovatele, `zvetsit` = odkaz na logo
 * v plné velikosti, který Elementor otevře ve svém lightboxu (na stránce
 * bez Elementoru se obrázek otevře normálně), `zadny` = bez odkazu.
 */
function pp_html_logo( WP_Term $term, string $trida, string $odkaz = 'web' ): string {
	$id  = (int) get_term_meta( $term->term_id, 'pp_logo', true );
	$url = pp_logo_url( $id );
	if ( '' === $url ) return '';

	$rozmery = '';
	if ( pp_je_svg( $id ) ) {
		$trida .= ' pp-logo-svg';
	} else {
		$obrazek = wp_get_attachment_image_src( $id, 'medium' );
		if ( $obrazek && $obrazek[1] && $obrazek[2] ) {
			$rozmery = sprintf( ' width="%d" height="%d"', (int) $obrazek[1], (int) $obrazek[2] );
		}
	}

	$img = sprintf(
		'<img class="%s" src="%s" alt="%s"%s loading="lazy" decoding="async">',
		esc_attr( $trida ),
		esc_url( $url ),
		esc_attr( $term->name ),
		$rozmery
	);

	if ( 'zvetsit' === $odkaz ) {
		$plne = (string) wp_get_attachment_url( $id );
		if ( '' !== $plne ) {
			/* translators: %s: název poskytovatele */
			$popis = sprintf( __( 'Zobrazit logo %s ve větší velikosti', 'povinna-publicita' ), $term->name );
			return sprintf(
				'<a class="pp-logo-zvetsit" href="%s" data-elementor-open-lightbox="yes" data-elementor-lightbox-title="%s" title="%s" aria-label="%s">%s</a>',
				esc_url( $plne ),
				esc_attr( $term->name ),
				esc_attr( $popis ),
				esc_attr( $popis ),
				$img
			);
		}
		return $img;
	}

	$web = (string) get_term_meta( $term->term_id, 'pp_web', true );
	if ( 'web' === $odkaz && '' !== $web ) {
		$img = sprintf( '<a href="%s" rel="noopener" target="_blank">%s</a>', esc_url( $web ), $img );
	}
	return $img;
}

// ── SPONZOŘI ─────────────────────────────────────────────────────────

function pp_html_sponzori( string $nadpis, array $m ): string {
	$args = [
		'taxonomy'   => 'pp_poskytovatel',
		'hide_empty' => false,
		'meta_query' => [ [ 'key' => 'pp_typ', 'value' => 'sponzor' ] ],
	];
	if ( '' !== $m['poskytovatel'] ) {
		$args['slug'] = $m['poskytovatel'];
	}
	$termy = get_terms( $args );
	if ( ! is_array( $termy ) || ! $termy ) return '';

	$html = '<section class="pp-sekce pp-sekce-sponzori">';
	if ( '' !== trim( $nadpis ) ) {
		$html .= sprintf( '<%1$s class="pp-nadpis">%2$s</%1$s>', $m['tag'], esc_html( $nadpis ) );
	}
	$html .= '<ul class="pp-sponzori">';
	foreach ( pp_seradit_skupiny( $termy ) as $term ) {
		$logo = pp_html_logo( $term, 'pp-logo pp-logo-sponzor', 'web' );
		if ( '' === $logo ) {
			// Sponzor bez nahraného loga: aspoň jméno (s odkazem).
			$web  = (string) get_term_meta( $term->term_id, 'pp_web', true );
			$logo = '' !== $web
				? sprintf( '<a class="pp-sponzor-nazev" href="%s" rel="noopener" target="_blank">%s</a>', esc_url( $web ), esc_html( $term->name ) )
				: '<span class="pp-sponzor-nazev">' . esc_html( $term->name ) . '</span>';
		}
		$html .= '<li class="pp-sponzor">' . $logo . '</li>';
	}
	return $html . '</ul></section>';
}
