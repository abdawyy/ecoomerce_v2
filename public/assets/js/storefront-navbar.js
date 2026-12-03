(function () {
    const nav = document.querySelector('.navbar.navbar-custom');
    if (!nav) {
        return;
    }

    const threshold = 10;
    let lastY = window.scrollY || 0;
    let ticking = false;

    function overlayOpen() {
        return Boolean(
            document.querySelector('#mobileMenu.show')
            || document.querySelector('#searchModal.show')
            || document.querySelector('.navbar-custom .dropdown-menu.show')
        );
    }

    function apply() {
        ticking = false;
        const y = window.scrollY || 0;

        if (overlayOpen() || y <= threshold) {
            nav.classList.remove('is-hidden');
            lastY = y;
            return;
        }

        if (y > lastY + 2) {
            nav.classList.add('is-hidden');
        } else if (y < lastY - 2) {
            nav.classList.remove('is-hidden');
        }

        lastY = y;
    }

    window.addEventListener('scroll', function () {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(apply);
        }
    }, { passive: true });

    document.addEventListener('shown.bs.offcanvas', apply);
    document.addEventListener('shown.bs.modal', apply);
    document.addEventListener('shown.bs.dropdown', apply);
})();
