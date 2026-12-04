/**
 * DMS themed dialogs — replaces native alert/confirm UI across the app.
 *
 * - window.dmsConfirm(message, options?) → Promise<boolean>
 * - window.dmsAlert(message, options?) → Promise<void>
 * - Form submits with onsubmit="return confirm('...')" or data-confirm="..."
 *   are intercepted and shown in the themed modal.
 * - Buttons with onclick="return confirm('...')" are intercepted the same way.
 * - window.alert is themed (non-blocking).
 */
(function () {
    'use strict';

    if (window.__DMS_DIALOGS_LOADED__) {
        return;
    }
    window.__DMS_DIALOGS_LOADED__ = true;

    const nativeAlert = window.alert.bind(window);
    const nativeConfirm = window.confirm.bind(window);

    let root = null;
    let titleEl = null;
    let messageEl = null;
    let confirmBtn = null;
    let cancelBtn = null;
    let iconWrap = null;
    let resolveFn = null;
    let mode = 'confirm';

    function ensureDom() {
        if (root) {
            return;
        }

        root = document.createElement('div');
        root.id = 'dms-dialog-root';
        root.setAttribute('aria-hidden', 'true');
        root.innerHTML = `
            <div class="dms-dialog-backdrop" data-dms-dialog-backdrop></div>
            <div class="dms-dialog-panel" role="dialog" aria-modal="true" aria-labelledby="dms-dialog-title">
                <div class="dms-dialog-icon" data-dms-dialog-icon></div>
                <h3 id="dms-dialog-title" class="dms-dialog-title" data-dms-dialog-title>Confirm</h3>
                <p class="dms-dialog-message" data-dms-dialog-message></p>
                <div class="dms-dialog-actions">
                    <button type="button" class="dms-dialog-btn dms-dialog-btn-cancel" data-dms-dialog-cancel>Cancel</button>
                    <button type="button" class="dms-dialog-btn dms-dialog-btn-confirm" data-dms-dialog-confirm>OK</button>
                </div>
            </div>
        `;
        document.body.appendChild(root);

        if (!document.getElementById('dms-dialog-styles')) {
            const style = document.createElement('style');
            style.id = 'dms-dialog-styles';
            style.textContent = `
                #dms-dialog-root {
                    position: fixed;
                    inset: 0;
                    z-index: 99999;
                    display: none;
                    align-items: center;
                    justify-content: center;
                    padding: 1rem;
                }
                #dms-dialog-root.is-open {
                    display: flex;
                }
                #dms-dialog-root .dms-dialog-backdrop {
                    position: absolute;
                    inset: 0;
                    background: rgba(15, 23, 42, 0.55);
                    backdrop-filter: blur(2px);
                }
                #dms-dialog-root .dms-dialog-panel {
                    position: relative;
                    width: 100%;
                    max-width: 26rem;
                    border-radius: 1rem;
                    border: 1px solid #e2e8f0;
                    background: #ffffff;
                    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
                    padding: 1.25rem 1.25rem 1rem;
                    font-family: Inter, ui-sans-serif, system-ui, sans-serif;
                }
                #dms-dialog-root .dms-dialog-icon {
                    display: flex;
                    height: 2.5rem;
                    width: 2.5rem;
                    align-items: center;
                    justify-content: center;
                    border-radius: 9999px;
                    margin-bottom: 0.75rem;
                    background: #f5f3ff;
                    color: #7c3aed;
                }
                #dms-dialog-root.is-danger .dms-dialog-icon {
                    background: #fff1f2;
                    color: #e11d48;
                }
                #dms-dialog-root.is-success .dms-dialog-icon {
                    background: #ecfdf5;
                    color: #059669;
                }
                #dms-dialog-root .dms-dialog-title {
                    margin: 0;
                    font-size: 1rem;
                    font-weight: 600;
                    color: #0f172a;
                    line-height: 1.4;
                }
                #dms-dialog-root .dms-dialog-message {
                    margin: 0.5rem 0 0;
                    font-size: 0.875rem;
                    line-height: 1.5;
                    color: #475569;
                    white-space: pre-wrap;
                }
                #dms-dialog-root .dms-dialog-actions {
                    display: flex;
                    justify-content: flex-end;
                    gap: 0.5rem;
                    margin-top: 1.25rem;
                }
                #dms-dialog-root .dms-dialog-btn {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 0.625rem;
                    padding: 0.5rem 0.9rem;
                    font-size: 0.75rem;
                    font-weight: 600;
                    line-height: 1.25;
                    cursor: pointer;
                    transition: background-color .15s ease, border-color .15s ease, color .15s ease;
                }
                #dms-dialog-root .dms-dialog-btn-cancel {
                    border: 1px solid #cbd5e1;
                    background: #ffffff;
                    color: #334155;
                }
                #dms-dialog-root .dms-dialog-btn-cancel:hover {
                    background: #f8fafc;
                }
                #dms-dialog-root .dms-dialog-btn-confirm {
                    border: 1px solid transparent;
                    background: #7c3aed;
                    color: #ffffff;
                }
                #dms-dialog-root .dms-dialog-btn-confirm:hover {
                    background: #6d28d9;
                }
                #dms-dialog-root.is-danger .dms-dialog-btn-confirm {
                    background: #e11d48;
                }
                #dms-dialog-root.is-danger .dms-dialog-btn-confirm:hover {
                    background: #be123c;
                }
                #dms-dialog-root.is-alert .dms-dialog-btn-cancel {
                    display: none;
                }
            `;
            document.head.appendChild(style);
        }

        titleEl = root.querySelector('[data-dms-dialog-title]');
        messageEl = root.querySelector('[data-dms-dialog-message]');
        confirmBtn = root.querySelector('[data-dms-dialog-confirm]');
        cancelBtn = root.querySelector('[data-dms-dialog-cancel]');
        iconWrap = root.querySelector('[data-dms-dialog-icon]');

        const close = (result) => {
            if (!resolveFn) {
                return;
            }
            const resolver = resolveFn;
            resolveFn = null;
            root.classList.remove('is-open', 'is-danger', 'is-success', 'is-alert');
            root.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('overflow-hidden');
            resolver(result);
        };

        confirmBtn.addEventListener('click', () => close(mode === 'alert' ? undefined : true));
        cancelBtn.addEventListener('click', () => close(false));
        root.querySelector('[data-dms-dialog-backdrop]').addEventListener('click', () => {
            close(mode === 'alert' ? undefined : false);
        });
        document.addEventListener('keydown', (event) => {
            if (!root.classList.contains('is-open')) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                close(mode === 'alert' ? undefined : false);
            }
            if (event.key === 'Enter' && mode === 'confirm') {
                event.preventDefault();
                close(true);
            }
        });
    }

    function iconSvg(kind) {
        if (kind === 'danger') {
            return '<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>';
        }
        if (kind === 'success') {
            return '<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        }
        return '<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 1.956-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
    }

    function openDialog({ message, title, confirmLabel, cancelLabel, variant, alertMode }) {
        ensureDom();
        mode = alertMode ? 'alert' : 'confirm';

        const kind = variant || (alertMode ? 'info' : (
            /delete|remove|cancel|destroy|permanent|bounce|stale|archive|reset/i.test(String(message) + String(title || ''))
                ? 'danger'
                : 'info'
        ));

        root.classList.toggle('is-danger', kind === 'danger');
        root.classList.toggle('is-success', kind === 'success');
        root.classList.toggle('is-alert', !!alertMode);

        titleEl.textContent = title || (alertMode ? 'Notice' : (kind === 'danger' ? 'Please confirm' : 'Confirm'));
        messageEl.textContent = String(message || '');
        confirmBtn.textContent = confirmLabel || (alertMode ? 'OK' : (kind === 'danger' ? 'Confirm' : 'OK'));
        cancelBtn.textContent = cancelLabel || 'Cancel';
        iconWrap.innerHTML = iconSvg(kind);

        root.classList.add('is-open');
        root.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');

        window.setTimeout(() => {
            (alertMode ? confirmBtn : (kind === 'danger' ? cancelBtn : confirmBtn)).focus();
        }, 20);

        return new Promise((resolve) => {
            resolveFn = resolve;
        });
    }

    window.dmsConfirm = function (message, options = {}) {
        return openDialog({
            message,
            title: options.title,
            confirmLabel: options.confirmLabel,
            cancelLabel: options.cancelLabel,
            variant: options.variant,
            alertMode: false,
        });
    };

    window.dmsAlert = function (message, options = {}) {
        return openDialog({
            message,
            title: options.title || 'Notice',
            confirmLabel: options.confirmLabel || 'OK',
            variant: options.variant || 'info',
            alertMode: true,
        });
    };

    window.alert = function (message) {
        window.dmsAlert(message == null ? '' : String(message));
    };

    window.dmsNativeConfirm = nativeConfirm;
    window.dmsNativeAlert = nativeAlert;

    function extractConfirmMessage(attr) {
        if (!attr) {
            return null;
        }
        const match = String(attr).match(/confirm\s*\(\s*(['"`])([\s\S]*?)\1\s*\)/i);
        return match ? match[2] : null;
    }

    function unescapeAttrMessage(message) {
        return String(message || '')
            .replace(/\\'/g, "'")
            .replace(/\\"/g, '"')
            .replace(/\\n/g, '\n');
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.dataset.dmsConfirmBypass === '1') {
            return;
        }

        let message = form.getAttribute('data-confirm');
        if (!message) {
            message = extractConfirmMessage(form.getAttribute('onsubmit'));
        }
        if (!message) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        const onsubmitBackup = form.getAttribute('onsubmit');
        form.setAttribute('onsubmit', 'return true;');

        window.dmsConfirm(unescapeAttrMessage(message)).then((ok) => {
            if (!ok) {
                if (onsubmitBackup !== null) {
                    form.setAttribute('onsubmit', onsubmitBackup);
                } else {
                    form.removeAttribute('onsubmit');
                }
                return;
            }

            form.dataset.dmsConfirmBypass = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
            window.setTimeout(() => {
                delete form.dataset.dmsConfirmBypass;
                if (onsubmitBackup !== null) {
                    form.setAttribute('onsubmit', onsubmitBackup);
                }
            }, 0);
        });
    }, true);

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-confirm-click], [onclick]');
        if (!trigger || trigger.dataset.dmsConfirmBypass === '1') {
            return;
        }

        let message = trigger.getAttribute('data-confirm-click');
        if (!message) {
            message = extractConfirmMessage(trigger.getAttribute('onclick'));
        }
        if (!message) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        const onclickBackup = trigger.getAttribute('onclick');
        if (onclickBackup) {
            trigger.setAttribute('onclick', 'return true;');
        }

        window.dmsConfirm(unescapeAttrMessage(message)).then((ok) => {
            if (!ok) {
                if (onclickBackup !== null) {
                    trigger.setAttribute('onclick', onclickBackup);
                }
                return;
            }

            trigger.dataset.dmsConfirmBypass = '1';

            if (trigger.tagName === 'A' && trigger.href && !trigger.getAttribute('onclick')) {
                window.location.href = trigger.href;
                delete trigger.dataset.dmsConfirmBypass;
                return;
            }

            if (trigger.type === 'submit' && trigger.form) {
                if (typeof trigger.form.requestSubmit === 'function') {
                    trigger.form.requestSubmit(trigger);
                } else {
                    trigger.form.submit();
                }
            } else if (typeof trigger.click === 'function') {
                trigger.click();
            }

            window.setTimeout(() => {
                delete trigger.dataset.dmsConfirmBypass;
                if (onclickBackup !== null) {
                    trigger.setAttribute('onclick', onclickBackup);
                }
            }, 0);
        });
    }, true);
})();
