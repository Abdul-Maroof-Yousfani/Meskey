/* =====================================================================
   Sticky notes (header button #stickyNotesBtn).
   - Panel: all saved notes, new note, stick on screen / take off, delete.
   - Stuck notes float over every page: drag anywhere, resize, colour, autosave.
   - Paper "flying" effect when a note is stuck, moved, taken off or deleted.
   Saved per user in the DB (StickyNoteController). CSS: mobile-ui.css section 29.
   ===================================================================== */
(function () {
    'use strict';

    var COLORS = ['yellow', 'pink', 'green', 'blue', 'purple', 'orange'];
    var KEY_HIDDEN = 'meskey.notesHidden';
    var REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)');

    var notes = {};      // key -> { k, data, el }; key: "s<id>" saved, "n<no>" new (no id yet)
    var newNo = 0;
    var loaded = false, loading = null;
    var panel = null, layer = null, topZ = 1;

    // ---------- helpers ----------
    function btn() { return document.getElementById('stickyNotesBtn'); }
    // What the panel and new notes open from: on mobile the notes button is inside the closed 3-dots menu
    function anchor() {
        var more = document.getElementById('hdrMoreBtn');
        return more && more.getClientRects().length ? more : btn();
    }
    function baseUrl() { var b = btn(); return b ? b.getAttribute('data-url') : null; }
    function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; }

    function api(method, path, body, keepalive) {
        var url = baseUrl() + (path || '');
        var opts = {
            method: method,
            credentials: 'same-origin',
            keepalive: !!keepalive,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() }
        };
        if (body) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        return fetch(url, opts).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok) throw new Error(j.message || ('Request failed (' + r.status + ')'));
                return j;
            });
        });
    }

    function toast(msg) {
        if (window.toastr) window.toastr.error(msg);
        else window.alert(msg);
    }

    function el(tag, cls, html) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (html != null) e.innerHTML = html;
        return e;
    }

    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }

    // small fixed tilt per note, so the board looks hand-made
    function tiltOf(k) {
        var h = 0;
        for (var i = 0; i < k.length; i++) h = (h * 31 + k.charCodeAt(i)) % 997;
        return (h % 7 - 3) * 0.7;
    }

    function isHidden() { try { return localStorage.getItem(KEY_HIDDEN) === '1'; } catch (e) { return false; } }
    function setHidden(on) {
        try { if (on) localStorage.setItem(KEY_HIDDEN, '1'); else localStorage.removeItem(KEY_HIDDEN); } catch (e) {}
        if (layer) layer.classList.toggle('is-hidden', on);
    }

    function ensureLayer() {
        if (layer && layer.parentNode) return layer;
        layer = el('div', 'sn-layer');
        layer.classList.toggle('is-hidden', isHidden());
        document.body.appendChild(layer);
        return layer;
    }

    function load() {
        if (loaded) return Promise.resolve();
        if (loading) return loading;
        if (!baseUrl()) return Promise.resolve();
        loading = api('GET', '').then(function (j) {
            (j.notes || []).forEach(function (n) { notes['s' + n.id] = { k: 's' + n.id, data: n, el: null }; });
            loaded = true;
            Object.keys(notes).forEach(function (id) { if (notes[id].data.pinned) mount(notes[id], false); });
        }).catch(function (e) {
            loading = null;
            throw e;
        });
        return loading;
    }

    // ---------- saving: changes are collected and sent together in one request ----------
    // Typing, moving, colour, size, stick / take off, new and delete all wait here.
    // Sent after a short quiet time (or at most every few seconds while busy), and when the page is left.
    var IDLE = 2500, MAX_WAIT = 10000, RETRY = 15000;
    var dirty = {};       // note key -> changed fields
    var deleted = [];     // server ids to delete
    var timer = null, firstAt = 0, inflight = null, warned = false;
    var FIELDS = ['body', 'color', 'pinned', 'pos_x', 'pos_y', 'width', 'height'];

    function pick(d) {
        var o = {};
        FIELDS.forEach(function (f) { if (d[f] !== undefined) o[f] = d[f]; });
        return o;
    }
    function keyOfId(id) {
        for (var k in notes) if (notes[k].data.id === id) return k;
        return null;
    }
    function hasWork() { return Object.keys(dirty).length > 0 || deleted.length > 0; }

    function save(k, patch) {
        var n = notes[k];
        if (!n) return;
        Object.assign(n.data, patch);
        n.data.updated_at = new Date().toISOString();
        dirty[k] = Object.assign(dirty[k] || {}, patch);
        schedule();
    }

    function schedule(delay) {
        clearTimeout(timer);
        var now = Date.now();
        if (!firstAt) firstAt = now;
        var wait = delay != null ? delay : Math.min(IDLE, Math.max(0, firstAt + MAX_WAIT - now));
        timer = setTimeout(function () { sync(false); }, wait);
    }

    function sync(leaving) {
        clearTimeout(timer);
        timer = null;
        if (inflight && !leaving) return; // the running request schedules the next one
        firstAt = 0;
        if (!hasWork() || !baseUrl()) return;

        var created = [], updated = [], keys = [];
        Object.keys(dirty).forEach(function (k) {
            var n = notes[k];
            if (!n) { delete dirty[k]; return; }
            if (n.data.id) {
                updated.push(Object.assign({ id: n.data.id }, dirty[k]));
            } else if (!n.creating) {
                created.push(Object.assign({ tmp: k }, pick(n.data))); // full note on the first save
                n.creating = true;
            } else {
                return; // still being created: send its changes next time
            }
            keys.push(k);
            delete dirty[k];
        });
        var del = deleted.splice(0);
        if (!created.length && !updated.length && !del.length) return;
        keys.forEach(function (k) { setStatus(k, 'Saving...'); });

        var req = api('POST', '/sync', { created: created, updated: updated, deleted: del }, leaving).then(function (j) {
            warned = false;
            (j.created || []).forEach(function (c) {
                var n = notes[c.tmp];
                if (!n) { deleted.push(c.id); return; } // deleted while it was being created
                n.data.id = c.id;
                n.creating = false;
            });
            keys.forEach(function (k) { setStatus(k, 'Saved'); });
        }).catch(function (e) {
            // keep everything for the next try (newer changes win)
            updated.forEach(function (u) {
                var k = keyOfId(u.id);
                if (!k) return;
                var old = Object.assign({}, u);
                delete old.id;
                dirty[k] = Object.assign(old, dirty[k] || {});
            });
            created.forEach(function (c) {
                var n = notes[c.tmp];
                if (n) { n.creating = false; dirty[c.tmp] = dirty[c.tmp] || {}; }
            });
            deleted = del.concat(deleted);
            keys.forEach(function (k) { setStatus(k, 'Not saved'); });
            if (!warned) { warned = true; toast('Sticky notes: ' + e.message + ' Will try again.'); }
            return 'retry';
        }).then(function (r) {
            if (inflight === req) inflight = null;
            if (hasWork()) schedule(r === 'retry' ? RETRY : null);
        });
        inflight = req;
    }

    // Ctrl+S / Cmd+S inside a note or the notes panel: save now (not the browser "Save page")
    document.addEventListener('keydown', function (e) {
        if (!(e.ctrlKey || e.metaKey) || e.altKey || e.shiftKey || (e.key || '').toLowerCase() !== 's') return;
        var t = e.target && e.target.closest ? e.target.closest('.sn-note, .sn-panel') : null;
        if (!t) return;
        e.preventDefault();
        var k = t.getAttribute('data-k');
        if (!hasWork()) { if (k) setStatus(k, 'Saved'); return; }
        if (inflight) inflight.then(function () { sync(false); });
        else sync(false);
    }, true);

    // leaving the page or the tab: send what is left right away
    window.addEventListener('pagehide', function () { sync(true); });
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') sync(true);
    });

    function setStatus(id, text) {
        var n = notes[id];
        if (!n || !n.el) return;
        var s = n.el.querySelector('.sn-status');
        if (!s) return;
        s.textContent = text;
        s.classList.add('is-on');
        clearTimeout(s._t);
        if (text === 'Saved') s._t = setTimeout(function () { s.classList.remove('is-on'); }, 1200);
    }

    // ---------- flying ----------
    // from: rect the paper starts at; the note sits at its final place already
    function flyIn(note, from, done) {
        var r = note.getBoundingClientRect(), tilt = parseFloat(note.style.getPropertyValue('--sn-tilt')) || 0;
        if (REDUCED.matches || !note.animate || !from) { if (done) done(); return; }
        var fx = from.left + from.width / 2 - (r.left + r.width / 2);
        var fy = from.top + from.height / 2 - (r.top + r.height / 2);
        var s0 = clamp(from.width / r.width, 0.08, 1);
        var lift = Math.min(220, Math.hypot(fx, fy) * 0.45 + 60);
        var frames = [], N = 16;
        for (var i = 0; i <= N; i++) {
            var t = i / N, a = 1 - t;
            // curved path: up in an arc, then down onto the spot
            var x = a * a * fx + 2 * a * t * (fx * 0.35);
            var y = a * a * fy + 2 * a * t * (fy * 0.35 - lift);
            var flap = Math.sin(t * Math.PI * 4) * 32 * a;             // paper flaps in the air
            var spin = Math.sin(t * Math.PI * 2.2) * 18 * a + tilt * t;
            var sc = s0 + (1 - s0) * (1 - Math.pow(a, 2));
            frames.push({
                offset: t,
                transform: 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px) perspective(600px) rotateX(' + flap.toFixed(1) + 'deg) rotate(' + spin.toFixed(1) + 'deg) scale(' + sc.toFixed(3) + ')',
                opacity: t < 0.08 ? t / 0.08 : 1,
                boxShadow: '0 ' + Math.round(10 + 40 * Math.sin(t * Math.PI)) + 'px ' + Math.round(18 + 40 * Math.sin(t * Math.PI)) + 'px rgba(0,0,0,' + (0.18 + 0.12 * Math.sin(t * Math.PI)).toFixed(2) + ')'
            });
        }
        var anim = note.animate(frames, { duration: 900, easing: 'cubic-bezier(.3,.7,.4,1)' });
        anim.onfinish = function () { land(note); if (done) done(); };
    }

    // touch-down: small squash and wobble, then rest
    function land(note) {
        if (REDUCED.matches || !note.animate) return;
        var tilt = parseFloat(note.style.getPropertyValue('--sn-tilt')) || 0;
        note.animate([
            { transform: 'rotate(' + tilt + 'deg) scale(1.05, .93)', offset: 0 },
            { transform: 'rotate(' + (tilt - 2.5) + 'deg) scale(.98, 1.03)', offset: 0.35 },
            { transform: 'rotate(' + (tilt + 1.2) + 'deg) scale(1.01, .99)', offset: 0.7 },
            { transform: 'rotate(' + tilt + 'deg) scale(1)', offset: 1 }
        ], { duration: 420, easing: 'ease-out' });
        var tack = note.querySelector('.sn-tack');
        if (tack && tack.animate) {
            tack.animate([
                { transform: 'translate(-50%, -22px) scale(1.5)', opacity: 0 },
                { transform: 'translate(-50%, 2px) scale(.9)', opacity: 1, offset: 0.7 },
                { transform: 'translate(-50%, 0) scale(1)', opacity: 1 }
            ], { duration: 360, easing: 'ease-in' });
        }
    }

    // flies to a rect and goes away (take off / delete)
    function flyOut(note, to, kind, done) {
        if (REDUCED.matches || !note.animate) { done(); return; }
        var r = note.getBoundingClientRect(), frames, dur;
        if (kind === 'delete') {
            // crumple, then blow away
            dur = 650;
            frames = [
                { transform: 'scale(1) rotate(0)', opacity: 1, filter: 'none' },
                { transform: 'scale(.55, .45) rotate(-25deg)', opacity: 1, filter: 'brightness(.92) contrast(1.1)', offset: 0.35 },
                { transform: 'translate(140px, -260px) scale(.12) rotate(320deg)', opacity: 0, filter: 'brightness(.9)' }
            ];
        } else {
            dur = 750;
            var tx = to.left + to.width / 2 - (r.left + r.width / 2);
            var ty = to.top + to.height / 2 - (r.top + r.height / 2);
            var s1 = clamp(to.width / r.width, 0.06, 1), N = 14;
            frames = [];
            for (var i = 0; i <= N; i++) {
                var t = i / N, a = 1 - t;
                var x = 2 * a * t * (tx * 0.2) + t * t * tx;
                var y = 2 * a * t * (ty * 0.2 - 120) + t * t * ty;
                var flap = Math.sin(t * Math.PI * 4) * 30 * t;
                frames.push({
                    offset: t,
                    transform: 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px) perspective(600px) rotateX(' + flap.toFixed(1) + 'deg) rotate(' + (t * 200).toFixed(1) + 'deg) scale(' + (1 + (s1 - 1) * t).toFixed(3) + ')',
                    opacity: t > 0.85 ? (1 - t) / 0.15 : 1
                });
            }
        }
        var anim = note.animate(frames, { duration: dur, easing: 'cubic-bezier(.5,0,.6,1)', fill: 'forwards' });
        anim.onfinish = done;
    }

    function bump(note) {
        if (!note.animate || REDUCED.matches) return;
        var tilt = parseFloat(note.style.getPropertyValue('--sn-tilt')) || 0;
        note.animate([
            { transform: 'rotate(' + tilt + 'deg) translateY(0)' },
            { transform: 'rotate(' + (tilt - 4) + 'deg) translateY(-14px) scale(1.04)' },
            { transform: 'rotate(' + (tilt + 3) + 'deg) translateY(0)' },
            { transform: 'rotate(' + tilt + 'deg)' }
        ], { duration: 520, easing: 'ease-out' });
    }

    // ---------- stuck note ----------
    var DEF_W = 280, DEF_H = 250;
    function noteSize(d) {
        // 160 x 120 (the smallest size) was saved by mistake when a note was taken off the screen: use the default
        var tiny = d.width === 160 && d.height === 120;
        var w = (!tiny && d.width) || DEF_W, h = (!tiny && d.height) || DEF_H;
        return { w: Math.min(w, window.innerWidth - 24), h: Math.min(h, window.innerHeight - 24) };
    }

    function placeNote(n) {
        var d = n.data, e = n.el, sz = noteSize(d);
        var x = d.pos_x == null ? 0.5 : d.pos_x, y = d.pos_y == null ? 0.3 : d.pos_y;
        e.style.left = clamp(x * window.innerWidth, 8, window.innerWidth - sz.w - 8) + 'px';
        e.style.top = clamp(y * window.innerHeight, 8, window.innerHeight - 48) + 'px';
    }

    function setColor(n, c) {
        COLORS.forEach(function (k) { n.el.classList.remove('sn-c-' + k); });
        n.el.classList.add('sn-c-' + c);
        var dots = n.el.querySelectorAll('.sn-dot');
        for (var i = 0; i < dots.length; i++) dots[i].classList.toggle('is-on', dots[i].getAttribute('data-c') === c);
    }

    function toFront(n) { n.el.style.zIndex = String(++topZ); }

    function mount(n, flyFrom) {
        ensureLayer();
        var d = n.data;
        var e = el('div', 'sn-note');
        e.setAttribute('data-k', n.k);
        e.style.setProperty('--sn-tilt', tiltOf(n.k) + 'deg');
        var sz = noteSize(d);
        e.style.width = sz.w + 'px';
        e.style.height = sz.h + 'px';

        var dots = COLORS.map(function (c) {
            return '<button type="button" class="sn-dot sn-c-' + c + '" data-c="' + c + '" title="' + c.charAt(0).toUpperCase() + c.slice(1) + '"></button>';
        }).join('');
        e.innerHTML =
            '<span class="sn-tack" aria-hidden="true"></span>' +
            '<div class="sn-bar" title="Drag to move">' +
                '<span class="sn-dots">' + dots + '</span>' +
                '<span class="sn-status"></span>' +
                '<button type="button" class="sn-act sn-unpin" title="Take off the screen (keeps it in your notes)"><i class="ft-minus"></i></button>' +
                '<button type="button" class="sn-act sn-del" title="Delete note"><i class="ft-trash-2"></i></button>' +
            '</div>' +
            '<textarea class="sn-body" placeholder="Write a note... (Ctrl+S to save)" spellcheck="false"></textarea>' +
            '<span class="sn-curl" aria-hidden="true"></span>';
        var ta = e.querySelector('.sn-body');
        ta.value = d.body || '';
        n.el = e;
        setColor(n, d.color || 'yellow');
        layer.appendChild(e);
        placeNote(n);
        toFront(n);

        ta.addEventListener('input', function () { save(n.k, { body: ta.value }); refreshPanel(); });
        e.addEventListener('pointerdown', function () { toFront(n); }, true);
        e.querySelector('.sn-dots').addEventListener('click', function (ev) {
            var c = ev.target.getAttribute && ev.target.getAttribute('data-c');
            if (!c) return;
            setColor(n, c);
            save(n.k, { color: c });
            refreshPanel();
        });
        e.querySelector('.sn-unpin').addEventListener('click', function () { unstick(n.k); });
        e.querySelector('.sn-del').addEventListener('click', function () { removeNote(n.k); });
        e.querySelector('.sn-bar').addEventListener('pointerdown', dragStart);

        // remember a size the user drags with the corner
        if (window.ResizeObserver) {
            var first = true;
            var ro = new ResizeObserver(function () {
                if (first) { first = false; return; }
                clearTimeout(e._rs);
                e._rs = setTimeout(function () {
                    // taken off / deleted: the size reads 0, it is not a user resize
                    if (n.el !== e || !e.isConnected || e.classList.contains('is-leaving')) { ro.disconnect(); return; }
                    var w = Math.round(e.offsetWidth), h = Math.round(e.offsetHeight);
                    if (!w || !h) return;
                    if (w !== d.width || h !== d.height) save(n.k, { width: clamp(w, 160, 640), height: clamp(h, 120, 640) });
                }, 400);
            });
            ro.observe(e);
        }

        if (flyFrom) flyIn(e, flyFrom, function () { ta.focus(); });
        return e;
    }

    // ---------- drag (the bar is the handle) ----------
    var drag = null;
    function dragStart(ev) {
        if (ev.button !== 0 || ev.target.closest('button')) return;
        var e = ev.currentTarget.closest('.sn-note'), n = notes[e.getAttribute('data-k')];
        var r = e.getBoundingClientRect();
        drag = { n: n, id: ev.pointerId, dx: ev.clientX - r.left, dy: ev.clientY - r.top, lx: ev.clientX, lt: performance.now(), tilt: 0, moved: false };
        try { ev.currentTarget.setPointerCapture(ev.pointerId); } catch (x) {}
        ev.currentTarget.addEventListener('pointermove', dragMove);
        ev.currentTarget.addEventListener('pointerup', dragEnd);
        ev.currentTarget.addEventListener('pointercancel', dragEnd);
        ev.preventDefault();
    }
    function dragMove(ev) {
        if (!drag || ev.pointerId !== drag.id) return;
        var e = drag.n.el;
        if (!drag.moved) { drag.moved = true; e.classList.add('is-lifted'); }
        var now = performance.now(), dt = Math.max(1, now - drag.lt);
        var vx = (ev.clientX - drag.lx) / dt;                 // px per ms
        drag.lx = ev.clientX; drag.lt = now;
        // paper swings with the speed of the hand
        drag.tilt += (clamp(vx * 18, -16, 16) - drag.tilt) * 0.25;
        e.style.left = clamp(ev.clientX - drag.dx, 4 - e.offsetWidth * 0.6, window.innerWidth - e.offsetWidth * 0.4) + 'px';
        e.style.top = clamp(ev.clientY - drag.dy, 4, window.innerHeight - 40) + 'px';
        e.style.transform = 'rotate(' + drag.tilt.toFixed(1) + 'deg) scale(1.05)';
    }
    function dragEnd(ev) {
        if (!drag || ev.pointerId !== drag.id) return;
        var d = drag, e = d.n.el;
        drag = null;
        ev.currentTarget.removeEventListener('pointermove', dragMove);
        ev.currentTarget.removeEventListener('pointerup', dragEnd);
        ev.currentTarget.removeEventListener('pointercancel', dragEnd);
        e.classList.remove('is-lifted');
        e.style.transform = '';
        if (!d.moved) return;
        land(e);
        var r = e.getBoundingClientRect();
        save(d.n.k, {
            pos_x: +clamp(r.left / window.innerWidth, 0, 1).toFixed(4),
            pos_y: +clamp(r.top / window.innerHeight, 0, 1).toFixed(4)
        });
    }

    window.addEventListener('resize', function () {
        Object.keys(notes).forEach(function (id) { if (notes[id].el) placeNote(notes[id]); });
        if (panel) placePanel();
    });

    // ---------- actions ----------
    function freeSpot() {
        var k = Object.keys(notes).filter(function (id) { return notes[id].el; }).length % 6;
        return { x: +(0.36 + k * 0.035).toFixed(4), y: +(0.22 + k * 0.05).toFixed(4) };
    }

    function rectFrom(src) {
        var t = src || anchor();
        return t ? t.getBoundingClientRect() : null;
    }

    function createNote() {
        var spot = freeSpot(), k = 'n' + (++newNo) + '-' + Date.now();
        var n = notes[k] = { k: k, el: null, data: { id: null, body: '', color: 'yellow', pinned: true, pos_x: spot.x, pos_y: spot.y, width: null, height: null } };
        if (isHidden()) setHidden(false);
        mount(n, rectFrom());
        save(k, {});
        refreshPanel();
    }

    function stick(id, srcEl) {
        var n = notes[id];
        if (!n) return;
        if (n.el) { toFront(n); bump(n.el); return; }
        if (isHidden()) setHidden(false);
        var patch = { pinned: true };
        if (n.data.pos_x == null) { var s = freeSpot(); patch.pos_x = s.x; patch.pos_y = s.y; }
        Object.assign(n.data, patch);
        mount(n, rectFrom(srcEl));
        save(id, patch);
        refreshPanel();
    }

    function unstick(id) {
        var n = notes[id];
        if (!n || !n.el) return;
        var e = n.el;
        n.el = null;
        e.classList.add('is-leaving');
        flyOut(e, rectFrom(), 'off', function () { if (e.parentNode) e.parentNode.removeChild(e); });
        save(id, { pinned: false });
        refreshPanel();
    }

    function confirmDelete(n) {
        if (!(n.data.body || '').trim()) return Promise.resolve(true); // empty note: no question
        if (window.Swal && window.Swal.fire) {
            return window.Swal.fire({
                title: 'Delete this note?',
                text: 'This cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel'
            }).then(function (r) { return !!r.isConfirmed; });
        }
        return Promise.resolve(window.confirm('Delete this note?'));
    }

    function removeNote(id) {
        var n = notes[id];
        if (!n) return;
        confirmDelete(n).then(function (ok) {
            if (!ok) return;
            delete dirty[id];
            if (n.data.id) deleted.push(n.data.id); // not saved yet: nothing to delete on the server
            var e = n.el;
            delete notes[id];
            refreshPanel();
            if (e) {
                e.classList.add('is-leaving');
                flyOut(e, null, 'delete', function () { if (e.parentNode) e.parentNode.removeChild(e); });
            }
            if (hasWork()) schedule();
        });
    }

    // ---------- panel ----------
    var EMPTY_SVG = '<svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg"><g transform="translate(0 1)" fill="none" fill-rule="evenodd"><ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7"></ellipse><g fill-rule="nonzero" stroke="#d9d9d9"><path d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z"></path><path d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z" fill="#fafafa"></path></g></g></svg>';

    function placePanel() {
        var b = anchor();
        if (!panel || !b) return;
        var r = b.getBoundingClientRect(), w = panel.offsetWidth;
        panel.style.top = Math.round(r.bottom + 10) + 'px';
        panel.style.left = Math.round(clamp(r.right - w, 8, window.innerWidth - w - 8)) + 'px';
    }

    function closePanel() {
        if (panel && panel.parentNode) panel.parentNode.removeChild(panel);
        panel = null;
        var b = btn();
        if (b) b.classList.remove('is-open');
    }

    function fmtDate(s) {
        var d = new Date(s);
        if (isNaN(d)) return '';
        return d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) + ', ' +
            d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
    }

    function refreshPanel() {
        if (!panel) return;
        var list = panel.querySelector('.sn-list');
        var ids = Object.keys(notes).sort(function (a, b) {
            return String(notes[b].data.updated_at || '').localeCompare(String(notes[a].data.updated_at || '')) || (b < a ? -1 : 1);
        });
        panel.querySelector('.sn-count').textContent = ids.length ? '(' + ids.length + ')' : '';
        var hideBtn = panel.querySelector('.sn-hide');
        hideBtn.innerHTML = isHidden() ? '<i class="ft-eye"></i>' : '<i class="ft-eye-off"></i>';
        hideBtn.title = isHidden() ? 'Show the notes on the screen' : 'Hide the notes on the screen for now';
        if (!ids.length) {
            list.innerHTML = '<div class="sn-empty">' + EMPTY_SVG + '<p class="text-muted mt-3 mb-1">No notes found</p>' +
                '<small class="text-muted">Click "New note" to stick one on the screen.</small></div>';
            return;
        }
        list.innerHTML = '';
        ids.forEach(function (id) {
            var d = notes[id].data, stuck = !!notes[id].el;
            var row = el('div', 'sn-item sn-c-' + (d.color || 'yellow') + (stuck ? ' is-stuck' : ''));
            var text = (d.body || '').trim();
            row.innerHTML =
                '<div class="sn-item-main" title="' + (stuck ? 'Show on the screen' : 'Stick on the screen') + '">' +
                    '<div class="sn-item-text"></div>' +
                    '<div class="sn-item-meta"></div>' +
                '</div>' +
                '<button type="button" class="sn-act sn-item-pin" title="' + (stuck ? 'Take off the screen' : 'Stick on the screen') + '"><i class="' + (stuck ? 'ft-minus-circle' : 'ft-map-pin') + '"></i></button>' +
                '<button type="button" class="sn-act sn-item-del" title="Delete note"><i class="ft-trash-2"></i></button>';
            var t = row.querySelector('.sn-item-text');
            if (text) t.textContent = text; else { t.textContent = 'Empty note'; t.classList.add('is-empty'); }
            row.querySelector('.sn-item-meta').textContent = (stuck ? 'On the screen · ' : '') + fmtDate(d.updated_at);
            row.querySelector('.sn-item-main').addEventListener('click', function () { stick(id, row); });
            row.querySelector('.sn-item-pin').addEventListener('click', function () { if (notes[id].el) unstick(id); else stick(id, row); });
            row.querySelector('.sn-item-del').addEventListener('click', function () { removeNote(id); });
            list.appendChild(row);
        });
    }

    function openPanel() {
        closePanel();
        panel = el('div', 'sn-panel');
        panel.innerHTML =
            '<div class="sn-head">' +
                '<span class="sn-title">Sticky notes <span class="sn-count"></span></span>' +
                '<button type="button" class="sn-act sn-hide"></button>' +
                '<button type="button" class="sn-new"><i class="ft-plus"></i> New note</button>' +
            '</div>' +
            '<div class="sn-list"><div class="sn-empty"><span class="sn-spin"></span></div></div>' +
            '<div class="sn-foot">Drag a note by its top bar to stick it anywhere. Saves by itself; Ctrl+S saves right away.</div>';
        document.body.appendChild(panel);
        var b = btn();
        if (b) b.classList.add('is-open');
        placePanel();
        panel.querySelector('.sn-new').addEventListener('click', createNote);
        panel.querySelector('.sn-hide').addEventListener('click', function () { setHidden(!isHidden()); refreshPanel(); });
        load().then(refreshPanel).catch(function (e) {
            if (!panel) return;
            panel.querySelector('.sn-list').innerHTML = '<div class="sn-empty"><p class="text-danger mb-0"></p></div>';
            panel.querySelector('.sn-list p').textContent = 'Could not load notes. ' + e.message;
        });
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('#stickyNotesBtn');
        if (b) {
            e.preventDefault();
            if (panel) closePanel(); else openPanel();
            return;
        }
        if (!document.documentElement.contains(e.target)) return; // the panel list was just rebuilt
        if (panel && !panel.contains(e.target) && !(e.target.closest && e.target.closest('.sn-note, .swal2-container'))) closePanel();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panel) closePanel(); });

    function start() {
        if (!btn()) return;
        load().catch(function () {}); // stuck notes show up on every page
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
