<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── POLE TERMU pp_poskytovatel ───────────────────────────────────────

/** Hodnoty termu (nebo výchozí pro nový term). */
function pp_term_hodnoty( ?WP_Term $term ): array {
	$id = $term ? $term->term_id : 0;
	return [
		'typ'            => $id ? pp_sanitize_typ( get_term_meta( $id, 'pp_typ', true ) ) : 'dotace',
		'logo'           => $id ? (int) get_term_meta( $id, 'pp_logo', true ) : 0,
		'adresa'         => $id ? (string) get_term_meta( $id, 'pp_adresa', true ) : '',
		'ico'            => $id ? (string) get_term_meta( $id, 'pp_ico', true ) : '',
		'web'            => $id ? (string) get_term_meta( $id, 'pp_web', true ) : '',
		'text_publicity' => $id ? (string) get_term_meta( $id, 'pp_text_publicity', true ) : '',
		'poradi'         => $id ? (int) get_term_meta( $id, 'pp_poradi', true ) : 0,
	];
}

/** Definice polí: klíč => [popisek, typ vstupu, nápověda]. */
function pp_term_definice_poli(): array {
	return [
		'typ'            => [ __( 'Typ', 'povinna-publicita' ), 'typ', __( 'Poskytovatel dotace (lze k němu přiřadit dotace), nebo sponzor (jen logo v řadě sponzorů).', 'povinna-publicita' ) ],
		'logo'           => [ __( 'Logo', 'povinna-publicita' ), 'logo', __( 'PNG, JPG nebo SVG. Na webu se zobrazí s výškou do ~70 px (sponzoři ~90 px).', 'povinna-publicita' ) ],
		'adresa'         => [ __( 'Adresa', 'povinna-publicita' ), 'text', __( 'Např. Pivovarské náměstí 1245, 500 03 Hradec Králové', 'povinna-publicita' ) ],
		'ico'            => [ __( 'IČO', 'povinna-publicita' ), 'text', '' ],
		'web'            => [ __( 'Web', 'povinna-publicita' ), 'url', __( 'Nepovinné. Logo bude odkazem na tuto adresu.', 'povinna-publicita' ) ],
		'text_publicity' => [ __( 'Text publicity', 'povinna-publicita' ), 'text', __( 'Nepovinná věta nad seznamem dotací, např. „Realizováno za finanční podpory Královéhradeckého kraje“.', 'povinna-publicita' ) ],
		'poradi'         => [ __( 'Pořadí', 'povinna-publicita' ), 'number', __( 'Menší číslo = výš ve výpisu. Při shodě rozhoduje název.', 'povinna-publicita' ) ],
	];
}

function pp_term_vstup( string $klic, string $typ, $hodnota ): void {
	$name = 'pp_term[' . $klic . ']';
	$id   = 'pp-term-' . $klic;

	switch ( $typ ) {
		case 'typ':
			printf( '<select name="%s" id="%s">', esc_attr( $name ), esc_attr( $id ) );
			foreach ( [ 'dotace' => __( 'Poskytovatel dotace', 'povinna-publicita' ), 'sponzor' => __( 'Sponzor', 'povinna-publicita' ) ] as $v => $popisek ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $v ), selected( $hodnota, $v, false ), esc_html( $popisek ) );
			}
			echo '</select>';
			break;

		case 'logo':
			$url = $hodnota ? pp_logo_url( (int) $hodnota ) : '';
			echo '<div class="pp-logo-pole">';
			printf( '<input type="hidden" name="%s" id="%s" class="pp-logo-id" value="%s">', esc_attr( $name ), esc_attr( $id ), esc_attr( $hodnota ? (string) $hodnota : '' ) );
			printf(
				'<div class="pp-logo-nahled">%s</div>',
				$url ? '<img src="' . esc_url( $url ) . '" alt="">' : ''
			);
			printf( '<button type="button" class="button pp-logo-vybrat">%s</button> ', esc_html__( 'Vybrat logo', 'povinna-publicita' ) );
			printf( '<button type="button" class="button-link button-link-delete pp-logo-odebrat"%s>%s</button>', $url ? '' : ' hidden', esc_html__( 'Odebrat logo', 'povinna-publicita' ) );
			echo '</div>';
			break;

		case 'number':
			printf( '<input type="number" step="1" name="%s" id="%s" value="%s" class="small-text">', esc_attr( $name ), esc_attr( $id ), esc_attr( (string) $hodnota ) );
			break;

		case 'url':
			printf( '<input type="url" name="%s" id="%s" value="%s" class="regular-text" placeholder="https://">', esc_attr( $name ), esc_attr( $id ), esc_attr( $hodnota ) );
			break;

		default:
			printf( '<input type="text" name="%s" id="%s" value="%s" class="regular-text">', esc_attr( $name ), esc_attr( $id ), esc_attr( $hodnota ) );
	}
}

/** Formulář „Přidat poskytovatele / sponzora“ na stránce seznamu. */
function pp_term_pole_pridat(): void {
	wp_nonce_field( 'pp_term_ulozit', 'pp_term_nonce' );
	$hodnoty = pp_term_hodnoty( null );
	foreach ( pp_term_definice_poli() as $klic => [ $popisek, $typ, $napoveda ] ) {
		echo '<div class="form-field pp-term-pole-' . esc_attr( $klic ) . '">';
		printf( '<label for="%s">%s</label>', esc_attr( 'pp-term-' . $klic ), esc_html( $popisek ) );
		pp_term_vstup( $klic, $typ, $hodnoty[ $klic ] );
		if ( $napoveda ) printf( '<p>%s</p>', esc_html( $napoveda ) );
		echo '</div>';
	}
}

