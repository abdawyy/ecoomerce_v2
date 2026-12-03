(function () {
    const nav = document.querySelector('.navbar.navbar-custom');
    if (!nav) {
        return;
    }

    let lastY = 0;
    let ticking = false;

    function currentY() {
        return window.pageYOffset
            || window.scrollY
            || document.documentElement.scrollTop
            || document.body.scrollTop
            || 0;
    }

    function syncHeaderHeight() {
        const height = Math.round(nav.getBoundingClientRect().height) || 136;
        document.documentElement.style.setProperty('--header-height', height + 'px');
        return height;
    }

    function overlayOpen() {
        return Boolean(
            document.querySelector('#mobileMenu.show')
            || document.querySelector('#searchModal.show')
            || document.querySelector('.navbar-custom .dropdown-menu.show')
        );
    }

    function apply() {
        ticking = false;
        const y = currentY();
        const header = syncHeaderHeight();

        if (overlayOpen() || y <= Math.max(12, header * 0.35)) {
            nav.classList.remove('is-hidden');
            lastY = y;
            return;
        }

        if (y > lastY + 4) {
            nav.classList.add('is-hidden');
        } else if (y < lastY - 4) {
            nav.classList.remove('is-hidden');
        }

        lastY = y;
    }

    function onScroll() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(apply);
        }
    }

    lastY = currentY();
    syncHeaderHeight();

    window.addEventListener('scroll', onScroll, { capture: true, passive: true });
    document.addEventListener('scroll', onScroll, { capture: true, passive: true });
    window.addEventListener('resize', syncHeaderHeight);
    document.addEventListener('shown.bs.offcanvas', apply);
    document.addEventListener('shown.bs.modal', apply);
    document.addEventListener('shown.bs.dropdown', apply);
})();
