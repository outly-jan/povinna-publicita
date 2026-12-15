<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── CSS A JS ─────────────────────────────────────────────────────────

function pp_register_assets(): void {
	wp_register_style( 'povinna-publicita', PP_URL . 'assets/css/povinna-publicita.css', [], PP_VERSION );
}

/**
 * Frontendové CSS jen na stránkách se shortcodem. Elementor ukládá obsah
 * do meta `_elementor_data`, proto se kontroluje i ta. Když shortcode
 * odhalit nejde (např. v šabloně Theme Builderu), zařadí ho sám shortcode
 * a WordPress styl vypíše v patičce.
 */
function pp_enqueue_frontend(): void {
	if ( ! is_singular() ) return;
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) return;

	$elementor = (string) get_post_meta( $post->ID, '_elementor_data', true );
	if ( has_shortcode( $post->post_content, 'povinna_publicita' ) || str_contains( $elementor, '[povinna_publicita' ) ) {
		wp_enqueue_style( 'povinna-publicita' );
	}
}

function pp_enqueue_admin( string $hook ): void {
	$screen = get_current_screen();
	if ( ! $screen ) return;

	$je_taxonomie = 'pp_poskytovatel' === $screen->taxonomy && in_array( $hook, [ 'edit-tags.php', 'term.php' ], true );
	$je_dotace    = 'pp_dotace' === $screen->post_type;
	if ( ! $je_taxonomie && ! $je_dotace ) return;

	wp_enqueue_style( 'povinna-publicita-admin', PP_URL . 'assets/css/admin.css', [], PP_VERSION );

	if ( $je_taxonomie ) {
		wp_enqueue_media();
		wp_enqueue_script( 'povinna-publicita-admin-logo', PP_URL . 'assets/js/admin-logo.js', [ 'jquery' ], PP_VERSION, true );
		wp_localize_script( 'povinna-publicita-admin-logo', 'ppLogo', [
			'titulek' => __( 'Vybrat logo', 'povinna-publicita' ),
			'tlacitko' => __( 'Použít jako logo', 'povinna-publicita' ),
		] );
	}
}

/**
 * Editor Elementoru vykresluje widgety přes AJAX, takže styl zařazený
 * až shortcodem se do náhledu nedostane. V náhledu se proto načte vždy.
 */
function pp_enqueue_elementor_preview(): void {
	wp_enqueue_style( 'povinna-publicita' );
}
