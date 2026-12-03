(function () {
    var root = document.querySelector('[data-shop-brands]');
    if (!root) {
        return;
    }

    var track = root.querySelector('.shop-brands-track');
    var dotsWrap = root.querySelector('.shop-brands-dots');
    if (!track || !dotsWrap) {
        return;
    }

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function perPage() {
        return window.matchMedia('(min-width: 768px)').matches ? 6 : 2;
    }

    function pageCount() {
        return Math.max(1, Math.ceil(track.children.length / perPage()));
    }

    function currentPage() {
        var count = pageCount();
        var max = track.scrollWidth - track.clientWidth;
        if (count < 2 || max <= 1) {
            return 0;
        }

        return Math.round((track.scrollLeft / max) * (count - 1));
    }

    function go(page) {
        var count = pageCount();
        var index = Math.max(0, Math.min(count - 1, page));
        var max = track.scrollWidth - track.clientWidth;
        var left = count === 1 ? 0 : (max * index) / (count - 1);
        track.scrollTo({ left: left, behavior: reduce ? 'auto' : 'smooth' });
    }

    function paint() {
        var count = pageCount();
        var active = currentPage();
        dotsWrap.hidden = count < 2;
        dotsWrap.replaceChildren();

        for (var i = 0; i < count; i++) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'shop-brands-dot' + (i === active ? ' is-active' : '');
            button.setAttribute('aria-label', String(i + 1));
            button.addEventListener('click', function (page) {
                return function () {
                    go(page);
                };
            }(i));
            dotsWrap.appendChild(button);
        }
    }

    var frame = 0;
    track.addEventListener('scroll', function () {
        window.cancelAnimationFrame(frame);
        frame = window.requestAnimationFrame(function () {
            var active = currentPage();
            dotsWrap.querySelectorAll('.shop-brands-dot').forEach(function (button, index) {
                button.classList.toggle('is-active', index === active);
            });
        });
    }, { passive: true });

    window.addEventListener('resize', paint);
    paint();
})();
