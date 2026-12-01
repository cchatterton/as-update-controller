<?php
/**
 * Plugin Name: AS Update Controller
 * Description: Select curated plugin collections and manage their updates in one place.
 * Version: 1.1.2
 * Author: AlphaSys
 * Author URI: https://alphasys.com.au
 * Update URI: https://github.com/cchatterton/as-update-controller
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Network: true
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: as-update-controller
 */
if (!defined('ABSPATH')) { exit; }
define('ASUC_VERSION', '1.1.2');
define('ASUC_API_VERSION', 1);
define('ASUC_FILE', __FILE__);
define('ASUC_DIR', __DIR__ . '/');
define('ASUC_CATALOGUE_URL', 'https://raw.githubusercontent.com/cchatterton/as-update-controller/main/catalogue.json');
foreach (['state', 'catalogue', 'shared-github', 'discovery', 'legacy', 'updates', 'operations', 'actions', 'admin', 'catalog-registry', 'catalog-sources', 'catalog-batch', 'catalog-health', 'native-visibility', 'catalog-admin', 'catalog-legacy'] as $asuc_module) {
    require_once ASUC_DIR . 'functions/' . $asuc_module . '.php';
}
unset($asuc_module);
register_activation_hook(__FILE__, 'asuc_activate');
register_deactivation_hook(__FILE__, 'asuc_deactivate');
add_action('plugins_loaded', 'asuc_boot', PHP_INT_MAX);
function asuc_boot(): void {
    if (!asuc_available()) { return; }
    // During a short crossover, TN keeps catalogue ownership. Continue to
    // suppress reviewed AlphaSys legacy updaters while this controller is active.
    if (defined('TNUC_VERSION') && function_exists('tnuc_available') && tnuc_available()) {
        asuc_suppress_legacy();
        add_action('init', 'asuc_suppress_legacy', -999);
        add_action('admin_init', 'asuc_suppress_legacy', -999);
        return;
    }
    // A theme can print output during bootstrap, before admin-ajax.php runs our action.
    // Capture only this controller's request so its response remains valid JSON.
    if (wp_doing_ajax() && isset($_REQUEST['action']) && in_array($_REQUEST['action'], ['asuc_action', 'asuc_hub'], true)) {
        ob_start();
        define('ASUC_AJAX_BUFFER_LEVEL', ob_get_level());
    }
    asuc_suppress_legacy();
    asuc_hub_suppress_tn_legacy();
    add_action('init', 'asuc_suppress_legacy', -999);
    add_action('init', 'asuc_hub_suppress_tn_legacy', -999);
    add_action('admin_init', 'asuc_suppress_legacy', -999);
    add_action('admin_init', 'asuc_hub_suppress_tn_legacy', -999);
    add_filter('site_transient_update_plugins', 'asuc_project_updates', PHP_INT_MAX);
    add_filter('pre_set_site_transient_update_plugins', 'asuc_project_updates', PHP_INT_MAX);
    add_filter('site_transient_update_plugins', 'asuc_hide_native_update_notices', PHP_INT_MAX);
    add_filter('all_plugins', 'asuc_hide_native_plugin_rows', PHP_INT_MAX);
    add_filter('plugins_api', 'asuc_plugin_information', PHP_INT_MAX, 3);
    add_filter('plugin_row_meta', 'asuc_row_meta', PHP_INT_MAX, 4);
    add_filter('plugin_row_meta', 'asuc_hub_tn_row_meta', PHP_INT_MAX, 2);
    add_filter('upgrader_pre_download', 'asuc_verify_download', 10, 4);
    add_filter('upgrader_source_selection', 'asuc_verify_source', 20, 4);
    asuc_migrate_manual_checks();
    asuc_migrate_catalog_selection();
    add_action('admin_menu', 'asuc_menu');
    add_action('network_admin_menu', 'asuc_menu');
    add_action('admin_init', 'asuc_disable_legacy_plugin_menu_order');
    add_action('admin_init', 'asuc_redirect_legacy_catalog_page', 1);
    add_action('admin_menu', 'asuc_finalize_plugin_menus', PHP_INT_MAX);
    add_action('network_admin_menu', 'asuc_finalize_plugin_menus', PHP_INT_MAX);
    add_action('admin_enqueue_scripts', 'asuc_hub_assets');
    add_action('admin_post_asuc_action', 'asuc_handle_form');
    add_action('admin_post_asuc_catalog_selection', 'asuc_hub_save_subscriptions_form');
    add_action('admin_post_asuc_native_visibility', 'asuc_hub_save_visibility_form');
    add_action('wp_ajax_asuc_action', 'asuc_handle_ajax');
    add_action('wp_ajax_asuc_hub', 'asuc_hub_ajax');
    add_filter('plugin_action_links_' . plugin_basename(ASUC_FILE), 'asuc_settings_link');
    add_filter('network_admin_plugin_action_links_' . plugin_basename(ASUC_FILE), 'asuc_settings_link');
}
