<?php
if (!defined('ABSPATH')) exit;

/**
 * App View System — Admin Settings Page
 *
 * Registers the top-level admin menu, enqueues admin assets,
 * and renders the full SaaS-style settings UI.
 */

// ============================
// REGISTER ADMIN MENU
// ============================

add_action('admin_menu', 'avs_register_admin_menu');

function avs_register_admin_menu() {
    add_menu_page(
        __('App View System', 'app-view-system'),
        __('App View System', 'app-view-system'),
        'manage_options',
        'app-view-system',
        'avs_render_admin_page',
        'dashicons-smartphone',
        80
    );
}

// ============================
// PLUGIN ACTION LINKS
// ============================

add_filter('plugin_action_links_' . AVS_PLUGIN_BASENAME, 'avs_add_settings_link');

function avs_add_settings_link($links) {
    $url  = admin_url('admin.php?page=app-view-system');
    $link = '<a href="' . esc_url($url) . '">' . __('Settings', 'app-view-system') . '</a>';
    array_unshift($links, $link);
    return $links;
}

// ============================
// ENQUEUE ADMIN ASSETS
// ============================

add_action('admin_enqueue_scripts', 'avs_enqueue_admin_assets');

function avs_enqueue_admin_assets($hook) {
    // Only load on our page
    if ('toplevel_page_app-view-system' !== $hook) {
        return;
    }

    // Google Fonts: Inter — sharp, modern UI font
    wp_enqueue_style(
        'avs-google-fonts',
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
        [],
        null
    );

    // Admin CSS
    wp_enqueue_style(
        'avs-admin-css',
        AVS_PLUGIN_URL . 'assets/css/admin.css',
        ['avs-google-fonts'],
        AVS_VERSION
    );

    // CodeMirror for CSS
    $css_editor_settings = wp_enqueue_code_editor(['type' => 'text/css']);

    // CodeMirror for JS (capability-gated)
    $js_editor_settings = false;
    if (current_user_can('unfiltered_html')) {
        $js_editor_settings = wp_enqueue_code_editor(['type' => 'application/javascript']);
    }

    // Admin JS
    wp_enqueue_script(
        'avs-admin-js',
        AVS_PLUGIN_URL . 'assets/js/admin.js',
        ['jquery', 'wp-codemirror'],
        AVS_VERSION,
        true
    );

    // Pass data to JS
    wp_localize_script('avs-admin-js', 'avsAdmin', [
        'ajaxUrl'           => admin_url('admin-ajax.php'),
        'nonce'             => wp_create_nonce('avs_admin_nonce'),
        'cssEditorSettings' => $css_editor_settings,
        'jsEditorSettings'  => $js_editor_settings,
        'canEditJS'         => current_user_can('unfiltered_html'),
        'version'           => AVS_VERSION,
    ]);
}

// ============================
// RENDER ADMIN PAGE
// ============================

