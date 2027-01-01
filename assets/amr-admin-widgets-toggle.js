/*
    Countdown Timer - per-widget Enabled/Disabled toggle (admin widgets list).
*/

(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    ready(function () {
        var jQuery = window.jQuery;
        if (!jQuery) {
            return;
        }

        var params = window.pluginParams || {};
        var restRoot = params.restApiUrl;

        if (!restRoot && window.wpApiSettings && wpApiSettings.root) {
            restRoot = wpApiSettings.root.replace(/\/$/, '') + '/amr-countdown-timer/admin';
        }

        if (!restRoot) {
            return;
        }

        var nonce = (window.wpApiSettings && wpApiSettings.nonce) || '';
        var listUrl = restRoot + '/widgets/list/';
        var toggleUrl = restRoot + '/widgets/toggle/';

        // Widget id -> enabled (1|0), populated from the widgets list.
        var states = {};

        function setNonce(xhr) {
            if (nonce) {
                xhr.setRequestHeader('X-WP-Nonce', nonce);
            }
        }

        function rowId($row) {
            var id = $row.find('.amr-admin-page-widgets-list-item-actions-remove').attr('data-widget-id');
            if (id) {
                return String(id);
            }
            var href = $row.find('.amr-admin-page-widgets-list-item-actions-edit').attr('href') || '';
            var match = href.match(/edit-widget\/(\d+)/);
            return match ? match[1] : '';
        }

        function applyState($toggle, enabled) {
            enabled = !!Number(enabled);
            $toggle
                .attr('data-enabled', enabled ? '1' : '0')
                .toggleClass('is-disabled', !enabled)
                .attr('title', enabled ? 'Enabled - click to disable' : 'Disabled - click to enable');
            $toggle.find('.amr-admin-page-widgets-list-item-actions-toggle-label')
                .text(enabled ? 'Enabled' : 'Disabled');
        }

        function decorateAll() {
            jQuery('.amr-admin-page-widgets-list-item').each(function () {
                var $row = jQuery(this);
                var id = rowId($row);
                if (!id) {
                    return;
                }
                var $toggle = $row.find('.amr-admin-page-widgets-list-item-actions-toggle');
                if (!$toggle.length) {
                    return;
                }
                $toggle.attr('data-widget-id', id);

                if (typeof states[id] !== 'undefined') {
                    applyState($toggle, states[id]);
                }
            });
        }

        function loadStates() {
            jQuery.ajax({
                type: 'GET',
                url: listUrl,
                dataType: 'json',
                beforeSend: setNonce
            }).done(function (res) {
                if (res && res.status && res.data) {
                    res.data.forEach(function (widget) {
                        states[String(widget.id)] = (typeof widget.enabled !== 'undefined') ? Number(widget.enabled) : 1;
                    });
                    decorateAll();
                }
            });
        }

        jQuery(document).on('click', '.amr-admin-page-widgets-list-item-actions-toggle', function (e) {
            e.preventDefault();

            var $toggle = jQuery(this);
            var id = $toggle.attr('data-widget-id');
            if (!id) {
                id = rowId($toggle.closest('tr'));
            }
            if (!id || $toggle.data('amrBusy')) {
                return;
            }

            $toggle.data('amrBusy', true).addClass('is-loading');

            jQuery.ajax({
                type: 'POST',
                url: toggleUrl,
                contentType: 'application/json; charset=utf-8',
                dataType: 'json',
                data: JSON.stringify({ id: id }),
                beforeSend: setNonce
            }).done(function (res) {
                if (res && res.status) {
                    states[id] = Number(res.enabled);
                    applyState($toggle, res.enabled);
                }
            }).always(function () {
                $toggle.data('amrBusy', false).removeClass('is-loading');
            });
        });

        // The admin app renders rows asynchronously; watch the list for changes.
        var tbody = document.querySelector('.amr-admin-page-widgets-list tbody');
        if (tbody && window.MutationObserver) {
            new MutationObserver(decorateAll).observe(tbody, { childList: true });
        }

        loadStates();

        // Safety net for rows rendered before the state map is ready.
        var tries = 0;
        var interval = setInterval(function () {
            decorateAll();
            if (++tries > 20) {
                clearInterval(interval);
            }
        }, 250);
    });
})();
