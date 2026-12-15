/**
 * Success popups close by themselves: no OK button, a short timer instead.
 * Wraps Swal.fire once; load it right after SweetAlert2.
 * Popups that ask something (cancel/deny button, input, custom button text, footer) stay as they are.
 * Pass keepOpen: true to keep a success popup with its OK button (e.g. a summary to read).
 */
(function () {
    var S = window.Swal;
    if (!S || !S.fire || S.fire.__autoClose) {
        return;
    }

    var originalFire = S.fire;

    function isPlainSuccess(o) {
        var buttonText = String(o.confirmButtonText || 'ok').trim().toLowerCase();
        return (o.icon === 'success' || o.type === 'success')
            && !o.showCancelButton && !o.showDenyButton
            && !o.input && !o.preConfirm && !o.footer
            && o.showConfirmButton !== false
            && buttonText === 'ok';
    }

    function messageLength(o) {
        var div = document.createElement('div');
        div.innerHTML = typeof o.html === 'string' ? o.html : '';
        return String(o.text || '').length + div.textContent.length;
    }

    var fire = function () {
        var args = Array.prototype.slice.call(arguments);
        var self = this && this.fire ? this : S;

        // Swal.fire(options) or Swal.fire(title, html, icon)
        var options = args[0] && typeof args[0] === 'object'
            ? Object.assign({}, args[0])
            : { title: args[0], html: args[1], icon: args[2] };

        // keepOpen is ours, SweetAlert does not know it
        if ('keepOpen' in options) {
            var keepOpen = options.keepOpen;
            delete options.keepOpen;
            if (keepOpen) {
                return originalFire.call(self, options);
            }
        }

        if (!isPlainSuccess(options)) {
            var hadKeepOpen = args[0] && typeof args[0] === 'object' && 'keepOpen' in args[0];
            return hadKeepOpen ? originalFire.call(self, options) : originalFire.apply(self, args);
        }

        options.showConfirmButton = false;
        options.timerProgressBar = true;
        if (!options.timer) {
            options.timer = messageLength(options) > 120 ? 3000 : 1500;
        }

        // Code after the popup often waits for OK (result.isConfirmed): closing it counts as OK
        return originalFire.call(self, options).then(function (result) {
            return result && result.isDismissed
                ? { isConfirmed: true, isDenied: false, isDismissed: false, value: true }
                : result;
        });
    };

    fire.__autoClose = true;
    S.fire = fire;
})();
