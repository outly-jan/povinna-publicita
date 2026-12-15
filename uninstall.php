<?php
/**
 * Odinstalace pluginu. Data (dotace, poskytovatelé, loga) se ve výchozím
 * stavu NEMAŽOU — jen když je ve wp-config.php:
 *
 *     define( 'PP_SMAZAT_DATA_PRI_ODINSTALACI', true );
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

if ( ! defined( 'PP_SMAZAT_DATA_PRI_ODINSTALACI' ) || ! PP_SMAZAT_DATA_PRI_ODINSTALACI ) {
	return;
}

global $wpdb;

// Dotace (včetně meta a vazeb na termy).
$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'pp_dotace' ) );
foreach ( $ids as $id ) {
	wp_delete_post( (int) $id, true );
}

// Poskytovatelé a sponzoři. Taxonomie už není registrovaná, wp_delete_term ji potřebuje.
if ( ! taxonomy_exists( 'pp_poskytovatel' ) ) {
	register_taxonomy( 'pp_poskytovatel', 'pp_dotace', [ 'public' => false ] );
}
$termy = get_terms( [ 'taxonomy' => 'pp_poskytovatel', 'hide_empty' => false, 'fields' => 'ids' ] );
if ( is_array( $termy ) ) {
	foreach ( $termy as $term_id ) {
		wp_delete_term( (int) $term_id, 'pp_poskytovatel' );
	}
}

// Oprávnění a volby. Nahraná loga zůstávají v knihovně médií.
foreach ( wp_roles()->role_objects as $role ) {
	$role->remove_cap( 'pp_spravovat' );
}
delete_option( 'pp_verze' );