function avs_render_admin_page() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions.', 'app-view-system'));
    }

    $settings        = avs_get_settings();
    $auto_main       = wp_parse_url(home_url(), PHP_URL_HOST);
    $is_configured   = !empty($settings['app_domain']);

    // Auto-fill main domain
    if (empty($settings['main_domain'])) {
        $settings['main_domain'] = $auto_main;
    }

    ?>
    <div id="avs-admin-app">

        <!-- ══════════════════════════════════════════
             HEADER
             ══════════════════════════════════════════ -->
        <div class="avs-header">
            <div class="avs-header-inner">
                <div class="avs-header-left">
                    <div class="avs-header-icon-wrap">
                        <span class="dashicons dashicons-smartphone"></span>
                    </div>
                    <div class="avs-header-text">
                        <h1 class="avs-header-title"><?php esc_html_e('App View System', 'app-view-system'); ?></h1>
                        <span class="avs-header-badge">v<?php echo esc_html(AVS_VERSION); ?></span>
                    </div>
                </div>
                <div class="avs-header-right">
                    <span class="avs-status-dot <?php echo $is_configured ? 'avs-dot-active' : 'avs-dot-inactive'; ?>" id="avs-connection-dot"></span>
                    <span class="avs-status-text" id="avs-connection-text">
                        <?php echo $is_configured ? esc_html__('Configured', 'app-view-system') : esc_html__('Not Configured', 'app-view-system'); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════
             HORIZONTAL TABS (Sticky)
             ══════════════════════════════════════════ -->
        <div class="avs-tabs-bar" id="avs-tabs-bar">
            <div class="avs-tabs-inner">
                <button type="button" class="avs-tab avs-tab-active" data-tab="connection">
                    <span class="dashicons dashicons-admin-links"></span>
                    <span class="avs-tab-label"><?php esc_html_e('Connection', 'app-view-system'); ?></span>
                </button>
                <button type="button" class="avs-tab" data-tab="appearance">
                    <span class="dashicons dashicons-art"></span>
                    <span class="avs-tab-label"><?php esc_html_e('Appearance', 'app-view-system'); ?></span>
                </button>
                <button type="button" class="avs-tab" data-tab="custom-code">
                    <span class="dashicons dashicons-editor-code"></span>
                    <span class="avs-tab-label"><?php esc_html_e('Custom Code', 'app-view-system'); ?></span>
                </button>
                <button type="button" class="avs-tab" data-tab="advanced">
                    <span class="dashicons dashicons-admin-generic"></span>
                    <span class="avs-tab-label"><?php esc_html_e('Advanced', 'app-view-system'); ?></span>
                </button>
            </div>
        </div>

        <!-- ══════════════════════════════════════════
             CONTENT PANELS
             ══════════════════════════════════════════ -->
        <div class="avs-content">

            <!-- ─── CONNECTION TAB ─── -->
            <div class="avs-panel avs-panel-active" id="avs-panel-connection">
                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Domain Configuration', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Configure the domains for your app view and main website.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body">
                        <div class="avs-field">
                            <label for="avs-app-domain"><?php esc_html_e('App View URL', 'app-view-system'); ?></label>
                            <div class="avs-input-group">
                                <span class="avs-input-prefix">https://</span>
                                <input type="text"
                                       id="avs-app-domain"
                                       name="app_domain"
                                       value="<?php echo esc_attr($settings['app_domain']); ?>"
                                       placeholder="app.yourdomain.com"
                                       autocomplete="off" />
                            </div>
                            <p class="avs-field-hint"><?php esc_html_e('Enter the domain or subdomain used inside your mobile app WebView (without https://).', 'app-view-system'); ?></p>
                        </div>

                        <div class="avs-field">
                            <label for="avs-main-domain"><?php esc_html_e('Main Domain', 'app-view-system'); ?></label>
                            <div class="avs-input-group">
                                <span class="avs-input-prefix">https://</span>
                                <input type="text"
                                       id="avs-main-domain"
                                       name="main_domain"
                                       value="<?php echo esc_attr($settings['main_domain']); ?>"
                                       placeholder="<?php echo esc_attr($auto_main); ?>"
                                       autocomplete="off" />
                            </div>
                            <p class="avs-field-hint"><?php esc_html_e('Your primary website domain. Auto-detected from WordPress settings. Change only if needed.', 'app-view-system'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Test Connection', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Verify that your app domain is properly configured and accessible.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body">
                        <button type="button" class="avs-btn avs-btn-outline" id="avs-test-connection">
                            <span class="dashicons dashicons-update-alt"></span>
                            <span class="avs-btn-text"><?php esc_html_e('Test Connection', 'app-view-system'); ?></span>
                            <span class="avs-btn-spinner" style="display:none;"></span>
                        </button>
                        <div class="avs-test-result" id="avs-test-result" style="display:none;"></div>
                    </div>
                </div>
            </div>

            <!-- ─── APPEARANCE TAB ─── -->
            <div class="avs-panel" id="avs-panel-appearance">

                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Layout & Visibility', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Control which elements are visible in the app view.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body avs-toggles-group">
                        <?php
                        avs_render_toggle('hide_site_branding', $settings,
                            __('Hide Site Branding / Logo', 'app-view-system'),
                            __('Hides the site logo, title, and description from the header.', 'app-view-system')
                        );
                        avs_render_toggle('hide_header_top_bar', $settings,
                            __('Hide Header Top Bar', 'app-view-system'),
                            __('Removes the top header bar (announcement bar, contacts, etc.).', 'app-view-system')
                        );
                        avs_render_toggle('hide_social_icons', $settings,
                            __('Hide Social Icons', 'app-view-system'),
                            __('Hides all social media icon blocks across the site.', 'app-view-system')
                        );
                        avs_render_toggle('hide_footer', $settings,
                            __('Hide Footer', 'app-view-system'),
                            __('Completely hides the entire footer area including widgets.', 'app-view-system')
                        );
                        avs_render_toggle('disable_breadcrumb_home', $settings,
                            __('Disable Breadcrumb Home Link', 'app-view-system'),
                            __('Makes the "Home" link in breadcrumbs unclickable while keeping text visible.', 'app-view-system')
                        );
                        avs_render_toggle('reduce_heading_spacing', $settings,
                            __('Reduce Heading Spacing', 'app-view-system'),
                            __('Removes extra bottom margin from headings (h1–h6) inside content areas.', 'app-view-system')
                        );
                        avs_render_toggle('remove_top_padding', $settings,
                            __('Remove Top Padding', 'app-view-system'),
                            __('Removes upper padding/spacing above the main content area.', 'app-view-system')
                        );
                        avs_render_toggle('compact_mobile_header', $settings,
                            __('Compact Mobile Header', 'app-view-system'),
                            __('Reduces header height on mobile devices (≤ 1024px) for a cleaner app look.', 'app-view-system')
                        );
                        avs_render_toggle('hide_scrollbar', $settings,
                            __('Hide Scrollbar', 'app-view-system'),
                            __('Hides the browser scrollbar for a native app-like interface.', 'app-view-system')
                        );
                        avs_render_toggle('smooth_scrolling', $settings,
                            __('Smooth Scrolling', 'app-view-system'),
                            __('Enables smooth scroll animation when navigating within the page.', 'app-view-system')
                        );
                        ?>
                    </div>
                </div>

                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Interaction Controls', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Control user interactions to create a native app-like experience.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body avs-toggles-group">
                        <?php
                        avs_render_toggle('disable_text_selection', $settings,
                            __('Disable Text Selection', 'app-view-system'),
                            __('Prevents users from selecting and highlighting text on the page.', 'app-view-system')
                        );
                        avs_render_toggle('disable_text_copy', $settings,
                            __('Disable Copy & Cut', 'app-view-system'),
                            __('Blocks Ctrl+C / Cmd+C and Ctrl+X / Cmd+X keyboard shortcuts.', 'app-view-system')
                        );
                        avs_render_toggle('disable_right_click', $settings,
                            __('Disable Right-Click Menu', 'app-view-system'),
                            __('Prevents the browser context menu on right-click or long-press.', 'app-view-system')
                        );
                        avs_render_toggle('disable_image_drag', $settings,
                            __('Disable Image Dragging', 'app-view-system'),
                            __('Prevents users from dragging images out of the page.', 'app-view-system')
                        );
                        avs_render_toggle('disable_image_long_press', $settings,
                            __('Disable Image Save (Long Press)', 'app-view-system'),
                            __('Prevents the "Save Image" popup on long-press in mobile browsers.', 'app-view-system')
                        );
                        avs_render_toggle('disable_pull_to_refresh', $settings,
                            __('Disable Pull-to-Refresh', 'app-view-system'),
                            __('Prevents the pull-to-refresh gesture from reloading the page in the WebView.', 'app-view-system')
                        );
                        ?>
                    </div>
                </div>

                <div class="avs-card avs-card-notice">
                    <span class="dashicons dashicons-info-outline"></span>
                    <div class="avs-notice-text">
                        <strong><?php esc_html_e('Theme Compatibility', 'app-view-system'); ?></strong>
                        <p><?php esc_html_e('These toggles use universal CSS selectors that work with most WordPress themes including Blocksy, Astra, GeneratePress, OceanWP, and more. If a toggle does not produce the expected result with your theme, use the Custom Code tab to add theme-specific CSS or JavaScript.', 'app-view-system'); ?></p>
                    </div>
                </div>
            </div>

            <!-- ─── CUSTOM CODE TAB ─── -->
            <div class="avs-panel" id="avs-panel-custom-code">

                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Custom CSS', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Add custom CSS that will only load in the app view. Use this for theme-specific visual tweaks.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body avs-code-wrap">
                        <textarea id="avs-custom-css"
                                  name="custom_css"
                                  class="avs-code-editor"
                                  rows="12"><?php echo esc_textarea($settings['custom_css']); ?></textarea>
                    </div>
                </div>

                <?php if (current_user_can('unfiltered_html')) : ?>
                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Custom JavaScript', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Add custom JavaScript that will only run in the app view. Executes after DOMContentLoaded.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body avs-code-wrap">
                        <textarea id="avs-custom-js"
                                  name="custom_js"
                                  class="avs-code-editor"
                                  rows="12"><?php echo esc_textarea($settings['custom_js']); ?></textarea>
                    </div>
                </div>
                <?php else : ?>
                <div class="avs-card avs-card-notice avs-card-notice-locked">
                    <span class="dashicons dashicons-lock"></span>
                    <div class="avs-notice-text">
                        <strong><?php esc_html_e('Custom JavaScript — Restricted', 'app-view-system'); ?></strong>
                        <p><?php esc_html_e('Only administrators with the unfiltered_html capability can edit custom JavaScript. This is a WordPress security restriction.', 'app-view-system'); ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- ─── ADVANCED TAB ─── -->
            <div class="avs-panel" id="avs-panel-advanced">

                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Menu Configuration', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Configure which WordPress navigation menu to display in the app view.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body">
                        <?php $menus = wp_get_nav_menus(); ?>
                        <div class="avs-field">
                            <label for="avs-app-menu-name"><?php esc_html_e('App Menu Name', 'app-view-system'); ?></label>
                            <div class="avs-select-wrap">
                                <select id="avs-app-menu-name" name="app_menu_name">
                                    <option value=""><?php esc_html_e('&mdash; Default Theme Menu &mdash;', 'app-view-system'); ?></option>
                                    <?php foreach ($menus as $menu) : ?>
                                        <option value="<?php echo esc_attr($menu->slug); ?>" <?php selected($settings['app_menu_name'], $menu->slug); ?>>
                                            <?php echo esc_html($menu->name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <p class="avs-field-hint"><?php esc_html_e('Select the WordPress menu to use in the app view. Choose "Default Theme Menu" to keep your current theme\'s menu.', 'app-view-system'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('Remove Hooks', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Remove specific wp_head actions in the app view (e.g., analytics, chat widgets).', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body">
                        <div class="avs-field">
                            <label for="avs-remove-hooks"><?php esc_html_e('Hook Function Names', 'app-view-system'); ?></label>
                            <textarea id="avs-remove-hooks"
                                      name="remove_hooks"
                                      rows="4"
                                      placeholder="add_tawkto_chat_to_header&#10;add_microsoft_clarity_to_header"><?php
                                echo esc_textarea(implode("\n", (array) $settings['remove_hooks']));
                            ?></textarea>
                            <p class="avs-field-hint"><?php esc_html_e('Enter one function name per line. These will be removed from wp_head when the site is loaded in the app view.', 'app-view-system'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="avs-card">
                    <div class="avs-card-header">
                        <h2><?php esc_html_e('SEO Protection', 'app-view-system'); ?></h2>
                        <p><?php esc_html_e('Prevent search engines from indexing the app view domain.', 'app-view-system'); ?></p>
                    </div>
                    <div class="avs-card-body avs-toggles-group">
                        <?php
                        avs_render_toggle('seo_protection', $settings,
                            __('Enable SEO Protection', 'app-view-system'),
                            __('Adds noindex/nofollow meta tags, X-Robots-Tag headers, disables sitemaps, and rewrites canonical URLs to point to the main domain. Highly recommended.', 'app-view-system')
                        );
                        ?>
                    </div>
                </div>
            </div>

        </div><!-- .avs-content -->

        <!-- ══════════════════════════════════════════
             STICKY SAVE BAR
             ══════════════════════════════════════════ -->
        <div class="avs-save-bar" id="avs-save-bar">
            <div class="avs-save-inner">
                <span class="avs-save-status" id="avs-save-status"></span>
                <button type="button" class="avs-btn avs-btn-primary" id="avs-save-btn">
                    <span class="avs-btn-text"><?php esc_html_e('Save Settings', 'app-view-system'); ?></span>
                    <span class="avs-btn-spinner" style="display:none;"></span>
                </button>
            </div>
        </div>

        <!-- Toast Container -->
        <div id="avs-toast-container"></div>

    </div><!-- #avs-admin-app -->
    <?php
}

// ============================
// TOGGLE SWITCH RENDERER
// ============================

function avs_render_toggle($key, $settings, $label, $description) {
    $checked = !empty($settings[$key]);
    ?>
    <div class="avs-toggle-row">
        <div class="avs-toggle-info">
            <span class="avs-toggle-label"><?php echo esc_html($label); ?></span>
            <span class="avs-toggle-desc"><?php echo esc_html($description); ?></span>
        </div>
        <label class="avs-switch" for="avs-toggle-<?php echo esc_attr($key); ?>">
            <input type="checkbox"
                   id="avs-toggle-<?php echo esc_attr($key); ?>"
                   name="<?php echo esc_attr($key); ?>"
                   <?php checked($checked); ?> />
            <span class="avs-switch-slider"></span>
        </label>
    </div>
    <?php
}
