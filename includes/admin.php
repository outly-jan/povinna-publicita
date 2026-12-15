<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── MENU ─────────────────────────────────────────────────────────────
// Hlavní položku „Povinná publicita“ (dashicons-awards) vytváří sám typ
// obsahu; podpoložky jsou Dotace, Přidat dotaci a Poskytovatelé a sponzoři
// (taxonomie). „Přidat dotaci“ v menu zůstat musí: bez ní WordPress pustí
// na post-new.php jen uživatele s právem upravovat běžné příspěvky
// a role, která má jen pp_spravovat, by dotaci nepřidala.

function pp_bez_blokoveho_editoru( bool $pouzit, string $post_type ): bool {
	return 'pp_dotace' === $post_type ? false : $pouzit;
}

function pp_placeholder_nazvu( string $text, WP_Post $post ): string {
	return 'pp_dotace' === $post->post_type ? __( 'Název projektu', 'povinna-publicita' ) : $text;
}

function pp_zpravy_po_ulozeni( array $zpravy ): array {
	$ulozeno = __( 'Dotace uložena.', 'povinna-publicita' );
	$zpravy['pp_dotace'] = [
		0  => '',
		1  => $ulozeno,
		4  => $ulozeno,
		6  => __( 'Dotace zveřejněna.', 'povinna-publicita' ),
		7  => $ulozeno,
		8  => $ulozeno,
		9  => __( 'Zveřejnění dotace naplánováno.', 'povinna-publicita' ),
		10 => __( 'Koncept dotace uložen.', 'povinna-publicita' ),
	];
	return $zpravy;
}

// ── METABOX ──────────────────────────────────────────────────────────

function pp_pridat_metabox(): void {
	add_meta_box( 'pp_dotace_udaje', __( 'Údaje o dotaci', 'povinna-publicita' ), 'pp_metabox_html', 'pp_dotace', 'normal', 'high' );
}

/** Poskytovatelé typu „dotace“, seřazení podle pořadí a názvu. */
function pp_poskytovatele_dotaci(): array {
	$termy = get_terms( [
		'taxonomy'   => 'pp_poskytovatel',
		'hide_empty' => false,
		'meta_query' => [ [ 'key' => 'pp_typ', 'value' => 'dotace' ] ],
	] );
	return is_array( $termy ) ? pp_seradit_skupiny( $termy ) : [];
}

function pp_poskytovatel_dotace( int $post_id ): ?WP_Term {
	$termy = get_the_terms( $post_id, 'pp_poskytovatel' );
	return ( is_array( $termy ) && $termy ) ? $termy[0] : null;
}

