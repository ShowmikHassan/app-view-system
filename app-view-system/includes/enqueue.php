<?php
if (!defined('ABSPATH')) exit;

// ============================
// ENQUEUE APP VIEW ASSETS
// ============================

/**
 * Frontend asset enqueue is now handled dynamically:
 *
 *   CSS → includes/frontend/dynamic-styles.php  (inline <style> in wp_head)
 *   JS  → includes/frontend/dynamic-styles.php  (inline <script> in wp_footer)
 *
 * All CSS rules and JS behaviors are generated from admin toggle settings
 * and custom code editors. The static app-view.css and app-view.js files
 * are kept as empty templates but are NOT enqueued.
 *
 * If you need to enqueue additional static assets in the future,
 * use this file and the hook below.
 */

add_action('wp_enqueue_scripts', function () {
    if (!avs_is_app_view()) return;

    // Reserved for future static asset enqueue.
    // Dynamic CSS/JS is handled by avs_output_dynamic_styles()
    // and avs_output_dynamic_scripts() in dynamic-styles.php.

}, 20);
