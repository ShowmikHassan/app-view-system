<?php
if (!defined('ABSPATH')) exit;

/**
 * App View System — Detection & SEO Protection
 *
 * Core detection uses avs_get_setting() from settings-helpers.php.
 * SEO filters only fire when 'seo_protection' toggle is enabled.
 */

// ============================
// DOMAIN HELPERS
// ============================

/**
 * Get the app domain from settings.
 */
function avs_get_app_domain() {
    $domain = avs_get_setting('app_domain', '');
    return strtolower(trim($domain));
}

/**
 * Get the main domain from settings, with home_url() fallback.
 */
function avs_get_main_domain() {
    $domain = avs_get_setting('main_domain', '');

    if (empty($domain)) {
        $domain = wp_parse_url(home_url(), PHP_URL_HOST);
    }

    return strtolower(trim($domain));
}

// ============================
// APP VIEW DETECTION
// ============================

/**
 * Returns true when the request is from the app domain.
 */
function avs_is_app_view() {
    $app_domain = avs_get_app_domain();

    if (empty($app_domain)) {
        return false;
    }

    if (empty($_SERVER['HTTP_HOST'])) {
        return false;
    }

    $host = strtolower($_SERVER['HTTP_HOST']);

    return $host === $app_domain;
}

// ==============================================================
// SEO PROTECTION
// All callbacks check the seo_protection toggle before acting.
// ==============================================================

/**
 * Helper: Rewrite app domain → main domain in URLs.
 * Only rewrites when SEO protection is enabled.
 */
function avs_rewrite_to_main_domain($url, $unused = null) {
    if (!avs_get_setting('seo_protection', true)) {
        return $url;
    }

    $app_domain  = avs_get_app_domain();
    $main_domain = avs_get_main_domain();

    if (empty($app_domain) || empty($main_domain) || empty($url)) {
        return $url;
    }

    if (strpos($url, $app_domain) !== false) {
        $url = str_replace($app_domain, $main_domain, $url);
    }

    return $url;
}

// ---- 1. CANONICAL URL FIXES ----
add_filter('get_canonical_url', 'avs_rewrite_to_main_domain', 999, 2);
add_filter('wpseo_canonical', 'avs_rewrite_to_main_domain', 999);
add_filter('rank_math/frontend/canonical', 'avs_rewrite_to_main_domain', 999);
add_filter('aioseo_canonical_url', 'avs_rewrite_to_main_domain', 999);
add_filter('seopress_titles_canonical', 'avs_rewrite_to_main_domain', 999);

// ---- 2. OPEN GRAPH URL FIXES ----
add_filter('wpseo_opengraph_url', 'avs_rewrite_to_main_domain', 999);
add_filter('rank_math/opengraph/url', 'avs_rewrite_to_main_domain', 999);

// ---- 3. NOINDEX / NOFOLLOW ON APP DOMAIN ----
add_filter('wp_robots', 'avs_set_noindex_on_app_view', 999);
function avs_set_noindex_on_app_view($robots) {
    if (avs_is_app_view() && avs_get_setting('seo_protection', true)) {
        return [
            'noindex'  => true,
            'nofollow' => true,
        ];
    }
    return $robots;
}

add_filter('wpseo_robots', 'avs_yoast_noindex_on_app_view', 999);
function avs_yoast_noindex_on_app_view($robots) {
    if (avs_is_app_view() && avs_get_setting('seo_protection', true)) {
        return 'noindex, nofollow';
    }
    return $robots;
}

add_filter('rank_math/frontend/robots', 'avs_rankmath_noindex_on_app_view', 999);
function avs_rankmath_noindex_on_app_view($robots) {
    if (avs_is_app_view() && avs_get_setting('seo_protection', true)) {
        return ['noindex' => 'noindex', 'nofollow' => 'nofollow'];
    }
    return $robots;
}

// ---- 4. HTTP HEADER: X-Robots-Tag ----
add_action('send_headers', 'avs_send_noindex_header');
function avs_send_noindex_header() {
    if (avs_is_app_view() && avs_get_setting('seo_protection', true)) {
        header('X-Robots-Tag: noindex, nofollow', true);
    }
}

// ---- 5. DISABLE SITEMAPS ON APP DOMAIN ----
add_filter('wp_sitemaps_enabled', 'avs_disable_sitemaps_on_app_view');
function avs_disable_sitemaps_on_app_view($is_enabled) {
    if (avs_is_app_view() && avs_get_setting('seo_protection', true)) {
        return false;
    }
    return $is_enabled;
}

add_filter('wpseo_enable_xml_sitemap_transient_caching', 'avs_disable_yoast_sitemap_on_app_view');
add_filter('wpseo_sitemap_index', 'avs_disable_yoast_sitemap_content_on_app_view');

function avs_disable_yoast_sitemap_on_app_view($value) {
    if (avs_is_app_view() && avs_get_setting('seo_protection', true)) {
        return false;
    }
    return $value;
}

function avs_disable_yoast_sitemap_content_on_app_view($sitemap_index) {
    if (avs_is_app_view() && avs_get_setting('seo_protection', true)) {
        return '';
    }
    return $sitemap_index;
}

// ---- 6. FIX JSON-LD / SCHEMA.ORG URLs ----
add_filter('wpseo_schema_webpage', 'avs_fix_schema_urls', 999);
add_filter('wpseo_schema_website', 'avs_fix_schema_urls', 999);
add_filter('wpseo_schema_organization', 'avs_fix_schema_urls', 999);

function avs_fix_schema_urls($data) {
    if (!avs_get_setting('seo_protection', true)) {
        return $data;
    }

    $app_domain  = avs_get_app_domain();
    $main_domain = avs_get_main_domain();

    if (!is_array($data) || empty($app_domain) || empty($main_domain)) {
        return $data;
    }

    array_walk_recursive($data, function (&$value) use ($app_domain, $main_domain) {
        if (is_string($value) && strpos($value, $app_domain) !== false) {
            $value = str_replace($app_domain, $main_domain, $value);
        }
    });

    return $data;
}

// ---- 7. FIX RSS FEED & SHORTLINK URLs ----
add_filter('feed_link', 'avs_rewrite_to_main_domain', 999);
add_filter('self_link', 'avs_rewrite_to_main_domain', 999);
add_filter('get_shortlink', 'avs_rewrite_to_main_domain', 999);

// ---- 8. PREVENT WP REDIRECT LOOPS ----
add_filter('redirect_canonical', 'avs_prevent_app_domain_redirect', 999);
function avs_prevent_app_domain_redirect($redirect_url) {
    if (avs_is_app_view()) {
        return false;
    }
    return $redirect_url;
}
