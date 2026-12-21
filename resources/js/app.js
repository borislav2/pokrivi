// Lightweight site behaviour: menus, lightbox and (consent-neutral) event tracking helper.
(function () {
    'use strict';

    var body = document.body;

    /* ---- Consent + tracking --------------------------------------------------
       Nothing is loaded or pushed until the visitor consents. Events contain
       page, service slug and button position only - never personal data. ---- */
    var cfgEl = document.getElementById('pb-analytics');
    var cfg = null;
    try { cfg = cfgEl ? JSON.parse(cfgEl.textContent) : null; } catch (e) { cfg = null; }
    var KEY = 'pb_consent';
    var consent = { analytics: false, marketing: false };
    var loaded = false;

    function readConsent() {
        try {
            var raw = JSON.parse(window.localStorage.getItem(KEY) || 'null');
            if (raw && cfg && raw.v === cfg.v) { return raw; }
        } catch (e) { /* storage unavailable: treat as undecided */ }
        return null;
    }
    function saveConsent(analytics, marketing) {
        consent = { analytics: !!analytics, marketing: !!marketing };
        try { window.localStorage.setItem(KEY, JSON.stringify({ v: cfg.v, a: consent.analytics, m: consent.marketing })); } catch (e) { /* ignore */ }
        applyConsent();
    }
    function g(arg0, arg1, arg2) { window.dataLayer = window.dataLayer || []; window.dataLayer.push(arguments); }

    function loadTags() {
        if (loaded || !cfg || !(consent.analytics || consent.marketing)) { return; }
        loaded = true;
        var s = document.createElement('script');
        s.async = true;
        if (cfg.gtm) {
            window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
            s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(cfg.gtm);
        } else if (cfg.ga4) {
            s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga4);
            g('js', new Date());
            g('config', cfg.ga4, { allow_google_signals: false });
        } else { return; }
        document.head.appendChild(s);
    }

    function clearGoogleCookies() {
        var host = location.hostname.split('.');
        var domains = ['', location.hostname, '.' + location.hostname];
        if (host.length > 2) { domains.push('.' + host.slice(-2).join('.')); }
        document.cookie.split(';').forEach(function (c) {
            var name = c.split('=')[0].trim();
            if (/^(_ga|_gid|_gat|_gcl)/.test(name)) {
                domains.forEach(function (d) {
                    document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (d ? '; domain=' + d : '');
                });
            }
        });
    }

    function applyConsent() {
        if (!cfg) { return; }
        var an = consent.analytics ? 'granted' : 'denied';
        var mk = consent.marketing ? 'granted' : 'denied';
        g('consent', 'update', { analytics_storage: an, ad_storage: mk, ad_user_data: mk, ad_personalization: mk });
        if (cfg.ga4) { window['ga-disable-' + cfg.ga4] = !consent.analytics; }
        if (consent.analytics || consent.marketing) { loadTags(); }
        else if (loaded) {
            // Withdrawn after the tag was loaded: remove Google cookies and reload so the tag is no longer in the page.
            clearGoogleCookies();
            window.setTimeout(function () { window.location.reload(); }, 150);
        }
    }

    function track(name, params) {
        if (!cfg || !consent.analytics) { return; }
        window.dataLayer = window.dataLayer || [];
        var data = { event: name, page: body.dataset.page || '', service: body.dataset.service || '' };
        for (var k in params) { data[k] = params[k]; }
        window.dataLayer.push(data);
    }
    window.pokriviTrack = track;

    var banner = document.getElementById('consent-banner');
    if (cfg && banner) {
        var stored = readConsent();
        var chkA = document.getElementById('consent-analytics');
        var chkM = document.getElementById('consent-marketing');
        var settings = document.getElementById('consent-settings');
        var settingsBtn = banner.querySelector('[data-consent="settings"]');
        var actions = document.getElementById('consent-actions');
        var showBanner = function (withSettings) {
            chkA.checked = consent.analytics; chkM.checked = consent.marketing;
            banner.classList.remove('hidden');
            if (withSettings) {
                settings.classList.remove('hidden'); actions.classList.add('hidden');
                chkA.focus();
            } else {
                settings.classList.add('hidden'); actions.classList.remove('hidden');
            }
            settingsBtn.setAttribute('aria-expanded', String(!!withSettings));
        };
        var hideBanner = function () { banner.classList.add('hidden'); };

        if (stored) { consent = { analytics: !!stored.a, marketing: !!stored.m }; applyConsent(); } else { showBanner(false); }

        document.addEventListener('click', function (e) {
            var c = e.target.closest('[data-consent]');
            if (!c) { return; }
            var action = c.getAttribute('data-consent');
            if (action === 'accept') { saveConsent(true, true); hideBanner(); }
            else if (action === 'reject') { saveConsent(false, false); hideBanner(); }
            else if (action === 'settings') { showBanner(true); }
            else if (action === 'save') { saveConsent(chkA.checked, chkM.checked); hideBanner(); }
            else if (action === 'open') { showBanner(true); }
        });
    }

    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-track]');
        if (el) { track(el.getAttribute('data-track'), { position: el.getAttribute('data-pos') || '' }); }
    });

    if (body.dataset.service) { track('service_view', {}); }

    /* ---- Mobile menu ---- */
    var btn = document.getElementById('menu-btn');
    var menu = document.getElementById('mobile-menu');
    if (btn && menu) {
        btn.addEventListener('click', function () {
            var hidden = menu.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', String(!hidden));
            btn.setAttribute('aria-label', hidden ? 'Отвори менюто' : 'Затвори менюто');
        });
    }

    /* ---- Services dropdown (click, hover and keyboard) ---- */
    document.querySelectorAll('[data-dropdown]').forEach(function (dd) {
        var toggle = dd.querySelector('[data-dropdown-toggle]');
        var panel = dd.querySelector('[data-dropdown-panel]');
        function set(open) {
            panel.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', String(open));
        }
        toggle.addEventListener('click', function () { set(panel.classList.contains('hidden')); });
        dd.addEventListener('mouseenter', function () { set(true); });
        dd.addEventListener('mouseleave', function () { set(false); });
        dd.addEventListener('focusout', function (e) { if (!dd.contains(e.relatedTarget)) { set(false); } });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !panel.classList.contains('hidden')) { set(false); toggle.focus(); }
        });
        document.addEventListener('click', function (e) { if (!dd.contains(e.target)) { set(false); } });
    });

    /* ---- Lightbox ---- */
    var dlg = document.getElementById('lightbox');
    if (dlg && typeof dlg.showModal === 'function') {
        var img = document.getElementById('lightbox-img');
        var count = document.getElementById('lightbox-count');
        var items = [], idx = 0;

        var show = function (i) {
            idx = (i + items.length) % items.length;
            img.src = items[idx].href;
            img.alt = items[idx].getAttribute('data-alt') || '';
            count.textContent = (idx + 1) + ' / ' + items.length;
        };

        document.addEventListener('click', function (e) {
            var a = e.target.closest('a[data-lightbox]');
            if (a) {
                e.preventDefault();
                var group = a.getAttribute('data-lightbox');
                items = Array.prototype.filter.call(
                    document.querySelectorAll('a[data-lightbox="' + group + '"]'),
                    function (el) { return !el.closest('[hidden]'); }
                );
                show(items.indexOf(a));
                dlg.showModal();
                track('gallery_open', { position: group });
                return;
            }
            var control = e.target.closest('[data-lb]');
            if (control && dlg.contains(control)) {
                var action = control.getAttribute('data-lb');
                if (action === 'close') { dlg.close(); }
                if (action === 'prev') { show(idx - 1); }
                if (action === 'next') { show(idx + 1); }
            } else if (e.target === dlg || e.target.id === 'lightbox-stage') {
                dlg.close();
            }
        });
        dlg.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { show(idx - 1); }
            if (e.key === 'ArrowRight') { show(idx + 1); }
        });
        dlg.addEventListener('close', function () { img.removeAttribute('src'); });
    }

    /* ---- Gallery filters ---- */
    var chips = document.querySelectorAll('.filter-chip');
    var tiles = document.querySelectorAll('.gallery-item');
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            var f = chip.getAttribute('data-filter');
            chips.forEach(function (c) { c.setAttribute('aria-pressed', String(c === chip)); });
            tiles.forEach(function (t) { t.hidden = f !== 'all' && t.getAttribute('data-cat') !== f; });
        });
    });

    /* ---- Form events (names of fields only, never values) ---- */
    var form = document.getElementById('inquiry-form');
    if (form) {
        var started = false;
        form.addEventListener('focusin', function () {
            if (!started) { started = true; track('form_start', {}); }
        });
        var errs = document.getElementById('inquiry-errors');
        if (errs) { track('form_error', { fields: errs.getAttribute('data-fields') || '' }); }
    }

    /* ---- generate_lead: only on the one-shot thank-you page shown after the server accepted the inquiry ---- */
    var lead = document.querySelector('[data-lead="1"]');
    if (lead) {
        var sent = false;
        try { sent = window.sessionStorage.getItem('pb_lead_sent') === lead.getAttribute('data-lead-id'); } catch (e) { /* ignore */ }
        if (!sent) {
            track('generate_lead', {});
            try { window.sessionStorage.setItem('pb_lead_sent', lead.getAttribute('data-lead-id')); } catch (e) { /* ignore */ }
        }
    }
})();
