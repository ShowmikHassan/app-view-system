<?php
if (!defined('ABSPATH')) exit;

/**
 * App View System — Dynamic Frontend Styles & Scripts
 *
 * Generates inline CSS/JS from admin toggle settings.
 * Only outputs when avs_is_app_view() returns true.
 */

// ============================
// DYNAMIC CSS OUTPUT (wp_head)
// ============================

add_action('wp_head', 'avs_output_dynamic_styles', 99);

function avs_output_dynamic_styles() {
    if (!avs_is_app_view()) {
        return;
    }

    $settings = avs_get_settings();
    $css      = '';

    // ── CSS Toggle Map ──
    // Each key corresponds to a boolean setting.
    // When enabled, the CSS rules are included.
    $css_toggles = [

        'hide_site_branding' =>
            '.site-branding,
             .custom-logo-link,
             .site-title,
             .site-description,
             .wp-block-site-title,
             .wp-block-site-logo,
             .site-logo { display: none !important; }',

        'hide_header_top_bar' =>
            '[data-row*="top"],
             .header-top,
             .top-bar,
             .header-widget-area,
             .above-header-bar,
             .ast-above-header { display: none !important; }',

        'hide_social_icons' =>
            '.ct-social-box,
             .social-icons,
             .social-links,
             .wp-block-social-links,
             .wp-social-link,
             .social-navigation { display: none !important; }',

        'hide_footer' =>
            'footer,
             .site-footer,
             #footer,
             #colophon,
             .footer-widgets,
             .footer-widget-area,
             .ast-footer-overlay { display: none !important; }',

        'disable_breadcrumb_home' =>
            '.ct-breadcrumbs .first-item a,
             .breadcrumb-trail li:first-child a,
             .woocommerce-breadcrumb a:first-child,
             .yoast-breadcrumbs a:first-of-type,
             .rank-math-breadcrumb a:first-of-type,
             nav.breadcrumbs li:first-child a {
                 pointer-events: none;
                 cursor: default;
                 text-decoration: none;
                 color: inherit;
             }',

        'reduce_heading_spacing' =>
            ':is(.is-layout-flow, .is-layout-constrained) :where(h1, h2, h3, h4, h5, h6) {
                 margin-block-end: 0 !important;
             }',

        'remove_top_padding' =>
            '[data-vertical-spacing*="top"] { padding-top: 0 !important; }
             .site-main { padding-top: 20px !important; }',

        'compact_mobile_header' =>
            '@media (max-width: 1024px) {
                 [data-header*="type-1"] .ct-header [data-row*="middle"],
                 .site-header .header-inner {
                     --height: 50px;
                     min-height: 50px;
                 }
             }',

        'disable_text_selection' =>
            'body {
                 -webkit-user-select: none;
                 -moz-user-select: none;
                 -ms-user-select: none;
                 user-select: none;
             }',

        'disable_image_long_press' =>
            'img {
                 -webkit-touch-callout: none;
                 -webkit-user-drag: none;
             }',

        'disable_pull_to_refresh' =>
            'body {
                 overscroll-behavior-y: contain;
             }',

        'hide_scrollbar' =>
            'body::-webkit-scrollbar { display: none; }
             body {
                 -ms-overflow-style: none;
                 scrollbar-width: none;
             }',

        'smooth_scrolling' =>
            'html { scroll-behavior: smooth; }',
    ];

    // Build CSS from active toggles
    foreach ($css_toggles as $key => $rules) {
        if (!empty($settings[$key])) {
            $css .= $rules . "\n";
        }
    }

    // Append admin custom CSS
    if (!empty($settings['custom_css'])) {
        $css .= "\n/* ── Custom CSS (Admin) ── */\n" . $settings['custom_css'] . "\n";
    }

    // Output
    if (!empty($css)) {
        echo "\n<style id=\"avs-dynamic-styles\">\n" . $css . "</style>\n";
    }
}

// ============================
// DYNAMIC JS OUTPUT (wp_footer)
// ============================

add_action('wp_footer', 'avs_output_dynamic_scripts', 99);

function avs_output_dynamic_scripts() {
    if (!avs_is_app_view()) {
        return;
    }

    $settings = avs_get_settings();
    $js       = [];

    // ── JS Toggle Behaviors ──

    if (!empty($settings['disable_text_copy'])) {
        $js[] = "document.addEventListener('copy', function(e) { e.preventDefault(); });";
        $js[] = "document.addEventListener('cut', function(e) { e.preventDefault(); });";
    }

    if (!empty($settings['disable_right_click'])) {
        $js[] = "document.addEventListener('contextmenu', function(e) { e.preventDefault(); });";
    }

    if (!empty($settings['disable_image_drag'])) {
        $js[] = "document.querySelectorAll('img').forEach(function(img) {";
        $js[] = "    img.setAttribute('draggable', 'false');";
        $js[] = "});";
        $js[] = "document.addEventListener('dragstart', function(e) {";
        $js[] = "    if (e.target.tagName === 'IMG') { e.preventDefault(); }";
        $js[] = "});";
    }

    // Append admin custom JS
    if (!empty($settings['custom_js'])) {
        $js[] = "\n// ── Custom JavaScript (Admin) ──\n" . $settings['custom_js'];
    }

    // Output
    if (!empty($js)) {
        echo "\n<script id=\"avs-dynamic-scripts\">\n";
        echo "document.addEventListener('DOMContentLoaded', function() {\n";
        echo implode("\n", $js);
        echo "\n});\n";
        echo "</script>\n";
    }
}
