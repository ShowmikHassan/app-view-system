<?php
/**
 * Plugin Name: App View System
 * Plugin URI: https://showmik.com
 * Description: Activates app-specific CSS, JS, and menu logic when your website is loaded inside a mobile app WebView — using domain-based detection. No URL parameters, cookies, or theme switching required.
 * Author: Showmik Hassan
 * Author URI: https://showmik.com
 * Version: 2.0.0
 * Requires at least: 6.0
 * Tested up to: 6.7
 * Requires PHP: 8.0
 * Text Domain: app-view-system
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

// ============================
// PLUGIN CONSTANTS
// ============================
define('AVS_VERSION', '2.0.0');
define('AVS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AVS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AVS_PLUGIN_BASENAME', plugin_basename(__FILE__));

// ============================
// LOAD CORE MODULES
// ============================

// 1. Settings API (must load first — everything else depends on it)
require_once AVS_PLUGIN_DIR . 'includes/admin/settings-helpers.php';

// 2. Detection & SEO
require_once AVS_PLUGIN_DIR . 'includes/detect.php';

// 3. Frontend modules
require_once AVS_PLUGIN_DIR . 'includes/enqueue.php';
require_once AVS_PLUGIN_DIR . 'includes/menus.php';
require_once AVS_PLUGIN_DIR . 'includes/hooks.php';
require_once AVS_PLUGIN_DIR . 'includes/frontend/dynamic-styles.php';

// 4. Admin modules (only in dashboard)
if (is_admin()) {
    require_once AVS_PLUGIN_DIR . 'includes/admin/settings-page.php';
    require_once AVS_PLUGIN_DIR . 'includes/admin/ajax-handlers.php';
}

// ============================
// ACTIVATION HOOK
// ============================

register_activation_hook(__FILE__, 'avs_plugin_activate');

function avs_plugin_activate() {
    // Migrate legacy individual options to centralized avs_settings
    avs_migrate_legacy_options();

    // Set defaults if no settings exist yet
    if (false === get_option('avs_settings')) {
        update_option('avs_settings', avs_get_defaults(), true); // autoload = true
    }
}

// ============================
// AUTO-MIGRATE ON UPDATE
// (covers updates without re-activation)
// ============================

add_action('admin_init', 'avs_maybe_run_migration');

function avs_maybe_run_migration() {
    if (!get_option('avs_settings_migrated')) {
        avs_migrate_legacy_options();
    }
}
