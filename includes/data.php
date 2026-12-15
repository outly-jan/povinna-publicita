<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── POČÁTEČNÍ DATA ───────────────────────────────────────────────────
// Vkládá se jen při aktivaci a jen tehdy, když zatím neexistuje žádná
// dotace (v jakémkoli stavu včetně koše) — opakovaná aktivace nic nezdvojí.

function pp_vlozit_pocatecni_data(): void {
	$existujici = get_posts( [
		'post_type'      => 'pp_dotace',
		'post_status'    => [ 'any', 'trash', 'auto-draft' ],
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	] );
	if ( $existujici ) return;

	$kraj = pp_zalozit_term( 'Královéhradecký kraj', [
		'pp_typ'            => 'dotace',
		'pp_adresa'         => 'Pivovarské náměstí 1245, 500 03 Hradec Králové',
		'pp_ico'            => '70889546',
		'pp_web'            => 'https://www.khk.cz/',
		'pp_text_publicity' => 'Realizováno za finanční podpory Královéhradeckého kraje',
		'pp_poradi'         => 0,
	] );

	pp_zalozit_term( 'Paracord', [
		'pp_typ'    => 'sponzor',
		'pp_web'    => 'https://www.paracord.cz/',
		'pp_poradi' => 0,
	] );

	if ( ! $kraj ) return;

	$dotace = [
		[ 2026, 'Podpora celoroční činnosti střediska a vybavení nové klubovny v roce 2026', '26SMR01-0060', 46000 ],
		[ 2026, 'Tábor Břehy 2026', '26SMR04-0033', 20000 ],
		[ 2024, 'Skautský muzikál 2024', '24SMR03-0011', 0 ],
		[ 2024, 'Tábor Břehy 2024', '24SMR04-0017', 20000 ],
		[ 2024, 'Podpora celoroční činnosti střediska v roce 2024', '24SMR01-0044', 0 ],
		[ 2024, 'Podpora dopravy střediskové výpravy na Intercamp 2024', '24SMR05-0003', 0 ],
		[ 2023, 'Podpora celoroční činnosti střediska v roce 2023', '23SMR01-0037', 0 ],
		[ 2023, 'Podpora dopravy krajské výpravy na Intercamp 2023 – bus 1', '23SMR05-0004', 0 ],
		[ 2023, 'Tábor Břehy 2023', '23SMR04-0024', 0 ],
	];

	foreach ( $dotace as [ $rok, $nazev, $cislo, $castka ] ) {
		$meta = [ 'pp_rok' => $rok, 'pp_cislo_smlouvy' => $cislo ];
		if ( $castka ) $meta['pp_castka'] = $castka;

		$post_id = wp_insert_post( [
			'post_type'   => 'pp_dotace',
			'post_status' => 'publish',
			'post_title'  => $nazev,
			'meta_input'  => $meta,
		], true );

		if ( ! is_wp_error( $post_id ) ) {
			wp_set_object_terms( $post_id, [ $kraj ], 'pp_poskytovatel' );
		}
	}
}

/** Založí term (nebo vrátí existující se stejným názvem) a doplní mu meta. */
function pp_zalozit_term( string $nazev, array $meta ): int {
	$existujici = term_exists( $nazev, 'pp_poskytovatel' );
	if ( $existujici ) {
		return (int) $existujici['term_id'];
	}

	$vysledek = wp_insert_term( $nazev, 'pp_poskytovatel' );
	if ( is_wp_error( $vysledek ) ) return 0;

	$term_id = (int) $vysledek['term_id'];
	foreach ( $meta as $klic => $hodnota ) {
		update_term_meta( $term_id, $klic, $hodnota );
	}
	return $term_id;
}
