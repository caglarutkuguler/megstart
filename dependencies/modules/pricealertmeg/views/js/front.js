/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
(function () {
    'use strict';

    var uid = 0;

    function encode(data) {
        var out = [];
        for (var k in data) {
            if (Object.prototype.hasOwnProperty.call(data, k)) {
                out.push(encodeURIComponent(k) + '=' + encodeURIComponent(data[k]));
            }
        }
        return out.join('&');
    }

    function post(url, data, cb) {
        var x = new XMLHttpRequest();
        x.open('POST', url, true);
        x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
        x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        x.onreadystatechange = function () {
            if (x.readyState !== 4) {
                return;
            }
            var j = null;
            try {
                j = JSON.parse(x.responseText);
            } catch (e) {
                j = null;
            }
            cb(j);
        };
        x.send(encode(data));
    }

    function fmt(text, arg) {
        return String(text).replace('%s', arg);
    }

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) {
            e.className = cls;
        }
        if (text !== undefined) {
            e.textContent = text;
        }
        return e;
    }

    function combination() {
        var f = document.querySelector('#add-to-cart-or-refresh input[name="id_product_attribute"]') ||
            document.querySelector('input[name="id_product_attribute"]');
        return f ? f.value : '0';
    }

    /* Fields carry the theme's classes (form-group / form-control-label / form-control
       on Classic, form-label / form-control on Hummingbird). */
    function field(labelText, input) {
        var wrap = el('div', 'pricealertmeg-field form-group');
        input.id = 'pricealertmeg-f' + (++uid);
        input.className = 'form-control';
        input.required = true;
        var label = el('label', 'form-control-label form-label', labelText + ' ');
        var req = el('span', 'pricealertmeg-req', '*');
        req.setAttribute('aria-hidden', 'true');
        label.appendChild(req);
        label.setAttribute('for', input.id);
        wrap.appendChild(label);
        wrap.appendChild(input);
        return wrap;
    }

    function check(input, text, labelText, children) {
        var wrap = el('div', 'form-check');
        input.id = 'pricealertmeg-f' + (++uid);
        input.className = 'form-check-input';
        var label = el('label', 'form-check-label', text);
        label.setAttribute('for', input.id);
        for (var i = 0; children && i < children.length; i++) {
            label.appendChild(children[i]);
        }
        wrap.appendChild(input);
        wrap.appendChild(label);
        return wrap;
    }

    function build(root, T, d) {
        var panel = root.querySelector('.pricealertmeg-panel');
        panel.innerHTML = '';
        var form = el('form', 'pricealertmeg-form');
        form.setAttribute('novalidate', 'novalidate');
        form.setAttribute('data-msg-required', T.e_required || '');
        form.setAttribute('data-msg-email', T.e_email || '');
        form.setAttribute('data-msg-consent', T.e_consent || '');
        var fc = window.pamFormCheck || null;
        form.appendChild(el('p', 'pricealertmeg-title', T.f_title));
        form.appendChild(el('p', '', T.f_intro));
        form.appendChild(el('p', '', fmt(T.f_current, d.price_text)));
        if (d.exists) {
            form.appendChild(el('p', '', T.f_exists));
        }

        var mode = 'drop';
        var target = el('input');
        target.type = 'text';
        target.name = 'target';
        target.setAttribute('inputmode', 'decimal');
        target.setAttribute('data-fc-number', '1');
        target.setAttribute('min', '0.01');
        target.autocomplete = 'off';
        var targetText = fmt(T.e_target, d.price_text);
        target.setAttribute('data-msg-required', targetText);
        target.setAttribute('data-msg-number', targetText);
        target.setAttribute('data-msg-min', targetText);
        var targetWrap = field(fmt(T.f_target_label, d.sign), target);
        targetWrap.style.display = 'none';

        if (d.modes === 'both') {
            var set = el('fieldset', 'pricealertmeg-modes');
            set.appendChild(el('legend', 'pricealertmeg-sr', T.f_title));
            var opts = [['drop', T.f_mode_drop], ['target', T.f_mode_target]];
            var name = 'pamode' + (++uid);
            for (var i = 0; i < opts.length; i++) {
                var r = el('input');
                r.type = 'radio';
                r.name = name;
                r.value = opts[i][0];
                r.checked = i === 0;
                r.onchange = function () {
                    mode = this.value;
                    targetWrap.style.display = mode === 'target' ? '' : 'none';
                    if (mode === 'target') {
                        target.focus();
                    } else if (fc) {
                        fc.clearError(form, target);
                    }
                };
                set.appendChild(check(r, opts[i][1]));
            }
            form.appendChild(set);
        } else if (d.modes === 'target') {
            mode = 'target';
            targetWrap.style.display = '';
        }
        form.appendChild(targetWrap);

        var email = null;
        if (d.logged) {
            form.appendChild(el('p', '', fmt(T.f_logged_as, d.email)));
        } else {
            email = el('input');
            email.type = 'email';
            email.name = 'email';
            email.autocomplete = 'email';
            email.setAttribute('inputmode', 'email');
            email.setAttribute('autocapitalize', 'off');
            email.setAttribute('spellcheck', 'false');
            form.appendChild(field(T.f_email, email));
        }

        var consent = null;
        if (d.consent) {
            var cw = el('div', 'pricealertmeg-consent');
            consent = el('input');
            consent.type = 'checkbox';
            consent.name = 'consent';
            consent.required = true;
            var extra = [];
            if (d.privacy_url) {
                var pa = el('a', '', T.f_privacy);
                pa.href = d.privacy_url;
                pa.target = '_blank';
                pa.rel = 'noopener';
                extra.push(pa);
            }
            cw.appendChild(check(consent, T.f_consent + ' ', '', extra));
            form.appendChild(cw);
        }

        var hpWrap = el('div', 'pricealertmeg-hp');
        hpWrap.setAttribute('aria-hidden', 'true');
        var hp = el('input');
        hp.type = 'text';
        hp.name = 'pam_website';
        hp.tabIndex = -1;
        hp.autocomplete = 'off';
        hpWrap.appendChild(hp);
        form.appendChild(hpWrap);

        var btn = el('button', 'btn btn-primary pricealertmeg-submit', T.f_submit);
        btn.type = 'submit';
        form.appendChild(btn);
        var msg = el('p', 'pricealertmeg-msg');
        msg.setAttribute('role', 'status');
        msg.setAttribute('aria-live', 'polite');
        form.appendChild(msg);
        if (d.account_url) {
            var ma = el('a', '', T.f_manage);
            ma.href = d.account_url;
            var mp = el('p');
            mp.appendChild(ma);
            form.appendChild(mp);
        }

        form.onsubmit = function (ev) {
            ev.preventDefault();
            msg.className = 'pricealertmeg-msg';
            msg.textContent = '';
            if (btn.disabled) {
                return false;
            }
            target.required = mode === 'target';
            if (fc) {
                if (!fc.validate(form)) {
                    return false;
                }
                // Below the current price, as the server requires.
                if (mode === 'target' && d.price && Number(target.value.replace(',', '.')) >= Number(d.price)) {
                    fc.setError(form, target, targetText);
                    target.focus();
                    return false;
                }
                fc.lock(btn, T.f_sending);
            } else {
                btn.disabled = true;
            }
            post(root.getAttribute('data-pam-ajax'), {
                action: 'subscribe',
                id_product: root.getAttribute('data-pam-product'),
                id_product_attribute: combination(),
                mode: mode,
                target: target.value,
                email: email ? email.value : '',
                consent: consent && consent.checked ? '1' : '',
                pam_website: hp.value,
                ts: d.ts,
                sig: d.sig
            }, function (j) {
                if (fc) {
                    fc.unlock(btn);
                } else {
                    btn.disabled = false;
                }
                var fieldEl = j && j.field === 'target' ? target : (j && j.field === 'email' ? email : (j && j.field === 'consent' ? consent : null));
                if (j && j.ok) {
                    msg.className = 'pricealertmeg-msg is-ok';
                    msg.textContent = j.message;
                    btn.style.display = 'none';
                } else if (fc && fieldEl) {
                    fc.setError(form, fieldEl, j.message);
                    fieldEl.focus();
                } else {
                    msg.className = 'pricealertmeg-msg is-error';
                    msg.textContent = j && j.message ? j.message : T.e_generic;
                }
            });
            return false;
        };
        panel.appendChild(form);
        if (fc) {
            fc.attach(form);
        }
    }

    function open(root) {
        var panel = root.querySelector('.pricealertmeg-panel');
        var toggle = root.querySelector('.pricealertmeg-toggle');
        var T;
        try {
            T = JSON.parse(root.getAttribute('data-pam-texts'));
        } catch (e) {
            return;
        }
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        panel.innerHTML = '';
        panel.appendChild(el('p', '', T.f_loading));
        post(root.getAttribute('data-pam-ajax'), {
            action: 'state',
            id_product: root.getAttribute('data-pam-product'),
            id_product_attribute: combination()
        }, function (d) {
            panel.innerHTML = '';
            if (!d || !d.ok) {
                panel.appendChild(el('p', 'pricealertmeg-msg is-error', d && d.message ? d.message : T.e_generic));
            } else if (!d.guests) {
                panel.appendChild(el('p', 'pricealertmeg-msg is-error', d.login));
            } else {
                build(root, T, d);
            }
        });
    }

    document.addEventListener('click', function (ev) {
        var t = ev.target;
        while (t && t !== document) {
            if (typeof t.className === 'string' && (' ' + t.className + ' ').indexOf(' pricealertmeg-toggle ') !== -1) {
                var root = t.parentNode;
                var panel = root.querySelector('.pricealertmeg-panel');
                if (!panel.hidden) {
                    panel.hidden = true;
                    t.setAttribute('aria-expanded', 'false');
                } else {
                    open(root);
                }
                ev.preventDefault();
                return;
            }
            t = t.parentNode;
        }
    });
}());