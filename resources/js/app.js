// Lightweight site behaviour: menus, lightbox and (consent-neutral) event tracking helper.
(function () {
    'use strict';

    var body = document.body;

    /* ---- Tracking: pushes to window.dataLayer only. No third-party loader is
       included; connect GTM/GA only after consent + IDs are configured (docs/TRACKING.md). ---- */
    function track(name, params) {
        window.dataLayer = window.dataLayer || [];
        var data = { event: name, page: body.dataset.page || '', service: body.dataset.service || '' };
        for (var k in params) { data[k] = params[k]; }
        window.dataLayer.push(data);
    }
    window.pokriviTrack = track;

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
        if (errs) {
            track('form_error', { fields: Array.prototype.map.call(document.querySelectorAll('[aria-invalid="true"]'), function (n) { return n.name; }).join(',') });
        }
    }

    /* ---- generate_lead: only on the one-shot thank-you page shown after the server accepted the inquiry ---- */
    var lead = document.querySelector('[data-lead]');
    if (lead) { track('generate_lead', {}); }
})();
