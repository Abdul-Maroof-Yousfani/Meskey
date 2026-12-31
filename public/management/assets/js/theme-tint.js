/* =====================================================================
   Whole-app theme colour + text size (chosen from the menu bar right-click menu).
   Loaded right after <body> (layouts/header.blade.php) so the page paints in the chosen look.
   How: walks the loaded stylesheets once and rewrites, in place, every colour in the
   theme blue family (#27489a and its shades) and every px / rem font-size.
   In-place edits keep the normal CSS order, so nothing else changes.
   Default (blue + normal size) does nothing at all.
   ===================================================================== */
(function () {
    'use strict';

    var KEY_COLOR = 'meskey.themeColor';
    var KEY_SIZE = 'meskey.themeSize';

    var COLORS = {
        blue: { label: 'Blue (default)', hex: '#27489a' },
        indigo: { label: 'Indigo', hex: '#4338ca' },
        purple: { label: 'Purple', hex: '#6d28d9' },
        pink: { label: 'Pink', hex: '#be185d' },
        crimson: { label: 'Red', hex: '#b91c1c' },
        orange: { label: 'Orange', hex: '#c2410c' },
        green: { label: 'Green', hex: '#15803d' },
        teal: { label: 'Teal', hex: '#0f766e' },
        slate: { label: 'Charcoal', hex: '#1f2937' }
    };
    var SIZES = {
        sm: { label: 'Small text', k: 0.92 },
        md: { label: 'Normal text (default)', k: 1 },
        lg: { label: 'Large text', k: 1.1 },
        xl: { label: 'Extra large text', k: 1.2 }
    };

    function read(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
    function store(key, val) {
        try { if (val === null) localStorage.removeItem(key); else localStorage.setItem(key, val); } catch (e) {}
    }

    var color = COLORS[read(KEY_COLOR)] ? read(KEY_COLOR) : 'blue';
    var size = SIZES[read(KEY_SIZE)] ? read(KEY_SIZE) : 'md';

    // ---------- colour maths ----------
    function rgbToHsl(r, g, b) {
        r /= 255; g /= 255; b /= 255;
        var max = Math.max(r, g, b), min = Math.min(r, g, b), l = (max + min) / 2, h = 0, s = 0, d = max - min;
        if (d) {
            s = d / (1 - Math.abs(2 * l - 1));
            if (max === r) h = 60 * (((g - b) / d) % 6);
            else if (max === g) h = 60 * ((b - r) / d + 2);
            else h = 60 * ((r - g) / d + 4);
        }
        if (h < 0) h += 360;
        return { h: h, s: Math.min(1, s), l: l };
    }
    function hslToRgb(h, s, l) {
        h = ((h % 360) + 360) % 360;
        var c = (1 - Math.abs(2 * l - 1)) * s, x = c * (1 - Math.abs((h / 60) % 2 - 1)), m = l - c / 2, r, g, b;
        if (h < 60) { r = c; g = x; b = 0; } else if (h < 120) { r = x; g = c; b = 0; }
        else if (h < 180) { r = 0; g = c; b = x; } else if (h < 240) { r = 0; g = x; b = c; }
        else if (h < 300) { r = x; g = 0; b = c; } else { r = c; g = 0; b = x; }
        return [Math.round((r + m) * 255), Math.round((g + m) * 255), Math.round((b + m) * 255)];
    }
    function hexToRgb(hex) {
        hex = hex.replace('#', '');
        if (hex.length === 3 || hex.length === 4) hex = hex.replace(/./g, '$&$&');
        var a = hex.length === 8 ? parseInt(hex.slice(6, 8), 16) / 255 : null;
        return [parseInt(hex.slice(0, 2), 16), parseInt(hex.slice(2, 4), 16), parseInt(hex.slice(4, 6), 16), a];
    }

    var BASE = rgbToHsl(39, 72, 154); // #27489a
    function inFamily(hsl, primary) {
        if (primary) return hsl.h >= 200 && hsl.h <= 280 && hsl.s >= 0.2; // blue..purple left from the old theme
        var dh = Math.abs(hsl.h - BASE.h);
        return dh <= 10 && hsl.s >= 0.2;
    }

    // a theme-blue colour -> the same shade of the chosen colour
    function mapRgb(r, g, b, target, primary) {
        var c = rgbToHsl(r, g, b);
        if (!inFamily(c, primary)) return null;
        if (Math.abs(c.h - BASE.h) > 10) { // off-hue primary shade: treat as a base shade, not neon
            c.h = BASE.h;
            c.s = Math.min(c.s, BASE.s);
        }
        var t = target;
        var s = Math.max(0, Math.min(1, c.s * (t.s / BASE.s)));
        var l = c.l <= BASE.l ? c.l * (t.l / BASE.l) : t.l + (c.l - BASE.l) * (1 - t.l) / (1 - BASE.l);
        return hslToRgb(t.h + (c.h - BASE.h), s, Math.max(0, Math.min(1, l)));
    }

    var COLOR_RE = /#([0-9a-f]{8}|[0-9a-f]{6}|[0-9a-f]{3,4})\b|rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)\s*(?:[,\/]\s*([\d.]+%?)\s*)?\)/gi;

    function mapValue(val, target, primary) {
        return val.replace(COLOR_RE, function (m, hex, r, g, b, a) {
            var rgb;
            if (hex) { rgb = hexToRgb(hex); a = rgb[3] === null ? undefined : String(+rgb[3].toFixed(3)); }
            else rgb = [+r, +g, +b];
            var n = mapRgb(rgb[0], rgb[1], rgb[2], target, primary);
            if (!n) return m;
            return a === undefined || a === '' ? 'rgb(' + n.join(', ') + ')' : 'rgba(' + n.join(', ') + ', ' + a + ')';
        });
    }
    function hasFamily(val, primary) {
        COLOR_RE.lastIndex = 0;
        var m, hit = false;
        val.replace(COLOR_RE, function (s, hex, r, g, b) {
            if (hit) return s;
            var rgb = hex ? hexToRgb(hex) : [+r, +g, +b];
            if (inFamily(rgbToHsl(rgb[0], rgb[1], rgb[2]), primary)) hit = true;
            return s;
        });
        return hit;
    }

    // ---------- stylesheet walk ----------
    var records = [];   // { s: CSSStyleDeclaration, p, v (original), i (priority), f (font) }
    var FONT_RE = /^\s*([\d.]+)(px|rem)\s*$/;

    function walk(rules) {
        for (var r = 0; r < rules.length; r++) {
            var rule = rules[r];
            if (rule.styleSheet) { scanSheet(rule.styleSheet); continue; } // @import
            if (rule.style) {
                var st = rule.style;
                // html / :root font-size drives rem: leave it, or rem sizes would grow twice
                var rootRule = rule.selectorText && /^\s*(html|:root)\s*$/i.test(rule.selectorText);
                var primary = !!rule.selectorText && /primary/i.test(rule.selectorText); // .btn-primary, .bg-primary ...
                for (var i = 0; i < st.length; i++) {
                    var p = st[i], v = st.getPropertyValue(p);
                    if (!v) continue;
                    if (p === 'font-size') {
                        if (!rootRule && FONT_RE.test(v)) records.push({ s: st, p: p, v: v, i: st.getPropertyPriority(p), f: true, sh: curSheet });
                    } else if ((v.indexOf('rgb') > -1 || v.indexOf('#') > -1) && hasFamily(v, primary)) {
                        records.push({ s: st, p: p, v: v, i: st.getPropertyPriority(p), f: false, pr: primary, sh: curSheet });
                    }
                }
            }
            if (rule.cssRules) walk(rule.cssRules); // @media, @supports, keyframes
        }
    }
    var curSheet = null; // top-level sheet being walked (its <style>/<link> may be removed later)
    function scanSheet(sheet) {
        if (!sheet || sheet.__mkTint) return;
        var rules;
        try { rules = sheet.cssRules; } catch (e) { return; } // other site (fonts): not readable
        if (!rules) return;
        sheet.__mkTint = true;
        var outer = curSheet;
        if (!outer) curSheet = sheet;
        walk(rules);
        curSheet = outer;
    }
    function scanAll() {
        var list = document.styleSheets;
        for (var i = 0; i < list.length; i++) scanSheet(list[i]);
    }

    function isDefault() { return color === 'blue' && size === 'md'; }

    var targetCache = {};
    function target() {
        if (!targetCache[color]) {
            var c = hexToRgb(COLORS[color].hex);
            targetCache[color] = rgbToHsl(c[0], c[1], c[2]);
        }
        return targetCache[color];
    }

    function apply(from) {
        if (isDefault() && !records.length) return; // nothing touched yet, nothing to undo
        scanAll();
        var t = color === 'blue' ? null : target(), k = SIZES[size].k;
        for (var i = from || 0; i < records.length; i++) {
            var rec = records[i], val = rec.v;
            if (rec.f) {
                if (k !== 1) {
                    var m = FONT_RE.exec(rec.v);
                    val = (Math.round(parseFloat(m[1]) * k * 100) / 100) + m[2];
                }
            } else if (t) {
                val = mapValue(rec.v, t, rec.pr);
            }
            if (rec.s.getPropertyValue(rec.p) !== val) rec.s.setProperty(rec.p, val, rec.i);
        }
        var c = document.documentElement.classList;
        for (var n in COLORS) c.remove('theme-' + n);
        c.add('theme-' + color);
    }

    apply();

    // Page <style> blocks come later in <body> (and in ajax HTML): tint each one as soon as
    // it is added, before the browser paints it, so the old blue does not flash.
    function isSheetNode(n) {
        return n.nodeType === 1 && (n.tagName === 'STYLE' || (n.tagName === 'LINK' && /stylesheet/i.test(n.rel)));
    }
    function hasSheetNode(nodes) {
        for (var i = 0; i < nodes.length; i++) {
            var n = nodes[i];
            if (isSheetNode(n) || (n.nodeType === 1 && n.firstElementChild && n.querySelector('style,link[rel~="stylesheet"]'))) return true;
        }
        return false;
    }
    function applyNew() { apply(records.length); } // only rules not yet tinted
    function linkLoads(nodes) {
        for (var i = 0; i < nodes.length; i++) {
            var n = nodes[i];
            if (n.nodeType !== 1) continue;
            var links = n.tagName === 'LINK' ? [n] : (n.firstElementChild ? n.querySelectorAll('link[rel~="stylesheet"]') : []);
            for (var j = 0; j < links.length; j++) links[j].addEventListener('load', applyNew);
        }
    }
    if (window.MutationObserver) {
        new MutationObserver(function (list) {
            var added = false, removed = false;
            for (var i = 0; i < list.length; i++) {
                if (hasSheetNode(list[i].addedNodes)) { added = true; linkLoads(list[i].addedNodes); }
                if (!removed && hasSheetNode(list[i].removedNodes)) removed = true;
            }
            // drop rules of removed <style> blocks (ajax lists reload often)
            if (removed) records = records.filter(function (r) { return !r.sh || !r.sh.ownerNode || r.sh.ownerNode.isConnected; });
            if (added) applyNew();
        }).observe(document.documentElement, { childList: true, subtree: true });
    }
    // fallback for anything missed
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { apply(); });
    window.addEventListener('load', function () { apply(); });

    // Soft fade from the old colour to the new one, with a very slight move towards the user.
    // Works on a picture of the page (view transition): scaling <body> would move its fixed parts.
    // Looks: space-theme.css (html.tint-fade)
    var fadeNo = 0;
    function fadeApply() {
        var root = document.documentElement;
        if (!document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
            document.querySelector('.theme-scene')) { // day / night / space change is running
            apply();
            return;
        }
        var no = ++fadeNo;
        root.classList.add('tint-fade');
        var change = document.startViewTransition(function () { apply(); });
        change.ready.catch(function () {}); // skipped by a quick next click: the colour is still applied
        var end = function () { if (no === fadeNo) root.classList.remove('tint-fade'); };
        change.finished.then(end, end);
    }

    window.meskeyTheme = {
        colors: COLORS,
        sizes: SIZES,
        getColor: function () { return color; },
        getSize: function () { return size; },
        setColor: function (name) {
            if (!COLORS[name] || name === color) return;
            color = name;
            store(KEY_COLOR, name === 'blue' ? null : name);
            fadeApply();
        },
        setSize: function (name) {
            if (!SIZES[name]) return;
            size = name;
            store(KEY_SIZE, name === 'md' ? null : name);
            apply();
            window.dispatchEvent(new CustomEvent('meskey:theme', { detail: { size: name } }));
        },
        // any colour string (for canvas drawings) in the chosen colour
        map: function (val) { return color === 'blue' ? val : mapValue(val, target()); }
    };
})();
