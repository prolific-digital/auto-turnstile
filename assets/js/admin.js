/**
 * AutoTurnstile Admin JavaScript
 */
(function($) {
    'use strict';

    var AutoTurnstile = {

        init: function() {
            this.bindEvents();
            this.initTabs();
        },

        bindEvents: function() {
            $(document).on('click',  '.autoturnstile-tabs .nav-tab',  this.handleTabClick.bind(this));
            $(document).on('change', '#select-all-forms',              this.handleSelectAll.bind(this));
            $(document).on('change', '.form-checkbox',                 this.handleCheckboxChange.bind(this));
            $(document).on('click',  '.add-turnstile-single',          this.handleSingleAdd.bind(this));
            $(document).on('click',  '#do-bulk-action',                this.handleBulkAction.bind(this));
            $(document).on('click',  '#refresh-forms',                 this.handleRefresh.bind(this));
            $(document).on('click',  '#clear-logs',                    this.handleClearLogs.bind(this));
            $(document).on('submit', '#autoturnstile-settings-form',   this.handleSaveSettings.bind(this));
        },

        initTabs: function() {
            var hash = window.location.hash;
            if (hash && hash !== '#') {
                this.switchTab(hash.replace('#', ''));
            }
        },

        handleTabClick: function(e) {
            e.preventDefault();
            var tabId = $(e.currentTarget).data('tab');
            this.switchTab(tabId);
            window.location.hash = tabId;
        },

        switchTab: function(tabId) {
            $('.autoturnstile-tabs .nav-tab').removeClass('nav-tab-active');
            $('.autoturnstile-tabs .nav-tab[data-tab="' + tabId + '"]').addClass('nav-tab-active');
            $('.tab-pane').removeClass('active');
            $('#' + tabId + '-tab').addClass('active');
        },

        handleSelectAll: function(e) {
            var isChecked = $(e.currentTarget).prop('checked');
            $('.form-checkbox:not(:disabled)').prop('checked', isChecked);
        },

        handleCheckboxChange: function() {
            var total   = $('.form-checkbox:not(:disabled)').length;
            var checked = $('.form-checkbox:not(:disabled):checked').length;
            $('#select-all-forms').prop('checked', total > 0 && total === checked);
        },

        handleSaveSettings: function(e) {
            e.preventDefault();
            var $form   = $(e.currentTarget);
            var $button = $form.find('#save-settings');
            $button.addClass('loading').prop('disabled', true);

            $.ajax({
                url:  autoturnstileAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action:     'autoturnstile_save_settings',
                    nonce:      autoturnstileAdmin.nonce,
                    site_key:   $('#autoturnstile-site-key').val(),
                    secret_key: $('#autoturnstile-secret-key').val(),
                    appearance: $('#autoturnstile-appearance').val()
                },
                success: function(response) {
                    $button.removeClass('loading').prop('disabled', false);
                    if (response.success) {
                        AutoTurnstile.showNotice('success', response.data.message || autoturnstileAdmin.strings.saved);
                    } else {
                        AutoTurnstile.showNotice('error', response.data.message || autoturnstileAdmin.strings.error);
                    }
                },
                error: function() {
                    $button.removeClass('loading').prop('disabled', false);
                    AutoTurnstile.showNotice('error', autoturnstileAdmin.strings.error);
                }
            });
        },

        handleSingleAdd: function(e) {
            e.preventDefault();
            var $button = $(e.currentTarget);
            var formId  = $button.data('form-id');

            if (!confirm(autoturnstileAdmin.strings.confirmSingle)) {
                return;
            }

            $button.addClass('loading').prop('disabled', true);

            $.ajax({
                url:  autoturnstileAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action:     'autoturnstile_add_turnstile',
                    nonce:      autoturnstileAdmin.nonce,
                    form_id:    formId,
                    appearance: $('#autoturnstile-appearance').val() || 'auto'
                },
                success: function(response) {
                    $button.removeClass('loading').prop('disabled', false);
                    if (response.success) {
                        AutoTurnstile.showNotice('success', response.data.message);
                        AutoTurnstile.refreshForms();
                    } else {
                        AutoTurnstile.showNotice('error', response.data.message || autoturnstileAdmin.strings.error);
                    }
                },
                error: function() {
                    $button.removeClass('loading').prop('disabled', false);
                    AutoTurnstile.showNotice('error', autoturnstileAdmin.strings.error);
                }
            });
        },

        handleBulkAction: function(e) {
            e.preventDefault();
            var action  = $('#bulk-action-selector').val();
            var formIds = [];

            $('.form-checkbox:checked').each(function() {
                formIds.push($(this).val());
            });

            if (!action) {
                alert(autoturnstileAdmin.strings.selectAction);
                return;
            }

            if (formIds.length === 0) {
                alert(autoturnstileAdmin.strings.noFormsSelected);
                return;
            }

            if (!confirm(autoturnstileAdmin.strings.confirmBulk)) {
                return;
            }

            this.showProgress(0, autoturnstileAdmin.strings.processing);

            $.ajax({
                url:  autoturnstileAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action:     'autoturnstile_bulk_add',
                    nonce:      autoturnstileAdmin.nonce,
                    form_ids:   formIds,
                    appearance: $('#autoturnstile-appearance').val() || 'auto'
                },
                success: function(response) {
                    AutoTurnstile.hideProgress();
                    if (response.success) {
                        var d   = response.data;
                        var msg = 'Completed: ' + d.success + ' added, ' + d.skipped + ' skipped, ' + d.errors + ' errors.';
                        AutoTurnstile.showNotice('success', msg);
                        AutoTurnstile.refreshForms();
                    } else {
                        AutoTurnstile.showNotice('error', response.data.message || autoturnstileAdmin.strings.error);
                    }
                },
                error: function() {
                    AutoTurnstile.hideProgress();
                    AutoTurnstile.showNotice('error', autoturnstileAdmin.strings.error);
                }
            });
        },

        handleRefresh: function(e) {
            e.preventDefault();
            var $button = $(e.currentTarget);
            $button.addClass('loading').prop('disabled', true);
            this.refreshForms(function() {
                $button.removeClass('loading').prop('disabled', false);
            });
        },

        handleClearLogs: function(e) {
            e.preventDefault();

            if (!confirm('Clear all logs and reset statistics?')) {
                return;
            }

            var $button = $(e.currentTarget);
            $button.addClass('loading').prop('disabled', true);

            $.ajax({
                url:  autoturnstileAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'autoturnstile_clear_logs',
                    nonce:  autoturnstileAdmin.nonce
                },
                success: function(response) {
                    $button.removeClass('loading').prop('disabled', false);
                    if (response.success) {
                        AutoTurnstile.showNotice('success', response.data.message);
                        window.location.reload();
                    } else {
                        AutoTurnstile.showNotice('error', response.data.message || autoturnstileAdmin.strings.error);
                    }
                },
                error: function() {
                    $button.removeClass('loading').prop('disabled', false);
                    AutoTurnstile.showNotice('error', autoturnstileAdmin.strings.error);
                }
            });
        },

        refreshForms: function(callback) {
            $.ajax({
                url:  autoturnstileAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'autoturnstile_get_forms',
                    nonce:  autoturnstileAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#forms-list').html(response.data.html);
                        $('#select-all-forms').prop('checked', false);
                    }
                    if (typeof callback === 'function') { callback(); }
                },
                error: function() {
                    AutoTurnstile.showNotice('error', autoturnstileAdmin.strings.error);
                    if (typeof callback === 'function') { callback(); }
                }
            });
        },

        showProgress: function(percent, text) {
            if (!$('.autoturnstile-overlay').length) {
                $('body').append('<div class="autoturnstile-overlay"></div>');
            }
            var $progress = $('#autoturnstile-progress');
            $progress.find('.progress-fill').css('width', percent + '%');
            $progress.find('.progress-text').text(text);
            $progress.show();
        },

        hideProgress: function() {
            $('#autoturnstile-progress').hide();
            $('.autoturnstile-overlay').remove();
        },

        showNotice: function(type, message) {
            var cls     = type === 'success' ? 'notice-success' : 'notice-error';
            var $notice = $('<div class="notice ' + cls + ' is-dismissible"><p>' + message + '</p></div>');
            $('.autoturnstile-wrap > .notice').remove();
            $('.autoturnstile-wrap h1').after($notice);
            setTimeout(function() {
                $notice.fadeOut(function() { $(this).remove(); });
            }, 5000);
        }
    };

    $(document).ready(function() {
        AutoTurnstile.init();
    });

})(jQuery);
