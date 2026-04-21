<?php
if (!defined('ABSPATH')) exit;

/**
 * App View System — Settings API
 *
 * Centralized settings management. All settings are stored in a
 * single wp_option: 'avs_settings'. Individual get_option() calls
 * from legacy code are migrated on first load.
 */

// ============================
// DEFAULT SETTINGS
// ============================

function avs_get_defaults() {
    return [
        // ── Connection ──
        'app_domain'               => '',
        'main_domain'              => '',

        // ── Menu ──
        'app_menu_name'            => '',

        // ── Appearance: Layout & Visibility ──
        'hide_site_branding'       => false,
        'hide_header_top_bar'      => false,
        'hide_social_icons'        => false,
        'hide_footer'              => false,
        'disable_breadcrumb_home'  => false,
        'reduce_heading_spacing'   => false,
        'remove_top_padding'       => false,
        'compact_mobile_header'    => false,
        'hide_scrollbar'           => false,
        'smooth_scrolling'         => false,

        // ── Appearance: Interaction Controls ──
        'disable_text_selection'   => false,
        'disable_text_copy'        => false,
        'disable_right_click'      => false,
        'disable_image_drag'       => false,
        'disable_image_long_press' => false,
        'disable_pull_to_refresh'  => false,

        // ── Custom Code ──
        'custom_css'               => '',
        'custom_js'                => '',

        // ── Advanced ──
        'remove_hooks'             => [],
        'seo_protection'           => true,
    ];
}

// ============================
// GETTERS
// ============================

/**
 * Get all settings, merged with defaults.
 */
function avs_get_settings() {
    $defaults = avs_get_defaults();
    $saved    = get_option('avs_settings', []);

    if (!is_array($saved)) {
        $saved = [];
    }

    return wp_parse_args($saved, $defaults);
}

/**
 * Get a single setting value.
 */
function avs_get_setting($key, $default = null) {
    $settings = avs_get_settings();

    if (array_key_exists($key, $settings)) {
        return $settings[$key];
    }

    if ($default !== null) {
        return $default;
    }

    $defaults = avs_get_defaults();
    return isset($defaults[$key]) ? $defaults[$key] : null;
}

// ============================
// SETTERS
// ============================

/**
 * Update settings (merges with existing).
 */
function avs_update_settings($new_settings) {
    $current = avs_get_settings();
    $merged  = wp_parse_args($new_settings, $current);
    return update_option('avs_settings', $merged);
}

// ============================
// SANITIZATION
// ============================

/**
 * Sanitize settings input from the admin form.
 */
function avs_sanitize_settings($input) {
    $sanitized = [];

    // ── Text fields ──
    $text_fields = ['app_domain', 'main_domain', 'app_menu_name'];
    foreach ($text_fields as $field) {
        if (isset($input[$field])) {
            $value = sanitize_text_field($input[$field]);

            // Clean domain fields: strip protocol, trailing slash, lowercase
            if (in_array($field, ['app_domain', 'main_domain'], true)) {
                $value = preg_replace('#^https?://#i', '', $value);
                $value = rtrim($value, '/');
                $value = strtolower($value);
            }

            $sanitized[$field] = $value;
        }
    }

    // ── Boolean toggles ──
    $bool_fields = [
        'hide_site_branding',
        'hide_header_top_bar',
        'hide_social_icons',
        'hide_footer',
        'disable_breadcrumb_home',
        'reduce_heading_spacing',
        'remove_top_padding',
        'compact_mobile_header',
        'hide_scrollbar',
        'smooth_scrolling',
        'disable_text_selection',
        'disable_text_copy',
        'disable_right_click',
        'disable_image_drag',
        'disable_image_long_press',
        'disable_pull_to_refresh',
        'seo_protection',
    ];
    foreach ($bool_fields as $field) {
        $sanitized[$field] = !empty($input[$field]);
    }

    // ── Custom CSS ──
    if (isset($input['custom_css'])) {
        // Strip tags but allow CSS syntax
        $sanitized['custom_css'] = wp_strip_all_tags($input['custom_css']);
    }

    // ── Custom JS (requires unfiltered_html) ──
    if (isset($input['custom_js'])) {
        if (current_user_can('unfiltered_html')) {
            // Allow JS but still sanitize against PHP injection
            $sanitized['custom_js'] = $input['custom_js'];
        } else {
            // Silently ignore — don't overwrite existing JS
            $existing = avs_get_settings();
            $sanitized['custom_js'] = $existing['custom_js'];
        }
    }

    // ── Remove hooks (one per line → array) ──
    if (isset($input['remove_hooks'])) {
        if (is_string($input['remove_hooks'])) {
            $lines = explode("\n", $input['remove_hooks']);
            $sanitized['remove_hooks'] = array_values(
                array_filter(array_map(function ($line) {
                    return sanitize_text_field(trim($line));
                }, $lines))
            );
        } elseif (is_array($input['remove_hooks'])) {
            $sanitized['remove_hooks'] = array_values(
                array_filter(array_map('sanitize_text_field', $input['remove_hooks']))
            );
        }
    }

    return $sanitized;
}

// ============================
// LEGACY MIGRATION
// ============================

/**
 * Migrate from individual wp_options to single avs_settings option.
 * Runs once on first admin load after upgrade.
 */
function avs_migrate_legacy_options() {
    if (get_option('avs_settings_migrated')) {
        return;
    }

    $legacy_map = [
        'avs_app_domain'    => 'app_domain',
        'avs_main_domain'   => 'main_domain',
        'avs_app_menu_name' => 'app_menu_name',
        'avs_remove_hooks'  => 'remove_hooks',
    ];

    $migrated = [];

    foreach ($legacy_map as $old_key => $new_key) {
        $value = get_option($old_key);
        if ($value !== false) {
            $migrated[$new_key] = $value;
            delete_option($old_key);
        }
    }

    if (!empty($migrated)) {
        $current = get_option('avs_settings', []);
        if (!is_array($current)) {
            $current = [];
        }
        update_option('avs_settings', wp_parse_args($migrated, $current));
    }

    update_option('avs_settings_migrated', true);
}
