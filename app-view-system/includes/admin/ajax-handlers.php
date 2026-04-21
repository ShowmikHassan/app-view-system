<?php
if (!defined('ABSPATH')) exit;

/**
 * App View System — AJAX Handlers
 *
 * Handles three endpoints:
 *   1. avs_save_settings    — persist admin settings
 *   2. avs_test_connection   — validate app domain connectivity (cryptographic)
 *   3. avs_verify_site       — lightweight token endpoint for cross-domain verification
 */

// ============================
// SAVE SETTINGS
// ============================

add_action('wp_ajax_avs_save_settings', 'avs_ajax_save_settings');

function avs_ajax_save_settings() {
    // Capability check
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permission denied.'], 403);
    }

    // Nonce verification
    check_ajax_referer('avs_admin_nonce', 'nonce');

    // Parse input — accepts JSON string or array
    $raw = isset($_POST['settings']) ? $_POST['settings'] : '{}';

    if (is_string($raw)) {
        $raw = json_decode(stripslashes($raw), true);
    }

    if (!is_array($raw)) {
        wp_send_json_error(['message' => 'Invalid settings data.']);
        return;
    }

    // Sanitize & save
    $sanitized = avs_sanitize_settings($raw);
    update_option('avs_settings', $sanitized);

    wp_send_json_success(['message' => 'Settings saved successfully.']);
}

// ================================================
// SITE VERIFICATION ENDPOINT
// ================================================
// Lightweight endpoint that returns a cryptographic token unique
// to this WordPress installation. Called by the Test Connection
// feature on the app domain to prove it's the SAME site.

add_action('wp_ajax_avs_verify_site', 'avs_verify_site_endpoint');
add_action('wp_ajax_nopriv_avs_verify_site', 'avs_verify_site_endpoint');

function avs_verify_site_endpoint() {
    // No capability check — this must be reachable from server-side
    // wp_remote_get() which doesn't carry auth cookies.
    // Security: the token is a one-way hash — it proves identity
    // but reveals nothing sensitive.

    wp_send_json_success([
        'token'   => avs_generate_verify_token(),
        'site'    => get_bloginfo('name'),
        'home'    => home_url(),
        'plugin'  => 'app-view-system',
        'version' => AVS_VERSION,
    ]);
}

/**
 * Generate a unique verification token for this WordPress installation.
 * Uses wp_salt() so it's unique per site and unpredictable.
 * Note: home_url() is intentionally omitted because alias domains may dynamically change it.
 */
function avs_generate_verify_token() {
    return hash('sha256', 'avs_verify_' . wp_salt('auth'));
}

// ============================
// TEST CONNECTION
// ============================

add_action('wp_ajax_avs_test_connection', 'avs_ajax_test_connection');