function pp_metabox_html( WP_Post $post ): void {
	wp_nonce_field( 'pp_ulozit_dotaci', 'pp_dotace_nonce' );

	$rok      = (int) get_post_meta( $post->ID, 'pp_rok', true );
	$cislo    = (string) get_post_meta( $post->ID, 'pp_cislo_smlouvy', true );
	$castka   = (int) get_post_meta( $post->ID, 'pp_castka', true );
	$odkaz    = (string) get_post_meta( $post->ID, 'pp_odkaz', true );
	$aktualni = pp_poskytovatel_dotace( $post->ID );
	$termy    = pp_poskytovatele_dotaci();

	// Přiřazený poskytovatel, který mezitím změnil typ na sponzora,
	// musí zůstat ve výběru, jinak by se uložením tiše odebral.
	if ( $aktualni && ! in_array( $aktualni->term_id, wp_list_pluck( $termy, 'term_id' ), true ) ) {
		$termy[] = $aktualni;
	}
	$vychozi_rok = $rok ?: (int) wp_date( 'Y' );
	?>
	<table class="form-table pp-metabox" role="presentation">
		<tr>
			<th scope="row"><label for="pp-rok"><?php esc_html_e( 'Rok', 'povinna-publicita' ); ?> <span class="pp-povinne" aria-hidden="true">*</span></label></th>
			<td><input type="number" id="pp-rok" name="pp_dotace[rok]" value="<?php echo esc_attr( (string) $vychozi_rok ); ?>" min="1990" max="2100" step="1" class="small-text" required></td>
		</tr>
		<tr>
			<th scope="row"><label for="pp-poskytovatel"><?php esc_html_e( 'Poskytovatel', 'povinna-publicita' ); ?> <span class="pp-povinne" aria-hidden="true">*</span></label></th>
			<td>
				<?php if ( $termy ) : ?>
					<select id="pp-poskytovatel" name="pp_dotace[poskytovatel]" required>
						<option value=""><?php esc_html_e( '— vyberte poskytovatele —', 'povinna-publicita' ); ?></option>
						<?php foreach ( $termy as $term ) : ?>
							<option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php selected( $aktualni ? $aktualni->term_id : ( 1 === count( $termy ) ? $term->term_id : 0 ), $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<p><?php esc_html_e( 'Zatím není založen žádný poskytovatel typu „Poskytovatel dotace“.', 'povinna-publicita' ); ?></p>
				<?php endif; ?>
				<p class="description">
					<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=pp_poskytovatel&post_type=pp_dotace' ) ); ?>"><?php esc_html_e( 'Spravovat poskytovatele a sponzory', 'povinna-publicita' ); ?></a>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="pp-cislo"><?php esc_html_e( 'Číslo smlouvy', 'povinna-publicita' ); ?></label></th>
			<td><input type="text" id="pp-cislo" name="pp_dotace[cislo_smlouvy]" value="<?php echo esc_attr( $cislo ); ?>" class="regular-text" placeholder="26SMR04-0033"></td>
		</tr>
		<tr>
			<th scope="row"><label for="pp-castka"><?php esc_html_e( 'Částka (Kč)', 'povinna-publicita' ); ?></label></th>
			<td>
				<input type="text" inputmode="numeric" pattern="[0-9  ]*(Kč)?" id="pp-castka" name="pp_dotace[castka]" value="<?php echo $castka ? esc_attr( pp_format_castka_bez_meny( $castka ) ) : ''; ?>" class="regular-text" placeholder="20 000">
				<p class="description"><?php esc_html_e( 'Nepovinné, celé koruny (např. 20 000).', 'povinna-publicita' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="pp-odkaz"><?php esc_html_e( 'Odkaz', 'povinna-publicita' ); ?></label></th>
			<td>
				<input type="url" id="pp-odkaz" name="pp_dotace[odkaz]" value="<?php echo esc_attr( $odkaz ); ?>" class="large-text" placeholder="https://">
				<p class="description"><?php esc_html_e( 'Nepovinné, např. článek nebo fotky z akce. Název projektu pak bude odkazem.', 'povinna-publicita' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

/** Data z metaboxu, nebo null, když požadavek z metaboxu nepochází. */
function pp_data_z_formulare(): ?array {
	if ( ! isset( $_POST['pp_dotace_nonce'], $_POST['pp_dotace'] ) ) return null;
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['pp_dotace_nonce'] ) ), 'pp_ulozit_dotaci' ) ) return null;

	$data = (array) wp_unslash( $_POST['pp_dotace'] );
	$str  = static fn( string $k ): string => isset( $data[ $k ] ) && is_scalar( $data[ $k ] ) ? trim( (string) $data[ $k ] ) : '';

	$rok          = (int) $str( 'rok' );
	$poskytovatel = absint( $str( 'poskytovatel' ) );
	$term         = $poskytovatel ? get_term( $poskytovatel, 'pp_poskytovatel' ) : null;

	return [
		'rok'           => ( $rok >= 1990 && $rok <= 2100 ) ? $rok : 0,
		'poskytovatel'  => $term instanceof WP_Term ? $term->term_id : 0,
		'cislo_smlouvy' => sanitize_text_field( $str( 'cislo_smlouvy' ) ),
		// Tolerovat zápis „20 000“ i „20 000 Kč“.
		'castka'        => absint( preg_replace( '/\D+/', '', $str( 'castka' ) ) ),
		'odkaz'         => pp_sanitize_url( $str( 'odkaz' ) ),
	];
}

