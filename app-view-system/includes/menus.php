<?php
if (!defined('ABSPATH')) exit;

// ============================
// APP VIEW MENU SWAP
// ============================

add_filter('wp_nav_menu_args', function ($args) {
    // 1. Only run if we are in App View
    if (!function_exists('avs_is_app_view') || !avs_is_app_view()) {
        return $args;
    }

    // 2. Get the configured app menu name
    $app_menu_name = avs_get_setting('app_menu_name', '');

    // 3. Skip if no menu configured
    if (empty($app_menu_name)) {
        return $args;
    }

    // 4. Force the menu to the configured app menu
    $args['menu'] = $app_menu_name;

    // 5. Clear these to prevent themes (e.g. Blocksy) from overriding
    $args['theme_location'] = '';
    $args['menu_id'] = 'app-view-menu';

    return $args;
}, 999);