/** Obrazovka úpravy termu. */
function pp_term_pole_upravit( WP_Term $term ): void {
	$hodnoty = pp_term_hodnoty( $term );
	foreach ( pp_term_definice_poli() as $klic => [ $popisek, $typ, $napoveda ] ) {
		echo '<tr class="form-field pp-term-pole-' . esc_attr( $klic ) . '">';
		printf( '<th scope="row"><label for="%s">%s</label></th><td>', esc_attr( 'pp-term-' . $klic ), esc_html( $popisek ) );
		if ( 'typ' === $klic ) wp_nonce_field( 'pp_term_ulozit', 'pp_term_nonce' );
		pp_term_vstup( $klic, $typ, $hodnoty[ $klic ] );
		if ( $napoveda ) printf( '<p class="description">%s</p>', esc_html( $napoveda ) );
		echo '</td></tr>';
	}
}

function pp_term_ulozit( int $term_id ): void {
	if ( ! isset( $_POST['pp_term_nonce'], $_POST['pp_term'] ) ) return;
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['pp_term_nonce'] ) ), 'pp_term_ulozit' ) ) return;
	if ( ! current_user_can( PP_CAP ) ) return;

	$data = (array) wp_unslash( $_POST['pp_term'] );

	foreach ( array_keys( pp_term_definice_poli() ) as $klic ) {
		$meta_klic = 'pp_' . $klic;
		$hodnota   = $data[ $klic ] ?? '';
		$hodnota   = is_scalar( $hodnota ) ? (string) $hodnota : '';

		// Typ a pořadí se ukládají vždy (výchozí „dotace“ a 0), aby šlo
		// podle pořadí řadit i v adminu. Sanitizace proběhne přes sanitize_callback z register_term_meta.
		if ( 'logo' === $klic && ( ! absint( $hodnota ) || ( ! wp_attachment_is_image( absint( $hodnota ) ) && ! pp_je_svg( absint( $hodnota ) ) ) ) ) {
			delete_term_meta( $term_id, $meta_klic );
		} elseif ( '' === trim( $hodnota ) && ! in_array( $klic, [ 'typ', 'poradi' ], true ) ) {
			delete_term_meta( $term_id, $meta_klic );
		} else {
			update_term_meta( $term_id, $meta_klic, $hodnota );
		}
	}
}

// ── SLOUPCE V SEZNAMU POSKYTOVATELŮ ──────────────────────────────────

function pp_term_sloupce( array $sloupce ): array {
	unset( $sloupce['description'] );
	$vysledek = [];
	foreach ( $sloupce as $klic => $popisek ) {
		if ( 'name' === $klic ) {
			$vysledek['pp_logo'] = __( 'Logo', 'povinna-publicita' );
		}
		$vysledek[ $klic ] = $popisek;
		if ( 'name' === $klic ) {
			$vysledek['pp_typ']    = __( 'Typ', 'povinna-publicita' );
			$vysledek['pp_poradi'] = __( 'Pořadí', 'povinna-publicita' );
		}
	}
	if ( isset( $vysledek['posts'] ) ) {
		$vysledek['posts'] = __( 'Dotací', 'povinna-publicita' );
	}
	return $vysledek;
}

function pp_term_sloupec_obsah( string $obsah, string $sloupec, int $term_id ): string {
	switch ( $sloupec ) {
		case 'pp_logo':
			$url = pp_logo_url( (int) get_term_meta( $term_id, 'pp_logo', true ) );
			return $url ? '<img class="pp-admin-logo" src="' . esc_url( $url ) . '" alt="">' : '—';
		case 'pp_typ':
			return 'sponzor' === get_term_meta( $term_id, 'pp_typ', true )
				? esc_html__( 'Sponzor', 'povinna-publicita' )
				: esc_html__( 'Poskytovatel dotace', 'povinna-publicita' );
		case 'pp_poradi':
			return esc_html( (string) (int) get_term_meta( $term_id, 'pp_poradi', true ) );
	}
	return $obsah;
}

function pp_term_sortable_sloupce( array $sloupce ): array {
	$sloupce['pp_poradi'] = 'pp_poradi';
	return $sloupce;
}

function pp_term_admin_razeni( array $args, array $taxonomie ): array {
	if ( ! is_admin() || 'pp_poradi' !== ( $_GET['orderby'] ?? '' ) || ! in_array( 'pp_poskytovatel', $taxonomie, true ) ) {
		return $args;
	}
	$args['meta_key'] = 'pp_poradi';
	$args['orderby']  = 'meta_value_num';
	return $args;
}

// ── LOGO ─────────────────────────────────────────────────────────────

function pp_je_svg( int $attachment_id ): bool {
	return $attachment_id && 'image/svg+xml' === get_post_mime_type( $attachment_id );
}

/**
 * URL loga. SVG (Safe SVG) nemá v metadatech rozměry ani mezivelikosti,
 * proto se bere přímo URL souboru; výšku řeší CSS.
 */
function pp_logo_url( int $attachment_id, string $velikost = 'medium' ): string {
	if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) return '';
	if ( pp_je_svg( $attachment_id ) ) {
		return (string) wp_get_attachment_url( $attachment_id );
	}
	$obrazek = wp_get_attachment_image_src( $attachment_id, $velikost );
	return $obrazek ? (string) $obrazek[0] : '';
}
