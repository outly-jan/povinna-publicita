<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── VYMAZÁNÍ CACHE PO ZMĚNĚ DAT ──────────────────────────────────────
// Výstup shortcodu je statický a cachovat se smí. Po změně dotace nebo
// poskytovatele se ale cache vymaže, aby se změna hned projevila
// na úvodní stránce. Jedno uložení spouští víc hooků, proto se mazání
// odkládá na konec požadavku a provede se jen jednou.

function pp_naplanovat_vymazani_cache(): void {
	if ( ! has_action( 'shutdown', 'pp_vymazat_cache' ) ) {
		add_action( 'shutdown', 'pp_vymazat_cache' );
	}
}

/** Otevření „Přidat dotaci“ zakládá auto-draft — to se na webu neprojeví. */
function pp_vymazat_cache_po_ulozeni( int $post_id, WP_Post $post ): void {
	if ( 'auto-draft' === $post->post_status || wp_is_post_revision( $post_id ) ) return;
	pp_naplanovat_vymazani_cache();
}

/** Hooky mazání/koše dostávají jen ID — reagovat jen na pp_dotace. */
function pp_vymazat_cache_pri_mazani( $post_id ): void {
	if ( 'pp_dotace' === get_post_type( (int) $post_id ) ) {
		pp_naplanovat_vymazani_cache();
	}
}

// Elementorův „Element Caching“ widget Shortcode necachuje (dynamický obsah),
// stačí proto vymazat cache stránek.
function pp_vymazat_cache(): void {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}
