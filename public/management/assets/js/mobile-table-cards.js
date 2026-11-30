/* =====================================================================
   Wide item tables -> cards on mobile (opt-in: tables inside ".sl-page" in the side modal)
   CSS: public/management/assets/css/mobile-ui.css (section 23)

   Only adds classes and data-label to the cells, so the CSS can show every row as a card.
   Rows that come later (AJAX / Add Item) are picked up by the observer. Desktop look does not change.
   ===================================================================== */
(function () {
    'use strict';

    if (window.slTableCardsReady) return;
    window.slTableCardsReady = true;

    function isEmpty(cell) {
        return !cell.children.length && !cell.textContent.trim();
    }

    function label(table) {
        var head = table.tHead;
        if (!head || head.rows.length !== 1) return; // no header / grouped header: stays a scrollable table
        if (table.querySelector('tbody > tr > [rowspan]:not([rowspan="1"])')) return;

        var labels = [];
        Array.prototype.forEach.call(head.rows[0].cells, function (th) {
            var text = th.textContent.replace(/\s+/g, ' ').trim();
            for (var i = 0; i < th.colSpan; i++) labels.push(text);
        });

        var sections = Array.prototype.slice.call(table.tBodies);
        if (table.tFoot) sections.push(table.tFoot);
        sections.forEach(function (section) {
            Array.prototype.forEach.call(section.rows, function (row) {
                var col = 0;
                Array.prototype.forEach.call(row.cells, function (cell, i) {
                    var text = cell.colSpan > 1 ? '' : (labels[col] || '');
                    if (text) cell.setAttribute('data-label', text);
                    else cell.removeAttribute('data-label');
                    // "#" number column is not a title, every other first column (item) is
                    cell.classList.toggle('sl-full', cell.colSpan > 1 || (i === 0 && text !== '#'));
                    cell.classList.toggle('sl-empty', isEmpty(cell) && (section === table.tFoot || !text));
                    col += cell.colSpan;
                });
            });
        });
        table.classList.add('sl-cards');
    }

    function run(root) {
        root.querySelectorAll('.sl-page table').forEach(label);
    }

    function watch(root) {
        var queued = false;
        // childList only: the attributes set above do not trigger it again
        new MutationObserver(function () {
            if (queued) return;
            queued = true;
            requestAnimationFrame(function () {
                queued = false;
                run(root);
            });
        }).observe(root, { childList: true, subtree: true });
        run(root);
    }

    function init() {
        document.querySelectorAll('#modal-sidebar, #modal-sidebar2').forEach(watch);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
