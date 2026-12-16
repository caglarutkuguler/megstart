/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
(function () {
    'use strict';

    function showAlert(root, message, isSuccess) {
        var alertBox = root.querySelector('[data-po-alert]');
        if (!alertBox) {
            return;
        }
        alertBox.textContent = message;
        alertBox.hidden = false;
        alertBox.className = 'po-alert alert ' + (isSuccess ? 'alert-success' : 'alert-danger');
        alertBox.setAttribute('role', isSuccess ? 'status' : 'alert');
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    /* Field checks live in formcheck.js (window.poFormCheck): the message goes under
       the field, is announced, and the focus moves to the first field to correct. */
    var FC = window.poFormCheck || null;

    function handleSubmit(form) {
        if (FC) {
            FC.attach(form);
        }
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var root = form.closest('.po-form');
            var submitButton = form.querySelector('.po-submit');
            var i18n = window.priceandorderI18n || {};
            var separator = form.action.indexOf('?') === -1 ? '?' : '&';
            var alertBox = root ? root.querySelector('[data-po-alert]') : null;

            if (alertBox) {
                alertBox.hidden = true;
            }
            if (FC && !FC.validate(form)) {
                return;
            }
            if (FC) {
                if (!FC.lock(submitButton, i18n.sending || 'Sending...')) {
                    return;
                }
            } else if (submitButton) {
                if (submitButton.disabled) {
                    return;
                }
                submitButton.disabled = true;
            }

            fetch(form.action + separator + 'ajax=1', {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (!root) {
                        return;
                    }
                    if (!data.success && data.errors && FC) {
                        var rest = FC.showErrors(form, data.errors);
                        if (!rest.length) {
                            return;
                        }
                    }
                    showAlert(root, data.message, !!data.success);
                    if (data.success) {
                        form.reset();
                        if (FC) {
                            FC.clearAll(form);
                        }
                    }
                })
                .catch(function () {
                    if (root) {
                        showAlert(root, i18n.genericError || 'Something went wrong. Please try again.', false);
                    }
                })
                .finally(function () {
                    if (FC) {
                        FC.unlock(submitButton);
                    } else if (submitButton) {
                        submitButton.disabled = false;
                    }
                });
        });
    }

    function initModal() {
        var modal = document.getElementById('po-modal');
        var openButton = document.querySelector('[data-po-open]');
        if (!modal || !openButton) {
            return;
        }

        var closers = modal.querySelectorAll('[data-po-close]');
        var lastFocused = null;

        function open() {
            lastFocused = document.activeElement;
            modal.hidden = false;
            var firstField = modal.querySelector('textarea, input:not([type="hidden"]):not([tabindex="-1"])');
            if (firstField) {
                firstField.focus();
            }
            document.addEventListener('keydown', onKeydown);
        }

        function close() {
            modal.hidden = true;
            document.removeEventListener('keydown', onKeydown);
            if (lastFocused) {
                lastFocused.focus();
            }
        }

        function onKeydown(event) {
            if (event.key === 'Escape') {
                close();
            }
        }

        openButton.addEventListener('click', open);
        closers.forEach(function (el) {
            el.addEventListener('click', close);
        });
    }

    function relocateFloating() {
        // A position:fixed FAB / modal must not live inside a theme grid container.
        // Under Bootstrap 5 (Hummingbird, PS8-9) the footer wraps hook output in a
        // `.row`, and Bootstrap 5 adds `.row > * { width:100%; max-width:100% }`,
        // which stretches the fixed button across the whole page. Bootstrap 4
        // (Classic) has no such rule, so it only breaks on newer themes. Moving the
        // nodes to <body> means only our own CSS applies, on any theme.
        document.querySelectorAll('.po-fab, #po-modal').forEach(function (el) {
            if (el.parentNode !== document.body) {
                document.body.appendChild(el);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        relocateFloating();
        document.querySelectorAll('[data-po-form]').forEach(handleSubmit);
        initModal();
    });
})();
