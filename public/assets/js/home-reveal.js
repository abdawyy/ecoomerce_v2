(function () {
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

    var queue = [];
    var frame = 0;
    var rtl = document.documentElement.getAttribute('dir') === 'rtl';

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

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }
            queue.push(entry.target);
            observer.unobserve(entry.target);
        });
        if (queue.length && !frame) {
            frame = window.requestAnimationFrame(flush);
        }
    }, {
        root: null,
        rootMargin: '0px 0px -10% 0px',
        threshold: 0.15,
    });

    nodes.forEach(function (node) {
        observer.observe(node);
    });
})();
