/* Day / night / space mode switch: circular reveal, starry sky, cookie save.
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
    }

    // Resolves when the reveal is over (at once where it cannot run)
    function revealTheme(mode) {
        var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!document.startViewTransition || calm) {
            applyTheme(mode);
            return Promise.resolve();
        }
        // Centre to corner, so the circle ends exactly on the full screen
        var radius = Math.ceil(Math.hypot(window.innerWidth, window.innerHeight) / 2);
        document.documentElement.style.setProperty('--space-reveal-r', radius + 'px');
        return document.startViewTransition(function () { applyTheme(mode); }).finished;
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

    var lastChange = 0;
    document.addEventListener('click', function (e) {
        if (!e.target.closest || !e.target.closest('#themeModeBtn')) return;
        var mode = NEXT[currentMode()], change = ++lastChange, saved = false;

        var saving = saveTheme(mode).then(function () { saved = true; });
        var ready = mode === 'space' ? loadPhotos() : Promise.resolve();
        ready.then(function () {
            if (change === lastChange) return revealTheme(mode);
        }).catch(function () {}).then(function () {
            // Slow server: lock the screen until the cookie is saved, or the next page opens in the old theme
            if (saved || change !== lastChange) return;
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
