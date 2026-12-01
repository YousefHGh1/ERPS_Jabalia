(function () {
    'use strict';

    var KEY = 'erp_layout';
    var VALID = ['sidebar', 'topbar', 'mini', 'light', 'compact', 'floating'];
    var ENDPOINT = '/user/layout';
    var root = document.documentElement;

    function current() {
        var l = root.getAttribute('data-layout');
        return VALID.indexOf(l) > -1 ? l : 'sidebar';
    }

    function isTop(l) { return l === 'topbar' || l === 'compact'; }

    function syncBody(layout, prev) {
        var b = document.body;
        if (!b) return;
        if (layout === 'mini') b.classList.add('aside-minimize');
        else if (prev === 'mini') b.classList.remove('aside-minimize');
    }

    function syncOffsets() {
        var h = document.getElementById('kt_header');
        var a = document.getElementById('kt_aside');
        if (h && h.offsetHeight) root.style.setProperty('--hdr-h', h.offsetHeight + 'px');
        if (a && isTop(current()) && window.innerWidth >= 992) {
            root.style.setProperty('--topnav-h', a.offsetHeight + 'px');
        } else {
            root.style.removeProperty('--topnav-h');
        }
    }

    function updateButtons(active) {
        document.querySelectorAll('[data-layout-option]').forEach(function (btn) {
            var on = btn.getAttribute('data-layout-option') === active;
            btn.classList.toggle('active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    function persist(layout) {
        try { localStorage.setItem(KEY, layout); } catch (e) {}
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (!meta) return;
        fetch(ENDPOINT, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': meta.getAttribute('content'),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ layout: layout })
        }).catch(function () {});
    }

    function apply(layout, save) {
        if (VALID.indexOf(layout) === -1) layout = 'sidebar';
        var prev = current();
        root.setAttribute('data-layout', layout);
        syncBody(layout, prev);
        updateButtons(layout);
        syncOffsets();
        if (save) persist(layout);
    }

    function initDropdown() {
        var toggle = document.getElementById('layoutThemeToggle');
        var dd = document.getElementById('layoutThemeDropdown');
        if (!toggle || !dd) return;

        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            dd.classList.toggle('show');
        });
        document.addEventListener('click', function (e) {
            if (!dd.contains(e.target) && !toggle.contains(e.target)) dd.classList.remove('show');
        });
        dd.querySelectorAll('[data-layout-option]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                apply(btn.getAttribute('data-layout-option'), true);
                dd.classList.remove('show');
            });
        });
    }

    function init() {
        apply(current(), false);
        initDropdown();

        var a = document.getElementById('kt_aside');
        var h = document.getElementById('kt_header');
        if (window.ResizeObserver) {
            var ro = new ResizeObserver(syncOffsets);
            if (a) ro.observe(a);
            if (h) ro.observe(h);
        }
        window.addEventListener('resize', syncOffsets);
        window.addEventListener('load', syncOffsets);
    }

    window.LayoutSwitcher = { apply: function (l) { apply(l, true); }, current: current, VALID: VALID };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();