(function () {
    "use strict";

    var MOBILE_QUERY = "(max-width: 1024px)";

    function initNavDrawer() {
        var toggle = document.querySelector("[data-nav-toggle]");
        if (!toggle) {
            return;
        }
        var body = document.body;

        function setOpen(open) {
            body.classList.toggle("nav-open", open);
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
            toggle.setAttribute("aria-label", open ? "Tutup menu" : "Buka menu");
        }

        toggle.addEventListener("click", function () {
            setOpen(!body.classList.contains("nav-open"));
        });

        document.querySelectorAll("[data-nav-close]").forEach(function (el) {
            el.addEventListener("click", function () {
                setOpen(false);
            });
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && body.classList.contains("nav-open")) {
                setOpen(false);
                toggle.focus();
            }
        });

        // Leaving mobile width with the drawer open would leave the body scroll-locked.
        var mq = window.matchMedia(MOBILE_QUERY);
        var onChange = function (e) {
            if (!e.matches) {
                setOpen(false);
            }
        };
        if (mq.addEventListener) {
            mq.addEventListener("change", onChange);
        } else if (mq.addListener) {
            mq.addListener(onChange);
        }
    }

    document.addEventListener("DOMContentLoaded", initNavDrawer);
})();