function avs_ajax_test_connection() {
    // Capability check
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permission denied.'], 403);
    }

    // Nonce verification
    check_ajax_referer('avs_admin_nonce', 'nonce');

    $domain = isset($_POST['domain']) ? sanitize_text_field($_POST['domain']) : '';

    if (empty($domain)) {
        wp_send_json_success([
            'status'  => 'error',
            'title'   => 'No Domain Entered',
            'message' => 'Please enter your app view domain in the field above before testing.',
        ]);
        return;
    }

    // Clean domain input
    $domain = preg_replace('#^https?://#i', '', $domain);
    $domain = rtrim($domain, '/');
    $domain = strtolower($domain);

    // Validate domain format
    if (!preg_match('/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)*\.[a-z]{2,}$/', $domain)) {
        wp_send_json_success([
            'status'  => 'error',
            'title'   => 'Invalid Domain Format',
            'message' => 'The domain format appears invalid. Please enter a valid domain like app.example.com.',
        ]);
        return;
    }

    // Check if domain is same as main domain
    $main_domain = avs_get_main_domain();
    if ($domain === $main_domain) {
        wp_send_json_success([
            'status'  => 'warning',
            'title'   => 'Same as Main Domain',
            'message' => 'The app domain should be different from your main domain "' . esc_html($main_domain) . '". Use a subdomain like app.' . esc_html($main_domain) . ' instead.',
        ]);
        return;
    }

    // ──────────────────────────────
    // STEP 1: Basic HTTP reachability
    // ──────────────────────────────
    $url = 'https://' . $domain;

    $response = wp_remote_get($url, [
        'timeout'     => 15,
        'sslverify'   => false, // Allow self-signed certs on subdomains
        'user-agent'  => 'AppViewSystem/' . AVS_VERSION . ' (Connection Test)',
        'redirection' => 3,
    ]);

    // Failed to connect at all
    if (is_wp_error($response)) {
        $error_message = $response->get_error_message();

        if (strpos($error_message, 'resolve host') !== false || strpos($error_message, 'Could not resolve') !== false) {
            wp_send_json_success([
                'status'  => 'error',
                'title'   => 'DNS Resolution Failed',
                'message' => 'The domain "' . esc_html($domain) . '" could not be resolved. Please verify your DNS settings and ensure the domain or subdomain is properly configured with your hosting provider.',
            ]);
        } elseif (strpos($error_message, 'timed out') !== false || strpos($error_message, 'Connection timed out') !== false) {
            wp_send_json_success([
                'status'  => 'error',
                'title'   => 'Connection Timed Out',
                'message' => 'The connection to "' . esc_html($domain) . '" timed out after 15 seconds. The server may be unreachable or the domain is not configured correctly.',
            ]);
        } else {
            wp_send_json_success([
                'status'  => 'error',
                'title'   => 'Connection Failed',
                'message' => 'Could not connect to "' . esc_html($domain) . '": ' . esc_html($error_message),
            ]);
        }
        return;
    }

    $code = wp_remote_retrieve_response_code($response);

    // Non-200 response
    if ($code !== 200) {
        wp_send_json_success([
            'status'  => 'warning',
            'title'   => 'Unexpected Response (HTTP ' . intval($code) . ')',
            'message' => 'The domain "' . esc_html($domain) . '" is reachable but returned HTTP ' . intval($code) . '. This may indicate a redirect, access restriction, or server misconfiguration.',
        ]);
        return;
    }

    // ──────────────────────────────
    // STEP 2: Cryptographic site verification
    // Call admin-ajax.php on the app domain to get the unique token.
    // If the token matches ours, it's 100% the same WordPress site.
    // ──────────────────────────────
    $verify_url = 'https://' . $domain . '/wp-admin/admin-ajax.php?action=avs_verify_site';

    $verify_response = wp_remote_get($verify_url, [
        'timeout'     => 10,
        'sslverify'   => false,
        'user-agent'  => 'AppViewSystem/' . AVS_VERSION . ' (Site Verify)',
        'redirection' => 3,
    ]);

    // Could not reach admin-ajax.php
    if (is_wp_error($verify_response)) {
        // Fall back to basic WordPress detection on the main response
        $body = wp_remote_retrieve_body($response);
        $is_wordpress = strpos($body, 'wp-content') !== false || strpos($body, 'wp-includes') !== false;

        if ($is_wordpress) {
            wp_send_json_success([
                'status'  => 'warning',
                'title'   => 'WordPress Detected, Plugin Not Verified',
                'message' => 'The domain "' . esc_html($domain) . '" appears to be a WordPress site, but the App View System plugin verification endpoint could not be reached. Ensure the plugin is active on this domain and admin-ajax.php is accessible.',
            ]);
        } else {
            wp_send_json_success([
                'status'  => 'warning',
                'title'   => 'Domain Reachable, WordPress Not Detected',
                'message' => 'The domain "' . esc_html($domain) . '" returned HTTP 200, but it does not appear to be serving a WordPress site. Ensure the domain is properly pointed to your WordPress installation.',
            ]);
        }
        return;
    }

    $verify_code = wp_remote_retrieve_response_code($verify_response);
    $verify_body = wp_remote_retrieve_body($verify_response);
    $verify_data = json_decode($verify_body, true);

    // Check for valid JSON response from our endpoint
    if ($verify_code !== 200 || !is_array($verify_data) || empty($verify_data['success'])) {
        // admin-ajax returned something unexpected
        $body = wp_remote_retrieve_body($response);
        $is_wordpress = strpos($body, 'wp-content') !== false || strpos($body, 'wp-includes') !== false;

        if ($is_wordpress) {
            wp_send_json_success([
                'status'  => 'warning',
                'title'   => 'WordPress Site, Plugin Not Active',
                'message' => 'The domain "' . esc_html($domain) . '" is serving a WordPress site, but the App View System plugin could not be verified. Make sure the same plugin is active on both domains.',
            ]);
        } else {
            wp_send_json_success([
                'status'  => 'warning',
                'title'   => 'Domain Reachable, Not WordPress',
                'message' => 'The domain "' . esc_html($domain) . '" is accessible but does not appear to be a WordPress installation with App View System active.',
            ]);
        }
        return;
    }

    // ──────────────────────────────
    // STEP 3: Token comparison — the definitive check
    // ──────────────────────────────
    $remote_token   = isset($verify_data['data']['token']) ? $verify_data['data']['token'] : '';
    $expected_token = avs_generate_verify_token();
    $remote_site    = isset($verify_data['data']['site']) ? $verify_data['data']['site'] : '';

    if ($remote_token === $expected_token) {
        // ✅ PERFECT MATCH — same WordPress installation, plugin active
        wp_send_json_success([
            'status'  => 'success',
            'title'   => 'Connection Verified',
            'message' => 'The domain "' . esc_html($domain) . '" is confirmed to be serving the same WordPress site "' . esc_html($remote_site) . '" with App View System active. Everything is configured correctly!',
        ]);
    } else {
        // Token mismatch — it's a DIFFERENT WordPress installation
        wp_send_json_success([
            'status'  => 'error',
            'title'   => 'Different WordPress Installation',
            'message' => 'The domain "' . esc_html($domain) . '" is running App View System, but it belongs to a different WordPress installation' . (!empty($remote_site) ? ' ("' . esc_html($remote_site) . '")' : '') . '. Both domains must point to the exact same WordPress installation for the plugin to work correctly.',
        ]);
    }
}
