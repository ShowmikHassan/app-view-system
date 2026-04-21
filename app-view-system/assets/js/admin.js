/**
 * App View System — Admin Dashboard JavaScript
 *
 * Handles: tab switching, AJAX save/test connection,
 * CodeMirror initialization, toast notifications,
 * dirty state tracking.
 */

(function ($) {
    'use strict';

    // ================================================================
    // VARIABLES
    // ================================================================

    var cssEditor = null;
    var jsEditor  = null;
    var isDirty   = false;

    // ================================================================
    // INITIALIZATION
    // ================================================================

    $(document).ready(function () {
        initTabs();
        initCodeEditors();
        initSaveButton();
        initTestConnection();
        initDirtyTracking();
    });

    // ================================================================
    // TAB SWITCHING
    // ================================================================

    function initTabs() {
        $('#avs-admin-app').on('click', '.avs-tab', function (e) {
            e.preventDefault();
            var tab = $(this).data('tab');
            switchTab(tab);
        });
    }

    function switchTab(tabName) {
        // Update tab buttons
        $('#avs-admin-app .avs-tab').removeClass('avs-tab-active');
        $('#avs-admin-app .avs-tab[data-tab="' + tabName + '"]').addClass('avs-tab-active');

        // Update panels
        $('#avs-admin-app .avs-panel').removeClass('avs-panel-active');
        $('#avs-panel-' + tabName).addClass('avs-panel-active');

        // Refresh CodeMirror editors when switching to custom-code tab
        // (CodeMirror needs a refresh after becoming visible)
        if (tabName === 'custom-code') {
            setTimeout(function () {
                if (cssEditor && cssEditor.codemirror) {
                    cssEditor.codemirror.refresh();
                }
                if (jsEditor && jsEditor.codemirror) {
                    jsEditor.codemirror.refresh();
                }
            }, 50);
        }
    }

    // ================================================================
    // CODE EDITORS (CodeMirror)
    // ================================================================

    function initCodeEditors() {
        // CSS Editor
        if (avsAdmin.cssEditorSettings && typeof wp !== 'undefined' && wp.codeEditor) {
            var $cssTextarea = $('#avs-custom-css');
            if ($cssTextarea.length) {
                cssEditor = wp.codeEditor.initialize($cssTextarea, avsAdmin.cssEditorSettings);

                // Track changes from CodeMirror
                if (cssEditor && cssEditor.codemirror) {
                    cssEditor.codemirror.on('change', function () {
                        markDirty();
                    });
                }
            }
        }

        // JS Editor (only if user has capability)
        if (avsAdmin.canEditJS && avsAdmin.jsEditorSettings && typeof wp !== 'undefined' && wp.codeEditor) {
            var $jsTextarea = $('#avs-custom-js');
            if ($jsTextarea.length) {
                jsEditor = wp.codeEditor.initialize($jsTextarea, avsAdmin.jsEditorSettings);

                if (jsEditor && jsEditor.codemirror) {
                    jsEditor.codemirror.on('change', function () {
                        markDirty();
                    });
                }
            }
        }
    }

    // ================================================================
    // COLLECT SETTINGS
    // ================================================================

    function collectSettings() {
        var settings = {};

        // Text inputs and selects
        $('#avs-admin-app input[type="text"], #avs-admin-app select').each(function () {
            if (this.name) {
                settings[this.name] = this.value;
            }
        });

        // Checkboxes (toggle switches)
        $('#avs-admin-app input[type="checkbox"]').each(function () {
            if (this.name) {
                settings[this.name] = this.checked ? '1' : '';
            }
        });

        // Remove hooks textarea
        var $hooks = $('#avs-remove-hooks');
        if ($hooks.length) {
            settings.remove_hooks = $hooks.val();
        }

        // CodeMirror: Custom CSS
        if (cssEditor && cssEditor.codemirror) {
            settings.custom_css = cssEditor.codemirror.getValue();
        } else {
            var $cssTA = $('#avs-custom-css');
            if ($cssTA.length) {
                settings.custom_css = $cssTA.val();
            }
        }

        // CodeMirror: Custom JS
        if (jsEditor && jsEditor.codemirror) {
            settings.custom_js = jsEditor.codemirror.getValue();
        } else {
            var $jsTA = $('#avs-custom-js');
            if ($jsTA.length) {
                settings.custom_js = $jsTA.val();
            }
        }

        return settings;
    }

    // ================================================================
    // SAVE SETTINGS (AJAX)
    // ================================================================

    function initSaveButton() {
        $('#avs-save-btn').on('click', function () {
            saveSettings();
        });

        // Keyboard shortcut: Ctrl+S / Cmd+S
        $(document).on('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveSettings();
            }
        });
    }

    function saveSettings() {
        var $btn     = $('#avs-save-btn');
        var $text    = $btn.find('.avs-btn-text');
        var $spinner = $btn.find('.avs-btn-spinner');

        // Prevent double save
        if ($btn.hasClass('avs-btn-loading')) {
            return;
        }

        var settings = collectSettings();

        // Loading state
        $btn.addClass('avs-btn-loading').prop('disabled', true);
        $text.text('Saving…');
        $spinner.show();

        $.ajax({
            url: avsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'avs_save_settings',
                nonce: avsAdmin.nonce,
                settings: JSON.stringify(settings)
            },
            success: function (response) {
                if (response.success) {
                    showToast('success', response.data.message || 'Settings saved successfully.');
                    markClean();
                    updateConnectionStatus(settings.app_domain);
                } else {
                    showToast('error', response.data.message || 'Failed to save settings.');
                }
            },
            error: function () {
                showToast('error', 'Network error. Please check your connection and try again.');
            },
            complete: function () {
                $btn.removeClass('avs-btn-loading').prop('disabled', false);
                $text.text('Save Settings');
                $spinner.hide();
            }
        });
    }

    // ================================================================
    // TEST CONNECTION (AJAX)
    // ================================================================

    function initTestConnection() {
        $('#avs-test-connection').on('click', function () {
            testConnection();
        });
    }

    function testConnection() {
        var $btn     = $('#avs-test-connection');
        var $text    = $btn.find('.avs-btn-text');
        var $spinner = $btn.find('.avs-btn-spinner');
        var $result  = $('#avs-test-result');
        var domain   = $('#avs-app-domain').val().trim();

        if ($btn.hasClass('avs-btn-loading')) {
            return;
        }

        // Loading state
        $btn.addClass('avs-btn-loading').prop('disabled', true);
        $text.text('Testing…');
        $spinner.show();
        $result.slideUp(150);

        $.ajax({
            url: avsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'avs_test_connection',
                nonce: avsAdmin.nonce,
                domain: domain
            },
            success: function (response) {
                var data = response.data || {};
                var status = data.status || 'error';
                var iconChar = status === 'success' ? '✓' : status === 'warning' ? '!' : '✕';
                var statusClass = 'avs-result-' + status;

                var html = '<div class="avs-result-card ' + statusClass + '">' +
                    '<span class="avs-result-icon">' + iconChar + '</span>' +
                    '<div class="avs-result-text">' +
                    '<strong>' + escapeHtml(data.title || data.message || 'Unknown result') + '</strong>' +
                    (data.message ? '<p>' + escapeHtml(data.message) + '</p>' : '') +
                    '</div></div>';

                $result.html(html).slideDown(250);
            },
            error: function () {
                var html = '<div class="avs-result-card avs-result-error">' +
                    '<span class="avs-result-icon">✕</span>' +
                    '<div class="avs-result-text">' +
                    '<strong>Network Error</strong>' +
                    '<p>Could not reach the server. Please check your connection.</p>' +
                    '</div></div>';

                $result.html(html).slideDown(250);
            },
            complete: function () {
                $btn.removeClass('avs-btn-loading').prop('disabled', false);
                $text.text('Test Connection');
                $spinner.hide();
            }
        });
    }

    // ================================================================
    // CONNECTION STATUS (Header Badge)
    // ================================================================

    function updateConnectionStatus(domain) {
        var $dot  = $('#avs-connection-dot');
        var $text = $('#avs-connection-text');

        if (domain && domain.trim().length > 0) {
            $dot.removeClass('avs-dot-inactive').addClass('avs-dot-active');
            $text.text('Configured');
        } else {
            $dot.removeClass('avs-dot-active').addClass('avs-dot-inactive');
            $text.text('Not Configured');
        }
    }

    // ================================================================
    // DIRTY STATE TRACKING
    // ================================================================

    function initDirtyTracking() {
        // Track changes from form inputs
        $('#avs-admin-app').on('change input', 'input[type="text"], select, textarea:not(.avs-code-editor), input[type="checkbox"]', function () {
            markDirty();
        });

        // Warn before leaving with unsaved changes
        $(window).on('beforeunload', function () {
            if (isDirty) {
                return 'You have unsaved changes. Are you sure you want to leave?';
            }
        });
    }

    function markDirty() {
        isDirty = true;
        $('#avs-save-status')
            .text('Unsaved changes')
            .removeClass('avs-status-saved')
            .addClass('avs-status-unsaved');
    }

    function markClean() {
        isDirty = false;
        var $status = $('#avs-save-status');
        $status
            .text('All changes saved')
            .removeClass('avs-status-unsaved')
            .addClass('avs-status-saved');

        // Fade out after a few seconds
        setTimeout(function () {
            $status.fadeOut(400, function () {
                $(this).text('').show().removeClass('avs-status-saved');
            });
        }, 3000);
    }

    // ================================================================
    // TOAST NOTIFICATIONS
    // ================================================================

    function showToast(type, message) {
        var iconChar = type === 'success' ? '✓' : '✕';
        var toastClass = 'avs-toast avs-toast-' + type;

        var $toast = $(
            '<div class="' + toastClass + '">' +
            '<span class="avs-toast-icon">' + iconChar + '</span>' +
            '<span class="avs-toast-message">' + escapeHtml(message) + '</span>' +
            '</div>'
        );

        $('#avs-toast-container').append($toast);

        // Auto-remove after 4 seconds
        setTimeout(function () {
            $toast.addClass('avs-toast-exit');
            setTimeout(function () {
                $toast.remove();
            }, 350);
        }, 4000);
    }

    // ================================================================
    // UTILITIES
    // ================================================================

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

})(jQuery);