/**
 * Rok a poskytovatel jsou povinné. Bez nich dotaci nejde zveřejnit:
 * uloží se jako koncept a zobrazí se chyba.
 */
function pp_kontrola_pred_zverejnenim( array $data, array $postarr ): array {
	if ( 'pp_dotace' !== $data['post_type'] ) return $data;
	if ( ! in_array( $data['post_status'], [ 'publish', 'future' ], true ) ) return $data;

	$formular = pp_data_z_formulare();
	if ( null === $formular ) return $data;

	if ( ! $formular['rok'] || ! $formular['poskytovatel'] ) {
		$data['post_status'] = 'draft';
		$GLOBALS['pp_chyba_ulozeni'] = true;
	}
	return $data;
}

function pp_redirect_s_chybou( string $location, int $post_id ): string {
	if ( ! empty( $GLOBALS['pp_chyba_ulozeni'] ) && 'pp_dotace' === get_post_type( $post_id ) ) {
		$location = add_query_arg( [ 'pp_chyba' => 1, 'message' => 10 ], $location );
	}
	return $location;
}

function pp_admin_notice_chyba(): void {
	$screen = get_current_screen();
	if ( ! $screen || 'pp_dotace' !== $screen->post_type || 'post' !== $screen->base ) return;
	if ( empty( $_GET['pp_chyba'] ) ) return;
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'Dotace nebyla zveřejněna: vyplňte rok a vyberte poskytovatele. Zatím je uložena jako koncept.', 'povinna-publicita' )
	);
}

function pp_ulozit_dotaci( int $post_id, WP_Post $post ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	$data = pp_data_z_formulare();
	if ( null === $data ) return;

	foreach ( [ 'rok', 'castka' ] as $klic ) {
		$data[ $klic ]
			? update_post_meta( $post_id, 'pp_' . $klic, $data[ $klic ] )
			: delete_post_meta( $post_id, 'pp_' . $klic );
	}
	foreach ( [ 'cislo_smlouvy', 'odkaz' ] as $klic ) {
		'' !== $data[ $klic ]
			? update_post_meta( $post_id, 'pp_' . $klic, $data[ $klic ] )
			: delete_post_meta( $post_id, 'pp_' . $klic );
	}

	// Právě jeden poskytovatel (nahradí předchozí).
	wp_set_object_terms( $post_id, $data['poskytovatel'] ? [ $data['poskytovatel'] ] : [], 'pp_poskytovatel' );
}

// ── SEZNAM DOTACÍ: SLOUPCE A ŘAZENÍ ──────────────────────────────────

function pp_admin_sloupce( array $sloupce ): array {
	return [
		'cb'              => $sloupce['cb'] ?? '<input type="checkbox">',
		'title'           => __( 'Název projektu', 'povinna-publicita' ),
		'pp_rok'          => __( 'Rok', 'povinna-publicita' ),
		'pp_cislo'        => __( 'Číslo smlouvy', 'povinna-publicita' ),
		'pp_poskytovatel' => __( 'Poskytovatel', 'povinna-publicita' ),
		'pp_castka'       => __( 'Částka', 'povinna-publicita' ),
	];
}

