/* =====================================================================
   Desktop menu bar dock: drag the menu bar to the top / bottom / left / right edge
   (like the Windows taskbar). Right-click the bar to lock / unlock it or pick a side.
   Saved per browser (localStorage). Only >= 1200px (theme keeps the menu horizontal there).
   CSS: mobile-ui.css section 28. Early class on page load: layouts/header.blade.php.
   Dropdown placement per side: desktop-nav.js (place / placeSub).
   ===================================================================== */
(function () {
    'use strict';

    var DESKTOP = window.matchMedia('(min-width: 1200px)');
    var KEY_DOCK = 'meskey.navDock';
    var KEY_LOCK = 'meskey.navLocked';
    var DOCKS = ['top', 'bottom', 'left', 'right'];
    var LABELS = { top: 'Top', bottom: 'Bottom', left: 'Left', right: 'Right' };
    var ICONS = { top: 'ft-arrow-up', bottom: 'ft-arrow-down', left: 'ft-arrow-left', right: 'ft-arrow-right' };
    var SIDE_W = 236;   // left / right bar width
    var DRAG_MIN = 6;   // px before a press becomes a drag

    function store(key, val) {
        try {
            if (val === null) localStorage.removeItem(key); else localStorage.setItem(key, val);
        } catch (e) {}
    }
    function read(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    function bar() { return document.querySelector('body.horizontal-menu .header-navbar.navbar-horizontal'); }
    function header() { return document.querySelector('nav.header-navbar'); }

    function getDock() {
        var c = document.body.classList;
        if (c.contains('nd-bottom')) return 'bottom';
        if (c.contains('nd-left')) return 'left';
        if (c.contains('nd-right')) return 'right';
        return 'top';
    }
    function isLocked() { return document.body.classList.contains('nd-locked'); }

    // Sizes used by the CSS and the drop preview
    var topBarH = 0;
    function measure() {
        var h = header(), b = bar();
        var root = document.documentElement.style;
        if (h) root.setProperty('--nd-top', Math.round(h.getBoundingClientRect().height) + 'px');
        if (b && (getDock() === 'top' || getDock() === 'bottom')) {
            topBarH = Math.round(b.getBoundingClientRect().height) || topBarH;
            if (topBarH) root.setProperty('--nd-bar-h', topBarH + 'px');
        }
        root.setProperty('--nd-side-w', SIDE_W + 'px');
    }

    function closeMenus() {
        // desktop-nav.js closes pinned / open dropdowns on Escape
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        var open = document.querySelectorAll('#main-menu-navigation li.show');
        for (var i = 0; i < open.length; i++) open[i].classList.remove('show');
    }

    function setDock(dock) {
        if (DOCKS.indexOf(dock) < 0) dock = 'top';
        closeMenus();
        var c = document.body.classList;
        c.remove('nd-bottom', 'nd-left', 'nd-right');
        if (dock !== 'top') c.add('nd-' + dock);
        store(KEY_DOCK, dock === 'top' ? null : dock);
        measure();
        window.dispatchEvent(new CustomEvent('meskey:navdock', { detail: { dock: dock } }));
    }

    function setLocked(on) {
        document.body.classList.toggle('nd-locked', !!on);
        store(KEY_LOCK, on ? '1' : null);
    }

    // ---------- grip (drag handle) ----------
    function ensureGrip() {
        var b = bar();
        if (!b || b.querySelector(':scope > .nd-grip')) return;
        var g = document.createElement('div');
        g.className = 'nd-grip';
        g.title = 'Drag to move the menu bar (right-click for options)';
        g.innerHTML = '<i class="fa fa-ellipsis-v"></i>';
        b.insertBefore(g, b.firstChild);
    }

    // ---------- drag ----------
    var drag = null, preview = null;

    // Nearest screen edge to the pointer (screen split by its diagonals, like the taskbar)
    function edgeAt(x, y) {
        var w = window.innerWidth, h = window.innerHeight;
        var d = { top: y / h, bottom: 1 - y / h, left: x / w, right: 1 - x / w };
        var best = 'top';
        for (var k in d) if (d[k] < d[best]) best = k;
        return best;
    }

    function previewRect(dock) {
        var w = window.innerWidth, h = window.innerHeight;
        var top = header() ? Math.round(header().getBoundingClientRect().bottom) : 60;
        var barH = topBarH || 56;
        if (dock === 'bottom') return { left: 4, top: h - barH - 4, width: w - 8, height: barH };
        if (dock === 'left') return { left: 4, top: top + 4, width: SIDE_W, height: h - top - 8 };
        if (dock === 'right') return { left: w - SIDE_W - 4, top: top + 4, width: SIDE_W, height: h - top - 8 };
        return { left: 4, top: top + 4, width: w - 8, height: barH };
    }

    function showPreview(dock) {
        if (!preview) {
            preview = document.createElement('div');
            preview.className = 'nd-preview';
            preview.innerHTML = '<span></span>';
            document.body.appendChild(preview);
        }
        var r = previewRect(dock);
        preview.style.left = r.left + 'px';
        preview.style.top = r.top + 'px';
        preview.style.width = r.width + 'px';
        preview.style.height = r.height + 'px';
        preview.firstChild.textContent = 'Dock to ' + LABELS[dock].toLowerCase();
    }

    function removePreview() {
        if (preview && preview.parentNode) preview.parentNode.removeChild(preview);
        preview = null;
    }

    // Press on the grip or on an empty part of the bar (not on a menu item)
    function canStartDrag(e) {
        if (!DESKTOP.matches || isLocked() || e.button !== 0) return false;
        var t = e.target;
        if (!t.closest || !t.closest('body.horizontal-menu .header-navbar.navbar-horizontal')) return false;
        if (t.closest('.nd-grip')) return true;
        if (t.closest('#main-menu-navigation > li, .nav-scroll-btn, .dropdown-menu, a, button, input, select')) return false;
        // press on a scrollbar: let it scroll
        if (e.offsetX >= t.clientWidth || e.offsetY >= t.clientHeight) return false;
        return true;
    }

    function onDown(e) {
        if (!canStartDrag(e)) return;
        drag = { x: e.clientX, y: e.clientY, active: false, dock: getDock() };
        if (e.target.closest('.nd-grip')) e.preventDefault();
    }

    function onMove(e) {
        if (!drag) return;
        if (!drag.active) {
            if (Math.abs(e.clientX - drag.x) < DRAG_MIN && Math.abs(e.clientY - drag.y) < DRAG_MIN) return;
            drag.active = true;
            closeMenus();
            document.body.classList.add('nd-dragging');
        }
        e.preventDefault();
        drag.dock = edgeAt(e.clientX, e.clientY);
        showPreview(drag.dock);
    }

    function endDrag(apply) {
        if (!drag) return;
        var d = drag;
        drag = null;
        document.body.classList.remove('nd-dragging');
        removePreview();
        if (apply && d.active && d.dock !== getDock()) setDock(d.dock);
        if (d.active) {
            // no click on whatever was under the pointer
            var stop = function (ev) { ev.stopPropagation(); ev.preventDefault(); };
            document.addEventListener('click', stop, true);
            setTimeout(function () { document.removeEventListener('click', stop, true); }, 0);
        }
    }

    document.addEventListener('mousedown', onDown, true);
    document.addEventListener('mousemove', onMove, true);
    document.addEventListener('mouseup', function () { endDrag(true); }, true);
    window.addEventListener('blur', function () { endDrag(false); });

    // ---------- right-click menu ----------
    var ctx = null;

    function closeCtx() {
        if (ctx && ctx.parentNode) ctx.parentNode.removeChild(ctx);
        ctx = null;
    }

    function item(icon, text, opts) {
        var b = document.createElement('button');
        b.type = 'button';
        b.innerHTML = '<i class="' + icon + '"></i><span></span>';
        b.lastChild.textContent = text;
        if (opts.on) b.classList.add('is-on');
        if (opts.disabled) b.disabled = true;
        b.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            closeCtx();
            opts.run();
        });
        return b;
    }

    function openCtx(x, y) {
        closeCtx();
        var locked = isLocked(), dock = getDock();
        ctx = document.createElement('div');
        ctx.className = 'nd-ctx';
        ctx.setAttribute('role', 'menu');

        ctx.appendChild(item(locked ? 'ft-lock' : 'ft-unlock', locked ? 'Unlock the menu bar' : 'Lock the menu bar', {
            on: locked,
            run: function () { setLocked(!locked); }
        }));

        var sep = document.createElement('div');
        sep.className = 'nd-ctx-sep';
        ctx.appendChild(sep);

        var label = document.createElement('div');
        label.className = 'nd-ctx-label';
        label.textContent = locked ? 'Position (unlock to change)' : 'Position';
        ctx.appendChild(label);

        DOCKS.forEach(function (d) {
            ctx.appendChild(item(d === dock ? 'ft-check' : ICONS[d], 'Dock to ' + LABELS[d].toLowerCase(), {
                on: d === dock,
                disabled: locked || d === dock,
                run: function () { setDock(d); }
            }));
        });

        document.body.appendChild(ctx);
        // keep inside the screen
        var w = ctx.offsetWidth, h = ctx.offsetHeight;
        ctx.style.left = Math.max(8, Math.min(x, window.innerWidth - w - 8)) + 'px';
        ctx.style.top = Math.max(8, Math.min(y, window.innerHeight - h - 8)) + 'px';
    }

    document.addEventListener('contextmenu', function (e) {
        if (!DESKTOP.matches || !e.target.closest) return;
        if (!e.target.closest('body.horizontal-menu .header-navbar.navbar-horizontal')) return;
        // keep the browser menu on real links (open in new tab etc.)
        var a = e.target.closest('a[href]');
        if (a && !/^\s*(javascript:|#)/i.test(a.getAttribute('href') || '')) return;
        e.preventDefault();
        closeMenus();
        openCtx(e.clientX, e.clientY);
    });

    document.addEventListener('mousedown', function (e) {
        if (ctx && !ctx.contains(e.target)) closeCtx();
    }, true);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { closeCtx(); endDrag(false); }
    });
    window.addEventListener('resize', function () { closeCtx(); measure(); });
    window.addEventListener('scroll', closeCtx, { passive: true });

    // ---------- start ----------
    function start() {
        var saved = read(KEY_DOCK);
        var c = document.body.classList;
        c.remove('nd-bottom', 'nd-left', 'nd-right');
        if (saved === 'bottom' || saved === 'left' || saved === 'right') c.add('nd-' + saved);
        c.toggle('nd-locked', read(KEY_LOCK) === '1');
        ensureGrip();
        measure();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
    window.addEventListener('load', function () { ensureGrip(); measure(); });
    // theme may rebuild the bar when the layout changes
    function onLayoutChange() { setTimeout(function () { ensureGrip(); measure(); }, 300); }
    if (DESKTOP.addEventListener) DESKTOP.addEventListener('change', onLayoutChange);
    else if (DESKTOP.addListener) DESKTOP.addListener(onLayoutChange);

    window.meskeyNavDock = { get: getDock, set: setDock, lock: setLocked, isLocked: isLocked };
})();
