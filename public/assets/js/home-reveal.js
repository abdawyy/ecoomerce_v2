(function () {
    var root = document.documentElement;
    var nodes = Array.prototype.slice.call(document.querySelectorAll('.home-rise'));
    if (!nodes.length) {
        return;
    }

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !('IntersectionObserver' in window)) {
        nodes.forEach(function (node) {
            node.classList.add('is-in');
        });
        return;
    }

    var heroSelector = '.hero-kicker, .hero-content h1, .hero-lead, .hero-actions';
    var immediate = [];
    var watched = [];
    nodes.forEach(function (node) {
        if (node.matches(heroSelector)) {
            immediate.push(node);
        } else {
            watched.push(node);
        }
    });

    var queue = [];
    var frame = 0;
    var rtl = root.getAttribute('dir') === 'rtl';

    function flush() {
        frame = 0;
        var batch = queue.splice(0);
        batch.sort(function (a, b) {
            var ar = a.getBoundingClientRect();
            var br = b.getBoundingClientRect();
            if (Math.abs(ar.top - br.top) > 8) {
                return ar.top - br.top;
            }
            return rtl ? br.left - ar.left : ar.left - br.left;
        });
        batch.forEach(function (node, index) {
            node.style.setProperty('--rise', String(index));
            node.classList.add('is-in');
        });
    }

    try {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                observer.unobserve(entry.target);
                queue.push(entry.target);
            });
            if (queue.length && !frame) {
                frame = window.requestAnimationFrame(flush);
            }
        }, {
            root: null,
            rootMargin: '0px 0px -24px 0px',
            threshold: 0,
        });

        immediate.forEach(function (node, index) {
            node.style.setProperty('--rise', String(index));
            node.classList.add('is-in');
        });
        watched.forEach(function (node) {
            observer.observe(node);
        });
        root.classList.add('home-reveal-on');
    } catch (err) {
        root.classList.remove('home-reveal-on');
    }
})();
