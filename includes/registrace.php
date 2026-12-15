<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── TYP OBSAHU pp_dotace ─────────────────────────────────────────────
// Neveřejný: žádné URL, archiv ani vyhledávání. Jen evidence v adminu,
// ven se dostane výhradně přes shortcode [povinna_publicita].

function pp_register_post_type(): void {
	register_post_type( 'pp_dotace', [
		'labels'              => [
			'name'                  => __( 'Dotace', 'povinna-publicita' ),
			'singular_name'         => __( 'Dotace', 'povinna-publicita' ),
			'menu_name'             => __( 'Povinná publicita', 'povinna-publicita' ),
			'all_items'             => __( 'Dotace', 'povinna-publicita' ),
			'add_new'               => __( 'Přidat dotaci', 'povinna-publicita' ),
			'add_new_item'          => __( 'Přidat dotaci', 'povinna-publicita' ),
			'edit_item'             => __( 'Upravit dotaci', 'povinna-publicita' ),
			'new_item'              => __( 'Nová dotace', 'povinna-publicita' ),
			'search_items'          => __( 'Hledat dotace', 'povinna-publicita' ),
			'not_found'             => __( 'Žádné dotace nenalezeny', 'povinna-publicita' ),
			'not_found_in_trash'    => __( 'Žádné dotace v koši', 'povinna-publicita' ),
			'item_published'        => __( 'Dotace zveřejněna.', 'povinna-publicita' ),
			'item_updated'          => __( 'Dotace uložena.', 'povinna-publicita' ),
			'item_reverted_to_draft'=> __( 'Dotace vrácena do konceptu.', 'povinna-publicita' ),
		],
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'show_in_admin_bar'   => false,
		'show_in_rest'        => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'query_var'           => false,
		'can_export'          => true,
		'delete_with_user'    => false,
		'menu_position'       => 26,
		'menu_icon'           => 'dashicons-awards',
		'supports'            => [ 'title' ],
		'taxonomies'          => [ 'pp_poskytovatel' ],
		// Meta capability (edit_post, delete_post…) mapuje WP sám přes
		// map_meta_cap; všechny primitivní capability vedou na pp_spravovat.
		'capability_type'     => [ 'pp_dotace', 'pp_dotace' ],
		'map_meta_cap'        => true,
		'capabilities'        => [
			'edit_posts'             => PP_CAP,
			'edit_others_posts'      => PP_CAP,
			'edit_private_posts'     => PP_CAP,
			'edit_published_posts'   => PP_CAP,
			'publish_posts'          => PP_CAP,
			'read_private_posts'     => PP_CAP,
			'delete_posts'           => PP_CAP,
			'delete_others_posts'    => PP_CAP,
			'delete_private_posts'   => PP_CAP,
			'delete_published_posts' => PP_CAP,
			'create_posts'           => PP_CAP,
		],
	] );
}

// ── TAXONOMIE pp_poskytovatel ────────────────────────────────────────
// Poskytovatelé dotací i sponzoři v jedné taxonomii, odlišení meta `pp_typ`.

