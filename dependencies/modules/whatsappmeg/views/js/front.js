/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *
 * WhatsApp Chat by MEG Venture: the pre-filled message, working hours, cookie consent check and the open and
 * close behaviour of the chat. Plain JavaScript, no library, no request to any server.
 */
(function () {
    'use strict';

    if (window.wamgLoaded) {
        return;
    }
    window.wamgLoaded = true;

    var DAY = 1440,
        STORE_KEY = 'wamg_greeting_closed',
        states = [];

    /**
     * Settings the server printed on the element.
     *
     * @param {Element} root
     * @return {Object|null}
     */
    function readConfig(root) {
        try {
            return JSON.parse(root.getAttribute('data-wamg-config') || '');
        } catch (e) {
            return null;
        }
    }

    /**
     * Day of the week and minutes since midnight in a time zone.
     *
     * @param {string} zone
     * @return {{day: number, min: number}}
     */
    function zonedNow(zone) {
        var now = new Date(),
            names = {Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6},
            parts,
            map = {};

        try {
            parts = new Intl.DateTimeFormat('en-US', {
                timeZone: zone || undefined,
                weekday: 'short',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }).formatToParts(now);
            parts.forEach(function (part) {
                map[part.type] = part.value;
            });

            return {day: names[map.weekday], min: (parseInt(map.hour, 10) % 24) * 60 + parseInt(map.minute, 10)};
        } catch (e) {
            return {day: now.getDay(), min: now.getHours() * 60 + now.getMinutes()};
        }
    }

    /**
     * Whether a schedule is open at a moment. A range past midnight ends above 1440.
     *
     * @param {Array} hours
     * @param {{day: number, min: number}} now
     * @return {boolean}
     */
    function isOpenIn(hours, now) {
        var today = (hours && hours[now.day]) || [],
            yesterday = (hours && hours[(now.day + 6) % 7]) || [],
            i;

        for (i = 0; i < today.length; i++) {
            if (now.min >= today[i][0] && now.min < today[i][1]) {
                return true;
            }
        }
        for (i = 0; i < yesterday.length; i++) {
            if (yesterday[i][1] > DAY && now.min < yesterday[i][1] - DAY) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether an agent can be reached now.
     *
     * @param {Object} cfg
     * @param {Object} agent
     * @param {{day: number, min: number}} now
     * @return {boolean}
     */
    function isAgentOpen(cfg, agent, now) {
        if (agent.h === null || agent.h === undefined) {
            return true;
        }
        if (agent.h === 'g') {
            return cfg.off === 'ignore' ? true : isOpenIn(cfg.hours, now);
        }

        return isOpenIn(agent.h, now);
    }

    /**
     * Whether an agent has working hours that matter.
     *
     * @param {Object} cfg
     * @param {Object} agent
     * @return {boolean}
     */
    function hasHours(cfg, agent) {
        if (agent.h === null || agent.h === undefined) {
            return false;
        }

        return agent.h === 'g' ? cfg.off !== 'ignore' : true;
    }

    /**
     * Agent of the settings by id.
     *
     * @param {Object} cfg
     * @param {string|number} id
     * @return {Object|null}
     */
    function agentById(cfg, id) {
        var i;

        for (i = 0; i < cfg.agents.length; i++) {
            if (String(cfg.agents[i].id) === String(id)) {
                return cfg.agents[i];
            }
        }

        return null;
    }

    /**
     * Text of the chat for an agent, with the page placeholders filled in.
     *
     * @param {Object} cfg
     * @param {Object} agent
     * @return {string}
     */
    function messageFor(cfg, agent) {
        var text = agent && agent.t ? agent.t : cfg.text;

        text = text.replace(/\{page_url\}/g, window.location.href.split('#')[0])
            .replace(/\{page_title\}/g, document.title || '');

        return text.replace(/[ \t]{2,}/g, ' ').replace(/^\s+|\s+$/g, '');
    }

    /**
     * Put the current message into the address of a link.
     *
     * @param {Object} cfg
     * @param {Element} link
     * @return {void}
     */
    function prime(cfg, link) {
        var agent = agentById(cfg, link.getAttribute('data-agent-id')),
            text;

        if (!agent) {
            return;
        }
        text = messageFor(cfg, agent);
        link.setAttribute('href', text ? agent.u + '?text=' + encodeURIComponent(text) : agent.u);
    }

    /**
     * Whether the visitor accepted the cookie notice of the Cookie Consent module (eucookie).
     *
     * @return {boolean}
     */
    function consentGiven() {
        if (window.eucookieConsent === 'accepted') {
            return true;
        }

        return /(?:^|;\s*)eucookie_consent=accepted(?:;|$)/.test(document.cookie);
    }

    /**
     * Whether the browser storage may be used for the greeting.
     *
     * @param {Object} cfg
     * @return {boolean}
     */
    function storageAllowed(cfg) {
        return !cfg.cc || consentGiven();
    }

    /**
     * Whether the visitor already closed the greeting during this visit.
     *
     * @return {boolean}
     */
    function greetingClosed() {
        try {
            return window.sessionStorage.getItem(STORE_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    /**
     * Remember that the greeting was closed, when storage is allowed.
     *
     * @param {Object} cfg
     * @return {void}
     */
    function rememberGreeting(cfg) {
        if (!storageAllowed(cfg)) {
            return;
        }
        try {
            window.sessionStorage.setItem(STORE_KEY, '1');
        } catch (e) {
            return;
        }
    }

    /**
     * Open or close the agent list.
     *
     * @param {Object} st
     * @param {boolean} open
     * @param {boolean} focus
     * @return {void}
     */
    function setOpen(st, open, focus) {
        var panel = st.root.querySelector('[data-wamg-panel]'),
            toggle = st.root.querySelector('[data-wamg-toggle]'),
            first;

        if (!panel || !toggle) {
            return;
        }
        st.open = open;
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        st.root.classList.toggle('wamg--open', open);
        if (open) {
            if (st.bubble) {
                st.bubble.hidden = true;
            }
            first = panel.querySelector('[data-wamg-link]:not([hidden])');
            if (first && focus) {
                first.focus();
            }
        } else if (focus) {
            toggle.focus();
        }
    }

    /**
     * Show the greeting bubble once the chat is visible.
     *
     * @param {Object} st
     * @return {void}
     */
    function startGreeting(st) {
        var greet = st.cfg.greet;

        if (!st.bubble || !greet || st.greetingStarted || greetingClosed()) {
            return;
        }
        st.greetingStarted = true;
        window.setTimeout(function () {
            if (!st.shown || st.open || greetingClosed()) {
                return;
            }
            st.bubble.hidden = false;
        }, Math.max(0, parseInt(greet.d, 10) || 0) * 1000);
    }

    /**
     * Decide what is shown: visibility, agent states, notes and the target of the product button.
     *
     * @param {Object} st
     * @return {void}
     */
    function render(st) {
        var cfg = st.cfg,
            now = zonedNow(cfg.tz),
            open = {},
            anyOpen = false,
            offline,
            hide,
            firstOpen = null,
            i,
            agent,
            nodes,
            node,
            note;

        for (i = 0; i < cfg.agents.length; i++) {
            agent = cfg.agents[i];
            open[agent.id] = isAgentOpen(cfg, agent, now);
            if (open[agent.id]) {
                anyOpen = true;
                firstOpen = firstOpen || agent;
            }
        }
        offline = !anyOpen && cfg.off !== 'ignore';
        hide = !st.consent || !st.delayDone || (offline && cfg.off === 'hide');

        st.root.classList.toggle('wamg--offline', offline && !hide);
        nodes = st.root.querySelectorAll('.wamg__agent');
        for (i = 0; i < nodes.length; i++) {
            node = nodes[i];
            agent = agentById(cfg, node.getAttribute('data-agent-id'));
            if (!agent) {
                continue;
            }
            node.classList.toggle('is-offline', !open[agent.id]);
            node.hidden = !open[agent.id] && anyOpen && cfg.offAgents === 'hide';
            note = node.querySelector('[data-wamg-status]');
            if (note) {
                note.textContent = hasHours(cfg, agent) ? (open[agent.id] ? cfg.l.on : cfg.l.off) : '';
            }
        }
        note = st.root.querySelector('[data-wamg-offnote]');
        if (note) {
            note.textContent = offline && cfg.note ? cfg.note : '';
            note.hidden = !(offline && cfg.note);
        }
        note = st.root.querySelector('[data-wamg-note]');
        if (note) {
            note.textContent = offline && cfg.note ? cfg.note : '';
            note.hidden = !(offline && cfg.note);
        }
        if (cfg.m === 'inline' && cfg.pick === 'first') {
            node = st.root.querySelector('.wamg__btn[data-wamg-link]');
            agent = firstOpen || cfg.agents[0];
            if (node && agent) {
                node.setAttribute('data-agent-id', agent.id);
            }
        }
        nodes = st.root.querySelectorAll('[data-wamg-link]');
        for (i = 0; i < nodes.length; i++) {
            prime(cfg, nodes[i]);
        }

        st.root.classList.remove('wamg--pending');
        st.root.hidden = hide;
        st.shown = !hide;
        if (hide && st.open) {
            setOpen(st, false, false);
        }
        if (st.shown) {
            startGreeting(st);
        }
    }

    /**
     * Follow the cookie notice: the chat is shown once the visitor accepted it, and hidden again when the
     * choice is withdrawn. Both events of the Cookie Consent module are understood.
     *
     * @param {Object} st
     * @return {void}
     */
    function watchConsent(st) {
        function sync() {
            st.consent = consentGiven();
            render(st);
        }

        if (!st.cfg.consent) {
            return;
        }
        st.consent = consentGiven();
        document.addEventListener('eucookie:consent', function (event) {
            var detail = event.detail || {};

            st.consent = typeof detail.granted !== 'undefined' ? !!detail.granted : consentGiven();
            render(st);
        });
        document.addEventListener('eucookieConsent', function (event) {
            var detail = event.detail || {};

            st.consent = detail.consent === 'accepted';
            render(st);
        });
        window.setTimeout(sync, 0);
    }

    /**
     * Tell a tag manager that a chat was opened, when the setting is on.
     *
     * @param {Object} st
     * @param {Element} link
     * @return {void}
     */
    function track(st, link) {
        var agent;

        if (!st.cfg.dl) {
            return;
        }
        agent = agentById(st.cfg, link.getAttribute('data-agent-id'));
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({
            event: 'whatsapp_chat_click',
            whatsapp_agent: agent ? agent.n : '',
            whatsapp_placement: st.cfg.m,
            whatsapp_page: window.location.pathname
        });
    }

    /**
     * Set up one chat element.
     *
     * @param {Element} root
     * @return {void}
     */
    function init(root) {
        var cfg = readConfig(root),
            st,
            needsClock;

        if (cfg && cfg.m !== 'floating' && root.parentElement && window.getComputedStyle) {
            // A flex row that never wraps (Classic add to cart row) would push the button off a narrow screen.
            var hostStyle = window.getComputedStyle(root.parentElement);
            if (hostStyle.display.indexOf('flex') !== -1 && hostStyle.flexWrap === 'nowrap'
                && (' ' + root.parentElement.className + ' ').indexOf(' wamg-host-wrap ') === -1) {
                root.parentElement.className += ' wamg-host-wrap';
            }
        }
        if (!cfg || !cfg.agents || !cfg.agents.length || root.getAttribute('data-wamg-ready')) {
            return;
        }
        root.setAttribute('data-wamg-ready', '1');
        st = {
            root: root,
            cfg: cfg,
            consent: true,
            delayDone: !cfg.delay,
            open: false,
            shown: false,
            bubble: root.querySelector('[data-wamg-bubble]'),
            greetingStarted: false
        };
        states.push(st);

        root.addEventListener('click', function (event) {
            var target = event.target,
                link = target.closest ? target.closest('[data-wamg-link]') : null;

            if (link) {
                prime(cfg, link);
                track(st, link);
                if (st.open) {
                    setOpen(st, false, false);
                }

                return;
            }
            if (target.closest && target.closest('[data-wamg-toggle]')) {
                setOpen(st, !st.open, st.open ? false : true);
            } else if (target.closest && target.closest('[data-wamg-close]')) {
                setOpen(st, false, true);
            } else if (target.closest && target.closest('[data-wamg-bubble-close]')) {
                st.bubble.hidden = true;
                rememberGreeting(cfg);
            } else if (target.closest && target.closest('[data-wamg-bubble-open]')) {
                st.bubble.hidden = true;
                rememberGreeting(cfg);
                if (root.querySelector('[data-wamg-toggle]')) {
                    setOpen(st, true, true);
                } else if (root.querySelector('[data-wamg-link]')) {
                    root.querySelector('[data-wamg-link]').click();
                }
            }
        });
        root.addEventListener('focusout', function (event) {
            if (st.open && event.relatedTarget && !root.contains(event.relatedTarget)) {
                setOpen(st, false, false);
            }
        });

        watchConsent(st);
        render(st);
        if (cfg.delay) {
            window.setTimeout(function () {
                st.delayDone = true;
                render(st);
            }, cfg.delay * 1000);
        }
        needsClock = cfg.off !== 'ignore' || cfg.agents.some(function (agent) {
            return agent.h && agent.h !== 'g';
        });
        if (needsClock) {
            window.setInterval(function () {
                render(st);
            }, 60000);
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' && event.key !== 'Esc') {
            return;
        }
        states.forEach(function (st) {
            if (st.open) {
                setOpen(st, false, true);
            }
        });
    });
    document.addEventListener('click', function (event) {
        states.forEach(function (st) {
            if (st.open && !st.root.contains(event.target)) {
                setOpen(st, false, false);
            }
        });
    });

    function start() {
        var roots = document.querySelectorAll('[data-wamg]'),
            i;

        for (i = 0; i < roots.length; i++) {
            init(roots[i]);
        }
    }

    function watchNewNodes() {
        var timer = null;

        if (typeof window.MutationObserver !== 'function') {
            return;
        }
        new window.MutationObserver(function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(start, 50);
        }).observe(document.body, {childList: true, subtree: true});
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            start();
            watchNewNodes();
        });
    } else {
        start();
        watchNewNodes();
    }
}());