function pp_admin_sloupec_obsah( string $sloupec, int $post_id ): void {
	switch ( $sloupec ) {
		case 'pp_rok':
			$rok = (int) get_post_meta( $post_id, 'pp_rok', true );
			echo $rok ? esc_html( (string) $rok ) : '—';
			break;
		case 'pp_cislo':
			$cislo = (string) get_post_meta( $post_id, 'pp_cislo_smlouvy', true );
			echo '' !== $cislo ? esc_html( $cislo ) : '—';
			break;
		case 'pp_poskytovatel':
			$term = pp_poskytovatel_dotace( $post_id );
			if ( $term ) {
				printf(
					'<a href="%s">%s</a>',
					esc_url( add_query_arg( [ 'post_type' => 'pp_dotace', 'pp_poskytovatel' => $term->term_id ], admin_url( 'edit.php' ) ) ),
					esc_html( $term->name )
				);
			} else {
				echo '—';
			}
			break;
		case 'pp_castka':
			$castka = (int) get_post_meta( $post_id, 'pp_castka', true );
			echo $castka ? esc_html( pp_format_castka( $castka ) ) : '—';
			break;
	}
}

function pp_admin_sortable_sloupce( array $sloupce ): array {
	$sloupce['pp_rok']    = [ 'pp_rok', true ];
	$sloupce['pp_castka'] = [ 'pp_castka', true ];
	return $sloupce;
}

function pp_admin_razeni( WP_Query $query ): void {
	global $pagenow;
	if ( ! is_admin() || ! $query->is_main_query() || 'edit.php' !== $pagenow ) return;
	if ( 'pp_dotace' !== $query->get( 'post_type' ) ) return;

	if ( ! empty( $_GET['pp_poskytovatel'] ) ) {
		$query->set( 'tax_query', [ [
			'taxonomy' => 'pp_poskytovatel',
			'field'    => 'term_id',
			'terms'    => absint( $_GET['pp_poskytovatel'] ),
		] ] );
	}

	$orderby = $query->get( 'orderby' );
	$order   = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';

	if ( 'pp_castka' === $orderby ) {
		// Pojmenovaná klauzule s NOT EXISTS: dotace bez částky v seznamu zůstanou.
		$query->set( 'meta_query', [
			'relation'  => 'OR',
			'pp_castka' => [ 'key' => 'pp_castka', 'type' => 'NUMERIC' ],
			[ 'key' => 'pp_castka', 'compare' => 'NOT EXISTS' ],
		] );
		$query->set( 'orderby', [ 'pp_castka' => $order, 'title' => 'ASC' ] );
	} elseif ( 'pp_rok' === $orderby || '' === $orderby || null === $orderby ) {
		// Výchozí řazení: rok sestupně, pak název. Koncepty bez roku zůstanou vidět.
		$query->set( 'meta_query', [
			'relation' => 'OR',
			'pp_rok'   => [ 'key' => 'pp_rok', 'type' => 'NUMERIC' ],
			[ 'key' => 'pp_rok', 'compare' => 'NOT EXISTS' ],
		] );
		$query->set( 'orderby', [ 'pp_rok' => $order, 'title' => 'ASC' ] );
	}
}

function pp_admin_filtr_poskytovatel( string $post_type ): void {
	if ( 'pp_dotace' !== $post_type ) return;
	$termy = pp_poskytovatele_dotaci();
	if ( count( $termy ) < 2 ) return;

	$vybrany = isset( $_GET['pp_poskytovatel'] ) ? absint( $_GET['pp_poskytovatel'] ) : 0;
	echo '<select name="pp_poskytovatel"><option value="">' . esc_html__( 'Všichni poskytovatelé', 'povinna-publicita' ) . '</option>';
	foreach ( $termy as $term ) {
		printf( '<option value="%d"%s>%s</option>', (int) $term->term_id, selected( $vybrany, $term->term_id, false ), esc_html( $term->name ) );
	}
	echo '</select>';
}

/** Rychlé a hromadné úpravy by obešly kontrolu povinného roku a poskytovatele. */
function pp_admin_row_actions( array $akce, WP_Post $post ): array {
	if ( 'pp_dotace' === $post->post_type ) {
		unset( $akce['inline hide-if-no-js'], $akce['view'] );
	}
	return $akce;
}

function pp_admin_bulk_actions( array $akce ): array {
	unset( $akce['edit'] );
	return $akce;
}
