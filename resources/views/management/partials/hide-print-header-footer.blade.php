{{-- Added to every page by the HidePrintHeaderFooter middleware --}}
<style id="hidePrintHeaderFooter">
    /* Empty margin boxes replace the browser's own header and footer */
    @page {
        @top-left { content: ''; }
        @top-center { content: ''; }
        @top-right { content: ''; }
        @bottom-left { content: ''; }
        @bottom-center { content: ''; }
        @bottom-right { content: ''; }
    }
</style>
<script>
    // Print windows written by JavaScript get the same style just before they print
    (function () {
        var openWindow = window.open;
        window.open = function (url) {
            var opened = openWindow.apply(window, arguments);
            if (opened && !url) {
                var print = opened.print;
                opened.print = function () {
                    var style = document.getElementById('hidePrintHeaderFooter').cloneNode(true);
                    opened.document.head.appendChild(opened.document.importNode(style, true));
                    print.call(opened);
                };
            }
            return opened;
        };
    })();
</script>