function pp_register_taxonomy(): void {
	register_taxonomy( 'pp_poskytovatel', [ 'pp_dotace' ], [
		'labels'             => [
			'name'                       => __( 'Poskytovatelé a sponzoři', 'povinna-publicita' ),
			'singular_name'              => __( 'Poskytovatel / sponzor', 'povinna-publicita' ),
			'menu_name'                  => __( 'Poskytovatelé a sponzoři', 'povinna-publicita' ),
			'search_items'               => __( 'Hledat poskytovatele a sponzory', 'povinna-publicita' ),
			'all_items'                  => __( 'Všichni poskytovatelé a sponzoři', 'povinna-publicita' ),
			'edit_item'                  => __( 'Upravit poskytovatele / sponzora', 'povinna-publicita' ),
			'view_item'                  => __( 'Zobrazit', 'povinna-publicita' ),
			'update_item'                => __( 'Uložit', 'povinna-publicita' ),
			'add_new_item'               => __( 'Přidat poskytovatele / sponzora', 'povinna-publicita' ),
			'new_item_name'              => __( 'Název', 'povinna-publicita' ),
			'not_found'                  => __( 'Žádní poskytovatelé ani sponzoři', 'povinna-publicita' ),
			'back_to_items'              => __( '← Zpět na poskytovatele a sponzory', 'povinna-publicita' ),
			'item_link'                  => __( 'Poskytovatel', 'povinna-publicita' ),
		],
		'hierarchical'       => false,
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_nav_menus'  => false,
		'show_tagcloud'      => false,
		'show_in_quick_edit' => false,
		'show_admin_column'  => false,
		'show_in_rest'       => false,
		'query_var'          => false,
		'rewrite'            => false,
		// Výchozí metabox taxonomie nahrazuje výběr v metaboxu dotace
		// (právě jeden poskytovatel typu „dotace“).
		'meta_box_cb'        => false,
		'capabilities'       => [
			'manage_terms' => PP_CAP,
			'edit_terms'   => PP_CAP,
			'delete_terms' => PP_CAP,
			'assign_terms' => PP_CAP,
		],
	] );
}

// ── META ─────────────────────────────────────────────────────────────

function pp_register_meta(): void {
	$auth = static fn(): bool => current_user_can( PP_CAP );

	$post_meta = [
		'pp_rok'           => [ 'integer', 'absint' ],
		'pp_cislo_smlouvy' => [ 'string', 'sanitize_text_field' ],
		'pp_castka'        => [ 'integer', 'absint' ],
		'pp_odkaz'         => [ 'string', 'pp_sanitize_url' ],
	];
	foreach ( $post_meta as $klic => [ $typ, $sanitize ] ) {
		register_post_meta( 'pp_dotace', $klic, [
			'type'              => $typ,
			'single'            => true,
			'show_in_rest'      => false,
			'sanitize_callback' => $sanitize,
			'auth_callback'     => $auth,
		] );
	}

	$term_meta = [
		'pp_logo'           => [ 'integer', 'absint' ],
		'pp_adresa'         => [ 'string', 'sanitize_text_field' ],
		'pp_ico'            => [ 'string', 'sanitize_text_field' ],
		'pp_web'            => [ 'string', 'pp_sanitize_url' ],
		'pp_typ'            => [ 'string', 'pp_sanitize_typ' ],
		'pp_text_publicity' => [ 'string', 'sanitize_text_field' ],
		'pp_poradi'         => [ 'integer', 'pp_sanitize_int' ],
	];
	foreach ( $term_meta as $klic => [ $typ, $sanitize ] ) {
		register_term_meta( 'pp_poskytovatel', $klic, [
			'type'              => $typ,
			'single'            => true,
			'show_in_rest'      => false,
			'sanitize_callback' => $sanitize,
			'auth_callback'     => $auth,
		] );
	}
}

function pp_sanitize_url( $hodnota ): string {
	return esc_url_raw( trim( (string) $hodnota ), [ 'http', 'https' ] );
}

/** Vlastní funkce místo intval: sanitize_callback dostává 4 argumenty, vestavěné funkce PHP by na tom spadly. */
function pp_sanitize_int( $hodnota ): int {
	return (int) $hodnota;
}

function pp_sanitize_typ( $hodnota ): string {
	return 'sponzor' === $hodnota ? 'sponzor' : 'dotace';
}

// ── OPRÁVNĚNÍ ────────────────────────────────────────────────────────

function pp_pridat_opravneni(): void {
	$role = get_role( 'administrator' );
	if ( $role && ! $role->has_cap( PP_CAP ) ) {
		$role->add_cap( PP_CAP );
	}
}

/**
 * Pluginy se nasazují webhookem bez reaktivace — při změně verze
 * se proto znovu ujistíme, že administrátor oprávnění má.
 */
function pp_po_aktualizaci(): void {
	if ( get_option( 'pp_verze' ) === PP_VERSION ) return;
	pp_pridat_opravneni();
	pp_doplnit_castky_z_prispevku();
	update_option( 'pp_verze', PP_VERSION, false );
}
