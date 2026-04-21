<?php
if (!defined('ABSPATH')) exit;

// ============================
// APP VIEW CUSTOM HOOKS
// ============================

// Remove configured wp_head actions in app view
add_action('wp_head', function () {

    if (!function_exists('avs_is_app_view') || !avs_is_app_view()) {
        return;
    }

    // Get the list of hooks to remove from settings
    $hooks_to_remove = avs_get_setting('remove_hooks', []);

    if (!is_array($hooks_to_remove) || empty($hooks_to_remove)) {
        return;
    }

    foreach ($hooks_to_remove as $hook_name) {
        $hook_name = sanitize_key($hook_name);
        if (!empty($hook_name)) {
            remove_action('wp_head', $hook_name);
        }
    }

}, 0);
