{{--
    Loud alarm for important real-time (Pusher) notifications, e.g. an Output QC Alert.
    A beep-beep alarm made with the Web Audio API (no sound file) plays when the notification reaches the
    bell (no popup). It rings for 10 seconds, or until the user clicks / presses a key on the page.
    Browsers only allow sound after the user has clicked / typed on the page once; the audio is
    unlocked on the first interaction so later alarms can play.
    Used by layouts/header.blade.php: window.meskeyAlarm.handle(pusherData)
--}}
<script>
    (function () {
        if (window.meskeyAlarm) return;

        // Notification titles that ring the alarm (NotificationService::send title)
        var ALARM_TITLES = ['Output QC Alert'];
        var MAX_RING_MS = 10000; // rings for 10 seconds at most

        var ctx = null, gain = null, osc = null, sweepTimer = null, stopTimer = null, ringing = false;

        function audioContext() {
            if (!ctx) {
                var AC = window.AudioContext || window.webkitAudioContext;
                if (!AC) return null;
                ctx = new AC();
            }
            if (ctx.state === 'suspended') ctx.resume();
            return ctx;
        }

        // Unlock audio on the first user interaction (browser autoplay rule)
        function unlock() {
            audioContext();
            ['click', 'keydown', 'touchstart'].forEach(function (ev) { document.removeEventListener(ev, unlock, true); });
        }
        ['click', 'keydown', 'touchstart'].forEach(function (ev) { document.addEventListener(ev, unlock, true); });

        // Beep-beep alarm: 3 short beeps (0.12 s on, 0.08 s off) at 1500 Hz, then a 0.5 s pause, repeating; full volume
        var BEEP_HZ = 1500, BEEP_ON = 0.12, BEEP_GAP = 0.08, BEEPS = 3, PAUSE = 0.5;
        var CYCLE = BEEPS * (BEEP_ON + BEEP_GAP) + PAUSE; // 1.1 s

        function startSiren() {
            var ac = audioContext();
            if (!ac || ringing) return;
            ringing = true;
            gain = ac.createGain();
            gain.gain.value = 0;
            gain.connect(ac.destination);
            osc = ac.createOscillator();
            osc.type = 'square';
            osc.frequency.value = BEEP_HZ;
            osc.connect(gain);
            osc.start();

            // Schedule one beep-beep-beep group (the tone runs all the time; the volume switches it on / off)
            function beepGroup() {
                if (!ringing || !gain) return;
                var t = ac.currentTime + 0.02;
                for (var b = 0; b < BEEPS; b++) {
                    var start = t + b * (BEEP_ON + BEEP_GAP);
                    gain.gain.setValueAtTime(1.0, start);
                    gain.gain.setValueAtTime(0, start + BEEP_ON);
                }
            }
            beepGroup();
            sweepTimer = setInterval(beepGroup, CYCLE * 1000);
            stopTimer = setTimeout(stopSiren, MAX_RING_MS);
        }

        function stopSiren() {
            ringing = false;
            clearInterval(sweepTimer); sweepTimer = null;
            clearTimeout(stopTimer); stopTimer = null;
            try { if (osc) osc.stop(); } catch (e) {}
            try { if (osc) osc.disconnect(); if (gain) gain.disconnect(); } catch (e) {}
            osc = null; gain = null;
        }

        function isAlarmTitle(title) {
            return ALARM_TITLES.indexOf(String(title || '')) !== -1;
        }

        // Ring when the notification reaches the bell: no popup. It stops by itself after MAX_RING_MS,
        // or as soon as the user clicks / presses a key on the page (e.g. opens the bell).
        function stopOnInteraction() {
            stopSiren();
            ['click', 'keydown', 'touchstart'].forEach(function (ev) { document.removeEventListener(ev, stopOnInteraction, true); });
        }
        function ring() {
            if (ringing) return;
            startSiren();
            // let the click that may have caused this event finish before listening
            setTimeout(function () {
                ['click', 'keydown', 'touchstart'].forEach(function (ev) { document.addEventListener(ev, stopOnInteraction, true); });
            }, 300);
        }

        window.meskeyAlarm = {
            handle: function (data) { if (data && isAlarmTitle(data.title)) ring(data); },
            ring: ring,
            stop: stopSiren,
            isAlarmTitle: isAlarmTitle
        };
    })();
</script>
