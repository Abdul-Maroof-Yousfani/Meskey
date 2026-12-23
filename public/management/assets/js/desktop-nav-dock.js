/* =====================================================================
   Desktop menu bar dock: right-click the menu bar to move it to the top / bottom /
   left / right, lock / unlock it, or minimize it into a black hole.
   The hole can be dragged; dropped on the header it pulls the header in too.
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
    function slices(rect, lamp, n, curl) {
        curl = curl || 0.35;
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
            s.k = { x: mx - dy * curl, y: my + dx * curl };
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

    // full-screen canvas with the bar colours
    function makeCanvas() {
        var dpr = window.devicePixelRatio || 1;
        var W = window.innerWidth, H = window.innerHeight;
        var canvas = document.createElement('canvas');
        canvas.className = 'nd-genie';
        canvas.width = W * dpr;
        canvas.height = H * dpr;
        var ctx = canvas.getContext && canvas.getContext('2d');
        if (!ctx) return null;
        document.body.appendChild(canvas);
        ctx.scale(dpr, dpr);
        var dark = document.body.classList.contains('layout-dark');
        var grad = ctx.createLinearGradient(0, 0, W, H);
        var cs = document.body.classList.contains('nd-themed') ? getComputedStyle(document.body) : null;
        var c1 = cs && cs.getPropertyValue('--nd-c1').trim();
        if (c1) { // chosen bar colour
            grad.addColorStop(0, c1);
            grad.addColorStop(0.5, cs.getPropertyValue('--nd-c2').trim() || c1);
            grad.addColorStop(1, cs.getPropertyValue('--nd-c3').trim() || c1);
        } else {
            grad.addColorStop(0, dark ? '#0f1c40' : '#233f88');
            grad.addColorStop(0.5, dark ? '#152a5e' : '#27489a');
            grad.addColorStop(1, dark ? '#1b3576' : '#2f5cc4');
        }
        return { canvas: canvas, ctx: ctx, grad: grad, dark: dark, W: W, H: H };
    }

    function genieMove(from, to, el) {
        if (!window.requestAnimationFrame) return;
        if (genie) genie.stop();

        var cv = makeCanvas();
        if (!cv) return;
        var canvas = cv.canvas, ctx = cv.ctx, grad = cv.grad, dark = cv.dark, W = cv.W, H = cv.H;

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
        // minimized: just save the side, the bar comes out there on restore
        var from = b && !REDUCED.matches && !isMinimized() ? rectOf(b) : null;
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

    // ---------- look: bar colour + text size (CSS: end of mobile-ui.css) ----------
    var KEY_COLOR = 'meskey.navColor';
    var KEY_SIZE = 'meskey.navSize';
    var COLORS = {
        blue: { label: 'Blue (default)', swatch: 'linear-gradient(135deg, #233f88, #2f5cc4)' },
        indigo: { label: 'Indigo', swatch: 'linear-gradient(135deg, #312e81, #6366f1)' },
        purple: { label: 'Purple', swatch: 'linear-gradient(135deg, #4c1d95, #9333ea)' },
        teal: { label: 'Teal', swatch: 'linear-gradient(135deg, #134e4a, #0d9488)' },
        green: { label: 'Green', swatch: 'linear-gradient(135deg, #14532d, #22a356)' },
        crimson: { label: 'Red', swatch: 'linear-gradient(135deg, #7f1d1d, #e0453a)' },
        orange: { label: 'Orange', swatch: 'linear-gradient(135deg, #9a3412, #ea7a1c)' },
        slate: { label: 'Charcoal', swatch: 'linear-gradient(135deg, #111827, #374151)' }
    };
    var SIZES = {
        sm: { label: 'Small text', preview: '11px' },
        md: { label: 'Normal text (default)', preview: '13px' },
        lg: { label: 'Large text', preview: '15px' },
        xl: { label: 'Extra large text', preview: '17px' }
    };

    function getColor() {
        for (var k in COLORS) if (document.body.classList.contains('nd-c-' + k)) return k;
        return 'blue';
    }
    function getSize() {
        for (var k in SIZES) if (document.body.classList.contains('nd-fs-' + k)) return k;
        return 'md';
    }

    function applyColor(name) {
        var c = document.body.classList;
        for (var k in COLORS) c.remove('nd-c-' + k);
        var on = !!COLORS[name] && name !== 'blue';
        if (on) c.add('nd-c-' + name);
        c.toggle('nd-themed', on);
    }
    function applySize(name) {
        var c = document.body.classList;
        for (var k in SIZES) c.remove('nd-fs-' + k);
        if (SIZES[name] && name !== 'md') c.add('nd-fs-' + name);
    }

    function setColor(name) {
        applyColor(name);
        store(KEY_COLOR, name === 'blue' ? null : name);
    }
    function setSize(name) {
        applySize(name);
        store(KEY_SIZE, name === 'md' ? null : name);
        measure(); // bar height changes
        window.dispatchEvent(new CustomEvent('meskey:navdock', { detail: { dock: getDock() } }));
    }

    // ---------- minimize: the bar is pulled into a black hole; click the hole to bring it back ----------
    var KEY_MIN = 'meskey.navMinimized';

    function isMinimized() { return document.body.classList.contains('nd-minimized'); }

    // header can be swallowed too: drag the hole onto it
    var KEY_HEADER_GONE = 'meskey.navHeaderGone';
    var KEY_HOLE_POS = 'meskey.navHolePos';
    function isHeaderGone() { return document.body.classList.contains('nd-header-gone'); }

    function ensureHole() {
        var h = document.querySelector('body > .nd-hole');
        if (h) return h;
        h = document.createElement('button');
        h.type = 'button';
        h.className = 'nd-hole';
        h.title = 'Click: open the menu bar. Drag: move (drop on the header to pull it in too)';
        h.setAttribute('aria-label', 'Open the menu bar');
        h.innerHTML = '<span class="nd-hole-glow"></span><span class="nd-hole-disk"><i></i></span>' +
            '<span class="nd-hole-lens"></span><span class="nd-hole-core"></span>' +
            '<span class="nd-hole-disk is-front"><i></i></span><span class="nd-hole-dust"></span>';
        h.addEventListener('click', function (e) {
            e.preventDefault();
            if (dragMoved) { dragMoved = false; return; } // end of a drag, not a click
            setMinimized(false);
        });
        h.addEventListener('pointerdown', holeDown);
        document.body.appendChild(h);
        placeHole(h);
        return h;
    }

    // saved spot (centre, as a fraction of the screen); default: bottom-left corner
    function placeHole(h) {
        var v = (read(KEY_HOLE_POS) || '').split(',');
        var fx = parseFloat(v[0]), fy = parseFloat(v[1]);
        if (isNaN(fx) || isNaN(fy)) {
            h.style.left = h.style.top = h.style.bottom = '';
            return;
        }
        moveHole(h, fx * window.innerWidth, fy * window.innerHeight);
    }

    function moveHole(h, cx, cy) {
        var r = (h.offsetWidth || 62) / 2, pad = 12;
        cx = Math.max(r + pad, Math.min(window.innerWidth - r - pad, cx));
        cy = Math.max(r + pad, Math.min(window.innerHeight - r - pad, cy));
        h.style.left = (cx - r) + 'px';
        h.style.top = (cy - r) + 'px';
        h.style.bottom = 'auto';
        return { x: cx, y: cy };
    }

    // ---------- drag the hole ----------
    var drag = null, dragMoved = false;

    function nearHeader(p) {
        if (isHeaderGone()) return false;
        var hd = header();
        if (!hd) return false;
        var r = hd.getBoundingClientRect();
        return r.height > 0 && p.y < r.bottom + 46;
    }

    function holeDown(e) {
        if (e.button !== 0 || !isMinimized()) return;
        var h = e.currentTarget, r = h.getBoundingClientRect();
        drag = { h: h, id: e.pointerId, sx: e.clientX, sy: e.clientY, dx: e.clientX - (r.left + r.width / 2), dy: e.clientY - (r.top + r.height / 2), on: false, p: null };
        dragMoved = false;
        try { h.setPointerCapture(e.pointerId); } catch (err) {}
        h.addEventListener('pointermove', holeMove);
        h.addEventListener('pointerup', holeUp);
        h.addEventListener('pointercancel', holeUp);
    }

    function holeMove(e) {
        if (!drag || e.pointerId !== drag.id) return;
        if (!drag.on) {
            if (Math.abs(e.clientX - drag.sx) + Math.abs(e.clientY - drag.sy) < 6) return;
            drag.on = true;
            closeCtx();
            drag.h.classList.add('is-dragging');
        }
        drag.p = moveHole(drag.h, e.clientX - drag.dx, e.clientY - drag.dy);
        var hungry = nearHeader(drag.p);
        drag.h.classList.toggle('is-hungry', hungry);
        document.body.classList.toggle('nd-pull', hungry);
        if (hungry) {
            var root = document.documentElement.style;
            root.setProperty('--nd-hole-x', Math.round(drag.p.x) + 'px');
            // header leans towards the hole
            root.setProperty('--nd-hole-skew', ((drag.p.x / window.innerWidth - 0.5) * -10).toFixed(1) + 'deg');
        }
    }

    function holeUp(e) {
        if (!drag || e.pointerId !== drag.id) return;
        var d = drag, h = d.h;
        drag = null;
        h.removeEventListener('pointermove', holeMove);
        h.removeEventListener('pointerup', holeUp);
        h.removeEventListener('pointercancel', holeUp);
        try { h.releasePointerCapture(e.pointerId); } catch (err) {}
        h.classList.remove('is-dragging', 'is-hungry');
        document.body.classList.remove('nd-pull');
        if (!d.on || !d.p) return;
        dragMoved = true; // the click that follows is ignored
        setTimeout(function () { dragMoved = false; }, 0);
        store(KEY_HOLE_POS, (d.p.x / window.innerWidth).toFixed(4) + ',' + (d.p.y / window.innerHeight).toFixed(4));
        if (e.type === 'pointerup' && nearHeader(d.p)) swallowHeader();
    }

    function headerFill(hd) {
        var bg = getComputedStyle(hd).backgroundColor;
        if (!bg || bg === 'transparent' || /rgba\(.*,\s*0\)$/.test(bg)) {
            bg = document.body.classList.contains('layout-dark') ? '#1e1e2d' : '#ffffff';
        }
        return bg;
    }

    function swallowHeader() {
        var hd = header(), h = ensureHole();
        if (!hd || isHeaderGone()) return;
        closeMenus();
        var job = { rect: rectOf(hd), fill: headerFill(hd) };
        document.body.classList.add('nd-header-gone');
        store(KEY_HEADER_GONE, '1');
        streamAnim([job], holeCenter(h), 'in', 600, function () {
            h.classList.add('is-gulp');
            setTimeout(function () { h.classList.remove('is-gulp'); }, 450);
        });
        measure();
    }

    // header only comes back out, the bar stays in the hole
    function restoreHeader() {
        var hd = header(), h = ensureHole();
        if (!hd || !isHeaderGone()) return;
        if (genie) genie.stop();
        document.body.classList.remove('nd-header-gone');
        store(KEY_HEADER_GONE, null);
        measure();
        if (REDUCED.matches) return;
        hd.style.opacity = '0';
        streamAnim([{ rect: rectOf(hd), fill: headerFill(hd) }], holeCenter(h), 'out', 600, function () {
            hd.style.opacity = '';
        });
    }

    function holeCenter(h) {
        var r = h.getBoundingClientRect();
        return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
    }

    // stream(s) <-> point: dir 'in' = flows into the point, 'out' = comes out of it
    // jobs: [{ rect, fill }] (fill empty = bar gradient)
    function streamAnim(jobs, point, dir, duration, done) {
        var finish = function () { if (done) done(); };
        if (!window.requestAnimationFrame || REDUCED.matches) return finish();
        if (genie) genie.stop();
        var cv = makeCanvas();
        if (!cv) return finish();

        for (var j = 0; j < jobs.length; j++) jobs[j].list = slices(jobs[j].rect, point, 48, 0.6); // strong curl: spiral
        var start = null, raf = 0, ended = false;

        function step(ts) {
            if (start === null) start = ts;
            var q = Math.min(1, (ts - start) / duration);
            cv.ctx.clearRect(0, 0, cv.W, cv.H);
            cv.ctx.shadowColor = 'rgba(249, 115, 22, .4)';
            cv.ctx.shadowBlur = 16;
            for (var k = 0; k < jobs.length; k++) {
                cv.ctx.fillStyle = jobs[k].fill || cv.grad;
                drawStream(cv.ctx, jobs[k].list, point, dir === 'in' ? 1 - q : q);
            }
            if (q < 1) raf = requestAnimationFrame(step);
            else stop();
        }

        function stop() {
            if (ended) return;
            ended = true;
            cancelAnimationFrame(raf);
            if (cv.canvas.parentNode) cv.canvas.parentNode.removeChild(cv.canvas);
            genie = null;
            finish();
        }

        genie = { stop: stop };
        raf = requestAnimationFrame(step);
    }

    function setMinimized(on) {
        on = !!on;
        if (on === isMinimized()) return;
        closeMenus();
        closeCtx();
        if (genie) genie.stop();
        var b = bar(), h = ensureHole(), c = document.body.classList;

        if (on) {
            var from = b ? rectOf(b) : null;
            c.add('nd-minimized');
            store(KEY_MIN, '1');
            h.classList.remove('is-leaving', 'is-gulp');
            h.classList.add('is-arriving');
            setTimeout(function () { h.classList.remove('is-arriving'); }, 500);
            if (from) {
                streamAnim([{ rect: from }], holeCenter(h), 'in', 650, function () {
                    h.classList.add('is-gulp');
                    setTimeout(function () { h.classList.remove('is-gulp'); }, 450);
                });
            }
        } else {
            var p = holeCenter(h), hd = header(), hadHeader = isHeaderGone();
            c.remove('nd-minimized', 'nd-header-gone', 'nd-pull');
            store(KEY_MIN, null);
            store(KEY_HEADER_GONE, null);
            measure();
            h.classList.remove('is-arriving', 'is-gulp');
            h.classList.add('is-leaving'); // hole stays while the bar (and header) come out
            if (b && !REDUCED.matches) {
                var shown = [b];
                if (hadHeader && hd) shown.push(hd);
                b.style.transition = 'none';
                var jobs = [{ rect: rectOf(b) }];
                if (hadHeader && hd) jobs.push({ rect: rectOf(hd), fill: headerFill(hd) });
                void b.offsetWidth;
                b.style.transition = '';
                shown.forEach(function (el) { el.style.opacity = '0'; });
                streamAnim(jobs, p, 'out', 650, function () {
                    shown.forEach(function (el) {
                        el.style.opacity = '';
                        if (el.animate) el.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 160, easing: 'ease-out' });
                    });
                    h.classList.remove('is-leaving');
                });
            } else {
                h.classList.remove('is-leaving');
            }
        }
        measure();
        window.dispatchEvent(new CustomEvent('meskey:navdock', { detail: { dock: getDock() } }));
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

    function sepEl() {
        var s = document.createElement('div');
        s.className = 'nd-ctx-sep';
        return s;
    }
    function labelEl(text) {
        var l = document.createElement('div');
        l.className = 'nd-ctx-label';
        l.textContent = text;
        return l;
    }

    // colour dots + text size buttons; the menu stays open so the user can try them
    function styleSection(box) {
        box.appendChild(labelEl('Colour'));
        var sw = document.createElement('div');
        sw.className = 'nd-ctx-swatches';
        Object.keys(COLORS).forEach(function (k) {
            var b = document.createElement('button');
            b.type = 'button';
            b.title = COLORS[k].label;
            b.setAttribute('aria-label', COLORS[k].label);
            b.style.background = COLORS[k].swatch;
            if (getColor() === k) b.classList.add('is-on');
            b.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                setColor(k);
                var all = sw.querySelectorAll('button');
                for (var i = 0; i < all.length; i++) all[i].classList.toggle('is-on', all[i] === b);
            });
            sw.appendChild(b);
        });
        box.appendChild(sw);

        box.appendChild(labelEl('Text size'));
        var sz = document.createElement('div');
        sz.className = 'nd-ctx-sizes';
        Object.keys(SIZES).forEach(function (k) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = 'A';
            b.title = SIZES[k].label;
            b.style.fontSize = SIZES[k].preview;
            if (getSize() === k) b.classList.add('is-on');
            b.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                setSize(k);
                var all = sz.querySelectorAll('button');
                for (var i = 0; i < all.length; i++) all[i].classList.toggle('is-on', all[i] === b);
            });
            sz.appendChild(b);
        });
        box.appendChild(sz);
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

        ctx.appendChild(sepEl());
        styleSection(ctx);

        var sep2 = document.createElement('div');
        sep2.className = 'nd-ctx-sep';
        ctx.appendChild(sep2);

        var minimized = isMinimized();
        ctx.appendChild(item(minimized ? 'ft-maximize-2' : 'ft-minimize-2', minimized ? 'Restore the menu bar' : 'Minimize the menu bar', {
            run: function () { setMinimized(!minimized); }
        }));
        if (minimized && isHeaderGone()) {
            ctx.appendChild(item('ft-chevrons-down', 'Bring back the header only', { run: restoreHeader }));
        }

        document.body.appendChild(ctx);
        // keep inside the screen
        var w = ctx.offsetWidth, h = ctx.offsetHeight;
        ctx.style.left = Math.max(8, Math.min(x, window.innerWidth - w - 8)) + 'px';
        ctx.style.top = Math.max(8, Math.min(y, window.innerHeight - h - 8)) + 'px';
    }

    document.addEventListener('contextmenu', function (e) {
        if (!DESKTOP.matches || !e.target.closest) return;
        if (!e.target.closest('body.horizontal-menu .header-navbar.navbar-horizontal, .nd-hole')) return;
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
    window.addEventListener('resize', function () {
        closeCtx();
        if (genie) genie.stop();
        var h = document.querySelector('body > .nd-hole');
        if (h && !drag) placeHole(h);
        measure();
    });
    window.addEventListener('scroll', closeCtx, { passive: true });

    // ---------- start ----------
    function start() {
        var saved = read(KEY_DOCK);
        var c = document.body.classList;
        c.remove('nd-bottom', 'nd-left', 'nd-right');
        if (saved === 'bottom' || saved === 'left' || saved === 'right') c.add('nd-' + saved);
        c.toggle('nd-locked', read(KEY_LOCK) === '1');
        c.toggle('nd-collapsed', read(KEY_COLLAPSED) === '1');
        c.toggle('nd-minimized', read(KEY_MIN) === '1');
        c.toggle('nd-header-gone', read(KEY_MIN) === '1' && read(KEY_HEADER_GONE) === '1');
        applyColor(read(KEY_COLOR) || 'blue');
        applySize(read(KEY_SIZE) || 'md');
        ensureToggle();
        ensureHole();
        measure();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
    window.addEventListener('load', function () { ensureToggle(); measure(); });
    // theme may rebuild the bar when the layout changes
    function onLayoutChange() { setTimeout(function () { ensureToggle(); measure(); }, 300); }
    if (DESKTOP.addEventListener) DESKTOP.addEventListener('change', onLayoutChange);
    else if (DESKTOP.addListener) DESKTOP.addListener(onLayoutChange);

    window.meskeyNavDock = { get: getDock, set: setDock, lock: setLocked, isLocked: isLocked, collapse: setCollapsed, minimize: setMinimized };
})();
