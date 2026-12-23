/* =====================================================================
   Desktop menu bar dock: right-click the menu bar to move it to the top / bottom /
   left / right, or to lock / unlock it (no drag).
   Saved per browser (localStorage). Only >= 1200px (theme keeps the menu horizontal there).
   CSS: mobile-ui.css section 28. Early class on page load: layouts/header.blade.php.
   Dropdown placement per side: desktop-nav.js (place / placeSub).
   ===================================================================== */
(function () {
    'use strict';

    var DESKTOP = window.matchMedia('(min-width: 1200px)');
    var KEY_DOCK = 'meskey.navDock';
    var KEY_LOCK = 'meskey.navLocked';
    var KEY_COLLAPSED = 'meskey.navCollapsed';
    var DOCKS = ['top', 'bottom', 'left', 'right'];
    var LABELS = { top: 'Top', bottom: 'Bottom', left: 'Left', right: 'Right' };
    var ICONS = { top: 'ft-arrow-up', bottom: 'ft-arrow-down', left: 'ft-arrow-left', right: 'ft-arrow-right' };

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

    // Sizes used by the CSS
    var topBarH = 0;
    function measure() {
        var h = header(), b = bar();
        var root = document.documentElement.style;
        if (h) root.setProperty('--nd-top', Math.round(h.getBoundingClientRect().height) + 'px');
        if (b && (getDock() === 'top' || getDock() === 'bottom')) {
            topBarH = Math.round(b.getBoundingClientRect().height) || topBarH;
            if (topBarH) root.setProperty('--nd-bar-h', topBarH + 'px');
        }
    }

    function closeMenus() {
        // desktop-nav.js closes pinned / open dropdowns on Escape
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        var open = document.querySelectorAll('#main-menu-navigation li.show');
        for (var i = 0; i < open.length; i++) open[i].classList.remove('show');
    }

    // ---------- genie move: the bar goes into a glowing "lamp" and comes out at the new side ----------
    // Drawn on a canvas each frame: a curved stream from the lamp that widens into the bar.
    var REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)');
    var genie = null;

    function rectOf(el) {
        var r = el.getBoundingClientRect();
        return { left: r.left, top: r.top, width: r.width, height: r.height };
    }

    function ease(x) { return x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2; }
    function clamp01(x) { return x < 0 ? 0 : (x > 1 ? 1 : x); }

    // Slices of the bar along its long side; each slice travels from the lamp on a curve.
    function slices(rect, lamp, n) {
        var horizontal = rect.width >= rect.height;
        var list = [], minD = Infinity, maxD = 0, i, u, c, d;
        for (i = 0; i < n; i++) {
            u = i / (n - 1);
            c = horizontal
                ? { x: rect.left + u * rect.width, y: rect.top + rect.height / 2 }
                : { x: rect.left + rect.width / 2, y: rect.top + u * rect.height };
            d = Math.hypot(c.x - lamp.x, c.y - lamp.y);
            minD = Math.min(minD, d);
            maxD = Math.max(maxD, d);
            list.push({ c: c, d: d });
        }
        var half = (horizontal ? rect.height : rect.width) / 2;
        var axis = horizontal ? { x: 0, y: 1 } : { x: 1, y: 0 };
        for (i = 0; i < n; i++) {
            var s = list[i];
            s.order = maxD > minD ? (s.d - minD) / (maxD - minD) : 0;
            // curve control point: side-swept, like smoke from a spout
            var mx = (lamp.x + s.c.x) / 2, my = (lamp.y + s.c.y) / 2;
            var dx = s.c.x - lamp.x, dy = s.c.y - lamp.y;
            s.k = { x: mx - dy * 0.35, y: my + dx * 0.35 };
            s.half = half;
            s.axis = axis;
        }
        return list;
    }

    // p = 0: all in the lamp, p = 1: the full bar
    function drawStream(ctx, list, lamp, p) {
        var LAG = 0.55, pts = [], i;
        for (i = 0; i < list.length; i++) {
            var s = list[i];
            var t = ease(clamp01((p - s.order * LAG) / (1 - LAG)));
            var a = 1 - t;
            var x = a * a * lamp.x + 2 * a * t * s.k.x + t * t * s.c.x;
            var y = a * a * lamp.y + 2 * a * t * s.k.y + t * t * s.c.y;
            var w = Math.max(1.2, s.half * Math.pow(t, 0.9));
            pts.push({ x1: x - s.axis.x * w, y1: y - s.axis.y * w, x2: x + s.axis.x * w, y2: y + s.axis.y * w });
        }
        ctx.beginPath();
        for (i = 0; i < pts.length - 1; i++) {
            var p1 = pts[i], p2 = pts[i + 1];
            ctx.moveTo(p1.x1, p1.y1);
            ctx.lineTo(p2.x1, p2.y1);
            ctx.lineTo(p2.x2, p2.y2);
            ctx.lineTo(p1.x2, p1.y2);
            ctx.closePath();
        }
        ctx.fill();
    }

    function genieMove(from, to, el) {
        if (!window.requestAnimationFrame) return;
        if (genie) genie.stop();

        var dpr = window.devicePixelRatio || 1;
        var W = window.innerWidth, H = window.innerHeight;
        var canvas = document.createElement('canvas');
        canvas.className = 'nd-genie';
        canvas.width = W * dpr;
        canvas.height = H * dpr;
        document.body.appendChild(canvas);
        var ctx = canvas.getContext('2d');
        if (!ctx) { canvas.remove(); return; }
        ctx.scale(dpr, dpr);

        var dark = document.body.classList.contains('layout-dark');
        var grad = ctx.createLinearGradient(0, 0, W, H);
        grad.addColorStop(0, dark ? '#0f1c40' : '#233f88');
        grad.addColorStop(0.5, dark ? '#152a5e' : '#27489a');
        grad.addColorStop(1, dark ? '#1b3576' : '#2f5cc4');

        // the lamp: centre of the screen, a little low
        var lamp = { x: W / 2, y: H * 0.58 };
        var outList = slices(from, lamp, 48);
        var inList = slices(to, lamp, 48);
        var IN = 380, PAUSE = 90, OUT = 650, total = IN + PAUSE + OUT;
        var start = null, raf = 0, done = false;

        el.style.opacity = '0';

        function glow(strength) {
            if (strength <= 0) return;
            var r = 34 * strength + 6;
            var g = ctx.createRadialGradient(lamp.x, lamp.y, 0, lamp.x, lamp.y, r);
            g.addColorStop(0, 'rgba(255, 255, 255, ' + (0.95 * strength) + ')');
            g.addColorStop(0.35, 'rgba(120, 160, 255, ' + (0.7 * strength) + ')');
            g.addColorStop(1, 'rgba(47, 92, 196, 0)');
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(lamp.x, lamp.y, r, 0, Math.PI * 2);
            ctx.fill();
        }

        function step(ts) {
            if (start === null) start = ts;
            var e = ts - start;
            ctx.clearRect(0, 0, W, H);
            ctx.fillStyle = grad;
            ctx.shadowColor = dark ? 'rgba(0, 0, 0, .55)' : 'rgba(47, 92, 196, .55)';
            ctx.shadowBlur = 18;

            var lampGlow;
            if (e < IN) {
                drawStream(ctx, outList, lamp, 1 - e / IN);   // old bar goes into the lamp
                lampGlow = e / IN;
            } else if (e < IN + PAUSE) {
                lampGlow = 1;
            } else {
                var q = Math.min(1, (e - IN - PAUSE) / OUT);
                drawStream(ctx, inList, lamp, q);             // new bar comes out of the lamp
                lampGlow = 1 - q;
            }
            ctx.shadowBlur = 0;
            glow(lampGlow);

            if (e < total) raf = requestAnimationFrame(step);
            else stop();
        }

        function stop() {
            if (done) return;
            done = true;
            cancelAnimationFrame(raf);
            if (canvas.parentNode) canvas.parentNode.removeChild(canvas);
            el.style.opacity = '';
            if (el.animate) el.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 160, easing: 'ease-out' });
            genie = null;
        }

        genie = { stop: stop };
        raf = requestAnimationFrame(step);
    }

    function setDock(dock) {
        if (DOCKS.indexOf(dock) < 0) dock = 'top';
        closeMenus();
        var b = bar();
        var from = b && !REDUCED.matches ? rectOf(b) : null;
        var c = document.body.classList;
        c.remove('nd-bottom', 'nd-left', 'nd-right');
        if (dock !== 'top') c.add('nd-' + dock);
        store(KEY_DOCK, dock === 'top' ? null : dock);
        measure();
        if (from) {
            b.style.transition = 'none'; // jump to the final size, the blob shows the move
            var to = rectOf(b);
            void b.offsetWidth;
            b.style.transition = '';
            genieMove(from, to, b);
        }
        window.dispatchEvent(new CustomEvent('meskey:navdock', { detail: { dock: dock } }));
    }

    // ---------- hamburger (left / right only): open / close the side bar ----------
    function isCollapsed() { return document.body.classList.contains('nd-collapsed'); }

    function setCollapsed(on) {
        closeMenus();
        document.body.classList.toggle('nd-collapsed', !!on);
        store(KEY_COLLAPSED, on ? '1' : null);
        updateToggle();
        window.dispatchEvent(new CustomEvent('meskey:navdock', { detail: { dock: getDock() } }));
    }

    function updateToggle() {
        var t = document.querySelector('.navbar-horizontal > .nd-toggle');
        if (!t) return;
        var closed = isCollapsed();
        t.title = closed ? 'Open menu' : 'Close menu';
        t.setAttribute('aria-expanded', closed ? 'false' : 'true');
    }

    function ensureToggle() {
        var b = bar();
        if (!b) return;
        if (!b.querySelector(':scope > .nd-toggle')) {
            var t = document.createElement('button');
            t.type = 'button';
            t.className = 'nd-toggle';
            t.innerHTML = '<span class="nd-burger" aria-hidden="true"><i></i><i></i><i></i></span>';
            t.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                setCollapsed(!isCollapsed());
            });
            b.insertBefore(t, b.firstChild);
        }
        // menu names as tooltips (closed bar shows icons only)
        var links = b.querySelectorAll('#main-menu-navigation > li > .nav-link');
        for (var i = 0; i < links.length; i++) {
            if (!links[i].title) links[i].title = links[i].textContent.replace(/\s+/g, ' ').trim();
        }
        updateToggle();
    }

    function setLocked(on) {
        document.body.classList.toggle('nd-locked', !!on);
        store(KEY_LOCK, on ? '1' : null);
    }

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
        if (e.key === 'Escape') closeCtx();
    });
    window.addEventListener('resize', function () { closeCtx(); if (genie) genie.stop(); measure(); });
    window.addEventListener('scroll', closeCtx, { passive: true });

    // ---------- start ----------
    function start() {
        var saved = read(KEY_DOCK);
        var c = document.body.classList;
        c.remove('nd-bottom', 'nd-left', 'nd-right');
        if (saved === 'bottom' || saved === 'left' || saved === 'right') c.add('nd-' + saved);
        c.toggle('nd-locked', read(KEY_LOCK) === '1');
        c.toggle('nd-collapsed', read(KEY_COLLAPSED) === '1');
        ensureToggle();
        measure();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
    window.addEventListener('load', function () { ensureToggle(); measure(); });
    // theme may rebuild the bar when the layout changes
    function onLayoutChange() { setTimeout(function () { ensureToggle(); measure(); }, 300); }
    if (DESKTOP.addEventListener) DESKTOP.addEventListener('change', onLayoutChange);
    else if (DESKTOP.addListener) DESKTOP.addListener(onLayoutChange);

    window.meskeyNavDock = { get: getDock, set: setDock, lock: setLocked, isLocked: isLocked, collapse: setCollapsed };
})();
