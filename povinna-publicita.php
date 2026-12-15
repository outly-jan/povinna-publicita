<?php
/**
 * Plugin Name: Povinná publicita
 * Description: Evidence dotací, poskytovatelů a sponzorů a jejich výpis (shortcode [povinna_publicita]) pro sekci „Podporují nás“. Středisko Chlumec nad Cidlinou.
 * Version: 1.2.1
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Text Domain: povinna-publicita
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PP_VERSION', '1.2.1' );
define( 'PP_FILE', __FILE__ );
define( 'PP_DIR', plugin_dir_path( __FILE__ ) );
define( 'PP_URL', plugin_dir_url( __FILE__ ) );

// Jediné oprávnění pluginu — stačí k editaci dotací i poskytovatelů.
// Administrátor ho dostane při aktivaci, ostatním rolím se přiděluje přes Members.
define( 'PP_CAP', 'pp_spravovat' );

require_once PP_DIR . 'includes/registrace.php';
require_once PP_DIR . 'includes/term-meta.php';
require_once PP_DIR . 'includes/admin.php';
require_once PP_DIR . 'includes/shortcode.php';
require_once PP_DIR . 'includes/assets.php';
require_once PP_DIR . 'includes/cache.php';
require_once PP_DIR . 'includes/data.php';

final class PovinnaPublicita {

	public function __construct() {
		register_activation_hook( PP_FILE, [ $this, 'activate' ] );

		add_action( 'init', [ $this, 'load_textdomain' ] );
		add_action( 'init', 'pp_register_taxonomy' );
		add_action( 'init', 'pp_register_post_type' );
		add_action( 'init', 'pp_register_meta', 20 );
		add_action( 'admin_init', 'pp_po_aktualizaci' );

		// Administrace dotací.
		add_filter( 'use_block_editor_for_post_type', 'pp_bez_blokoveho_editoru', 10, 2 );
		add_action( 'add_meta_boxes_pp_dotace', 'pp_pridat_metabox' );
		add_action( 'save_post_pp_dotace', 'pp_ulozit_dotaci', 10, 2 );
		add_filter( 'wp_insert_post_data', 'pp_kontrola_pred_zverejnenim', 10, 2 );
		add_filter( 'redirect_post_location', 'pp_redirect_s_chybou', 10, 2 );
		add_action( 'admin_notices', 'pp_admin_notice_chyba' );
		add_filter( 'enter_title_here', 'pp_placeholder_nazvu', 10, 2 );
		add_filter( 'post_updated_messages', 'pp_zpravy_po_ulozeni' );

		add_filter( 'manage_pp_dotace_posts_columns', 'pp_admin_sloupce' );
		add_action( 'manage_pp_dotace_posts_custom_column', 'pp_admin_sloupec_obsah', 10, 2 );
		add_filter( 'manage_edit-pp_dotace_sortable_columns', 'pp_admin_sortable_sloupce' );
		add_action( 'pre_get_posts', 'pp_admin_razeni' );
		add_action( 'restrict_manage_posts', 'pp_admin_filtr_poskytovatel' );
		add_filter( 'post_row_actions', 'pp_admin_row_actions', 10, 2 );
		add_filter( 'bulk_actions-edit-pp_dotace', 'pp_admin_bulk_actions' );

		// Poskytovatelé a sponzoři (term meta).
		add_action( 'pp_poskytovatel_add_form_fields', 'pp_term_pole_pridat' );
		add_action( 'pp_poskytovatel_edit_form_fields', 'pp_term_pole_upravit' );
		add_action( 'created_pp_poskytovatel', 'pp_term_ulozit' );
		add_action( 'edited_pp_poskytovatel', 'pp_term_ulozit' );
		add_filter( 'manage_edit-pp_poskytovatel_columns', 'pp_term_sloupce' );
		add_filter( 'manage_pp_poskytovatel_custom_column', 'pp_term_sloupec_obsah', 10, 3 );
		add_filter( 'manage_edit-pp_poskytovatel_sortable_columns', 'pp_term_sortable_sloupce' );
		add_filter( 'get_terms_args', 'pp_term_admin_razeni', 10, 2 );

		// Assets.
		add_action( 'init', 'pp_register_assets' );
		add_action( 'wp_enqueue_scripts', 'pp_enqueue_frontend' );
		add_action( 'elementor/preview/enqueue_styles', 'pp_enqueue_elementor_preview' );
		add_action( 'admin_enqueue_scripts', 'pp_enqueue_admin' );

		// Shortcode.
		add_shortcode( 'povinna_publicita', 'pp_shortcode' );

		// Vymazání cache stránek po změně dat.
		add_action( 'save_post_pp_dotace', 'pp_vymazat_cache_po_ulozeni', 10, 2 );
		add_action( 'before_delete_post', 'pp_vymazat_cache_pri_mazani' );
		add_action( 'trashed_post', 'pp_vymazat_cache_pri_mazani' );
		add_action( 'untrashed_post', 'pp_vymazat_cache_pri_mazani' );
		add_action( 'created_pp_poskytovatel', 'pp_naplanovat_vymazani_cache' );
		add_action( 'edited_pp_poskytovatel', 'pp_naplanovat_vymazani_cache' );
		add_action( 'delete_pp_poskytovatel', 'pp_naplanovat_vymazani_cache' );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( 'povinna-publicita', false, dirname( plugin_basename( PP_FILE ) ) . '/languages' );
	}

	public function activate(): void {
		pp_register_taxonomy();
		pp_register_post_type();
		pp_register_meta();
		pp_pridat_opravneni();
		pp_vlozit_pocatecni_data();
		pp_doplnit_castky_z_prispevku();
		update_option( 'pp_verze', PP_VERSION, false );
	}
}

new PovinnaPublicita();
