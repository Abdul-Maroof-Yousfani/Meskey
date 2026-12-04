{{--
    Loud beep-beep alarm for important real-time notifications (Output QC Alert), with no popup.
    Rings when the notification reaches the bell (Pusher), or on page load when the newest unread
    notification is a QC Alert this browser has not rung for yet.

    Sound: a beep-beep WAV made here in the browser (no sound file) played by an <audio> element.
    Browsers block sound until the user has interacted with the site; <audio> follows the site-wide rule
    (a click anywhere on the app before is enough), unlike Web Audio which waits for a click on this very page.
    If the browser still blocks it, the alarm waits and rings on the user's next click / key press.

    Stops after MAX_RING_MS, or on a click / key press once it is actually sounding.
    Used by layouts/header.blade.php: window.meskeyAlarm.handle(pusherData), window.meskeyAlarm.ringOnLoad(latest)
--}}
<script>
    (function () {
        if (window.meskeyAlarm) return;

        // Alarm paused for now: set to true to turn the beep-beep sound back on
        var ALARM_ENABLED = false;

        // Notification titles that ring the alarm (NotificationService::send title)
        var ALARM_TITLES = ['Output QC Alert'];
        var MAX_RING_MS = 10000; // rings for 10 seconds at most

        // Beep-beep: 3 short beeps (0.12 s on, 0.08 s off) at 1500 Hz, then a 0.5 s pause (one 1.1 s loop)
        var BEEP_HZ = 1500, BEEP_ON = 0.12, BEEP_GAP = 0.08, BEEPS = 3, PAUSE = 0.5, VOLUME = 0.9;

        var INTERACTION_EVENTS = ['pointerdown', 'keydown', 'touchstart'];
        var audio = null, ringing = false, pending = false, stopTimer = null;

        // One loop of the beep pattern as a WAV (16-bit mono PCM) -> Blob URL
        function beepWavUrl() {
            var rate = 22050, cycle = BEEPS * (BEEP_ON + BEEP_GAP) + PAUSE, n = Math.round(rate * cycle);
            var buf = new ArrayBuffer(44 + n * 2), v = new DataView(buf), phase = 0;
            function str(o, s) { for (var i = 0; i < s.length; i++) v.setUint8(o + i, s.charCodeAt(i)); }
            str(0, 'RIFF'); v.setUint32(4, 36 + n * 2, true); str(8, 'WAVE'); str(12, 'fmt ');
            v.setUint32(16, 16, true); v.setUint16(20, 1, true); v.setUint16(22, 1, true); v.setUint32(24, rate, true);
            v.setUint32(28, rate * 2, true); v.setUint16(32, 2, true); v.setUint16(34, 16, true); str(36, 'data'); v.setUint32(40, n * 2, true);
            for (var i = 0; i < n; i++) {
                var t = i / rate, on = t < BEEPS * (BEEP_ON + BEEP_GAP) && (t % (BEEP_ON + BEEP_GAP)) < BEEP_ON;
                phase += BEEP_HZ / rate; phase -= Math.floor(phase);
                v.setInt16(44 + i * 2, on ? (phase < 0.5 ? 1 : -1) * 0.8 * 32767 : 0, true);
            }
            return URL.createObjectURL(new Blob([buf], { type: 'audio/wav' }));
        }

        function getAudio() {
            if (!audio) {
                audio = new Audio(beepWavUrl());
                audio.loop = true;
                audio.preload = 'auto';
                audio.volume = VOLUME;
            }
            return audio;
        }

        function addListeners(fn) { INTERACTION_EVENTS.forEach(function (ev) { document.addEventListener(ev, fn, true); }); }
        function removeListeners(fn) { INTERACTION_EVENTS.forEach(function (ev) { document.removeEventListener(ev, fn, true); }); }

        // First interaction on the page: warm the audio up (play muted for a moment) so later alarms can sound
        function unlock() {
            removeListeners(unlock);
            if (ringing || pending) return;
            var a = getAudio();
            a.muted = true;
            var p = a.play();
            if (p && p.then) p.then(function () { if (!ringing) { a.pause(); a.currentTime = 0; } a.muted = false; }).catch(function () { a.muted = false; });
        }
        if (ALARM_ENABLED) addListeners(unlock);

        function stopAlarm() {
            ringing = false; pending = false;
            clearTimeout(stopTimer); stopTimer = null;
            removeListeners(stopOnInteraction);
            removeListeners(playPending);
            if (audio) { try { audio.pause(); audio.currentTime = 0; } catch (e) {} }
        }

        function stopOnInteraction() { stopAlarm(); }

        // Sound is playing: stop after MAX_RING_MS or on the next click / key (not the one that started it)
        function onStarted() {
            ringing = true; pending = false;
            clearTimeout(stopTimer);
            stopTimer = setTimeout(stopAlarm, MAX_RING_MS);
            setTimeout(function () { if (ringing) addListeners(stopOnInteraction); }, 400);
        }

        // Blocked by the browser: ring on the user's next click / key press
        function playPending() {
            removeListeners(playPending);
            if (!pending) return;
            startSound();
        }

        function startSound() {
            var a = getAudio();
            a.muted = false;
            a.currentTime = 0;
            var p = a.play();
            if (p && p.then) {
                p.then(onStarted).catch(function () { pending = true; addListeners(playPending); });
            } else {
                onStarted();
            }
        }

        // Remember which alerts already rang in this browser (so a page reload does not ring them again)
        var SEEN_KEY = 'meskeyAlarmSeen';
        function alertKey(text) { return String(text || '').replace(/\s+/g, ' ').trim().slice(0, 160); }
        function seen(text) {
            try { return (JSON.parse(localStorage.getItem(SEEN_KEY)) || []).indexOf(alertKey(text)) !== -1; } catch (e) { return false; }
        }
        function markSeen(text) {
            try {
                var list = JSON.parse(localStorage.getItem(SEEN_KEY)) || [];
                var k = alertKey(text);
                if (list.indexOf(k) === -1) list.push(k);
                localStorage.setItem(SEEN_KEY, JSON.stringify(list.slice(-50)));
            } catch (e) {}
        }

        function isAlarmTitle(title) { return ALARM_TITLES.indexOf(String(title || '')) !== -1; }
        function textOf(data) { return (data && (data.clean_text || $('<div>').html(data.message || '').text())) || ''; }

        function ring(data) {
            if (!ALARM_ENABLED) return;
            if (data) markSeen(textOf(data));
            if (ringing || pending) return;
            startSound();
        }

        window.meskeyAlarm = {
            // Pusher notification reached the bell
            handle: function (data) { if (data && isAlarmTitle(data.title)) ring(data); },
            // Page load: newest unread notification (only QC Alerts not rung before in this browser)
            ringOnLoad: function (latest) {
                var text = latest && latest.message;
                if (!text || !/^\s*QC Alert\b/.test(text) || seen(text)) return;
                ring({ title: 'Output QC Alert', clean_text: text });
            },
            ring: ring,
            stop: stopAlarm,
            isAlarmTitle: isAlarmTitle
        };
    })();
</script>
