/**
 * 2019-2026 MEG Venture — Hero Slider configuration page.
 *
 * Plain browser JS: language tabs and per-slide edit panels. No jQuery.
 * (1.x depended on $.browser and jQuery.size(), both removed from jQuery years
 * ago, plus a 100 ms polling setInterval that never stopped.)
 */
(function () {
    'use strict';

    function activateTab(id) {
        var panes = document.querySelectorAll('.fs-tab-content .tab-pane');
        var i;
        for (i = 0; i < panes.length; i++) {
            panes[i].classList.toggle('active', panes[i].id === id);
        }

        var links = document.querySelectorAll('.fs-tabs [data-fs-tab]');
        for (i = 0; i < links.length; i++) {
            var li = links[i].parentNode;
            if (li) {
                li.classList.toggle('active', links[i].getAttribute('data-fs-tab') === id);
            }
        }
    }

    document.addEventListener('click', function (event) {
        var tabLink = event.target.closest('[data-fs-tab]');
        if (tabLink) {
            event.preventDefault();
            activateTab(tabLink.getAttribute('data-fs-tab'));
            return;
        }

        var editBtn = event.target.closest('[data-fs-edit]');
        if (editBtn) {
            event.preventDefault();
            var form = document.getElementById(editBtn.getAttribute('data-fs-edit'));
            if (form) {
                form.hidden = !form.hidden;
            }
        }
    });
}());
