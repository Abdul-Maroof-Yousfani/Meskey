/* Day / night / space mode switch: sun / moon / rocket scene, circular reveal, starry sky, cookie save.
   Loaded right after the .space-sky markup (layouts/header.blade.php). */
(function () {
    'use strict';

    // Button order: day -> night -> space -> day. Keys are the "layout" cookie values.
    var NEXT = { light: 'dark', dark: 'space', space: 'light' };
    var LABELS = { light: 'day', dark: 'night', space: 'space' };

    var sky = document.getElementById('spaceSky');
    var drawnFor = '';

    // Extra twinkling stars, painted once per screen size; the rest are in the photo
    function drawStars() {
        if (!sky || !document.body.classList.contains('layout-space')) return;
        var w = window.innerWidth, h = window.innerHeight, dpr = Math.min(window.devicePixelRatio || 1, 2);
        var key = w + 'x' + h + '@' + dpr;
        if (key === drawnFor) return;
        drawnFor = key;

        var canvas = sky.querySelector('canvas'), ctx = canvas.getContext('2d');
        canvas.width = w * dpr;
        canvas.height = h * dpr;
        ctx.scale(dpr, dpr);
        for (var i = Math.round(w * h / 22000); i > 0; i--) {
            ctx.fillStyle = 'rgba(225,232,255,' + (0.4 + Math.random() * 0.6) + ')';
            ctx.beginPath();
            // Upper part only: the bottom of the photo is Earth
            ctx.arc(Math.random() * w, Math.random() * h * 0.78, 0.4 + Math.random() * 0.6, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    // Space photos ready to paint, so the circle does not open on an empty sky (waits 2.5s at most)
    function loadPhotos() {
        if (!sky) return Promise.resolve();
        var ready = Array.prototype.map.call(sky.querySelectorAll('.space-img'), function (img) {
            if (!img.getAttribute('src')) img.src = img.getAttribute('data-src');
            return img.decode().catch(function () {});
        });
        return Promise.race([
            Promise.all(ready),
            new Promise(function (done) { setTimeout(done, 2500); })
        ]);
    }

    function currentMode() {
        var c = document.body.classList;
        return c.contains('layout-space') ? 'space' : c.contains('layout-dark') ? 'dark' : 'light';
    }

    function applyTheme(mode) {
        // Space is built on top of night, so every .layout-dark rule works in both
        document.body.classList.toggle('layout-dark', mode !== 'light');
        document.body.classList.toggle('layout-space', mode === 'space');
        drawStars();

        var btn = document.getElementById('themeModeBtn');
        if (!btn) return;
        var text = 'Switch to ' + LABELS[NEXT[mode]] + ' mode';
        btn.setAttribute('data-next', NEXT[mode]);
        btn.setAttribute('aria-label', text);
        btn.parentNode.setAttribute('data-tip', text);
        var label = btn.querySelector('.hdr-more-text'); // mobile 3-dots menu
        if (label) label.textContent = text;
    }

    // What comes in for each mode; looks and motion are in space-theme.css (.ts-*)
    var SCENES = {
        light: '<span class="ts-rays"></span><span class="ts-sun"></span>',
        dark: '<span class="ts-moon"></span>',
        space: '<span class="ts-flame"></span>' +
            '<svg class="ts-rocket" viewBox="0 0 100 180">' +
            '<defs><linearGradient id="tsHull" x1="0" x2="1">' +
            '<stop offset="0" stop-color="#fff"/><stop offset=".55" stop-color="#e6eaf6"/><stop offset="1" stop-color="#9aa4c4"/>' +
            '</linearGradient></defs>' +
            '<path d="M28 104 6 140v28l26-16zM72 104l22 36v28l-26-16z" fill="#e5484d"/>' +
            '<path d="M38 154h24l5 14H33z" fill="#4b5270"/>' +
            '<path d="M50 4c22 24 28 56 26 92-1 22-5 42-10 60H34c-5-18-9-38-10-60C22 60 28 28 50 4z" fill="url(#tsHull)"/>' +
            '<path d="M50 4c10 11 17 24 21 38H29C33 28 40 15 50 4z" fill="#e5484d"/>' +
            '<circle cx="50" cy="74" r="14" fill="#4b5270"/><circle cx="50" cy="74" r="10" fill="#6fc3ff"/>' +
            '<path d="M43 71a8 8 0 0 1 8-5" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round"/>' +
            '<path d="M50 112v44" stroke="#e5484d" stroke-width="6" stroke-linecap="round"/>' +
            '</svg>'
    };
    var ENTER_MS = 800; // time to come in, before the new look opens

    // Resolves when the reveal is over (at once where it cannot run)
    function revealTheme(mode) {
        var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!document.startViewTransition || calm) {
            applyTheme(mode);
            return Promise.resolve();
        }
        // The circle opens from the sun / moon, or from the rocket's tail near the bottom edge
        var w = window.innerWidth, h = window.innerHeight, rocket = mode === 'space';
        var x = w / 2, y = rocket ? h - 90 : h * 0.42;
        var radius = Math.ceil(Math.hypot(x, Math.max(y, h - y))); // exactly to the farthest corner
        var vars = document.documentElement.style;
        vars.setProperty('--space-reveal-x', x + 'px');
        vars.setProperty('--space-reveal-y', y + 'px');
        vars.setProperty('--space-reveal-r', radius + 'px');
        vars.setProperty('--space-reveal-time', rocket ? '1.3s' : '.9s');
        vars.setProperty('--space-reveal-ease', rocket ? 'cubic-bezier(.6, 0, .6, 1)' : 'cubic-bezier(.65, 0, .25, 1)');

        var scene = document.createElement('div');
        scene.className = 'theme-scene ts-' + mode;
        scene.setAttribute('aria-hidden', 'true');
        scene.innerHTML = '<div class="ts-veil"></div><div class="ts-actor">' + SCENES[mode] + '</div>';
        document.body.appendChild(scene);

        return new Promise(function (resolve) { setTimeout(resolve, ENTER_MS); }).then(function () {
            var change = document.startViewTransition(function () { applyTheme(mode); });
            // Same moment the circle starts, so the rocket and its edge move together
            change.ready.then(function () { scene.classList.add('ts-go'); }).catch(function () {});
            return change.finished;
        }).finally(function () { scene.remove(); });
    }

    // keepalive: the save finishes even if the user leaves the page
    function saveTheme(mode) {
        return fetch('/set-layout-cookie', {
            method: 'POST',
            keepalive: true,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ layout: mode })
        }).then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
        }).catch(function (e) {
            console.error('Failed to save theme', e);
        });
    }

    var changing = false; // clicks during the animation are ignored
    document.addEventListener('click', function (e) {
        if (changing || !e.target.closest || !e.target.closest('#themeModeBtn')) return;
        changing = true;
        var mode = NEXT[currentMode()], saved = false;

        var saving = saveTheme(mode).then(function () { saved = true; });
        var ready = mode === 'space' ? loadPhotos() : Promise.resolve();
        ready.then(function () { return revealTheme(mode); }).catch(function () {}).then(function () {
            changing = false;
            // Slow server: lock the screen until the cookie is saved, or the next page opens in the old theme
            if (saved) return;
            window.showAppLoader('Applying theme...');
            saving.then(window.hideAppLoader);
        });
    });

    // Space is the next click from night: fetch the photos early
    document.addEventListener('pointerover', function (e) {
        if (e.target.closest && e.target.closest('#themeModeBtn[data-next="space"]')) loadPhotos();
    });

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(drawStars, 200);
    });

    drawStars();
})();
