(function () {
    const main = document.getElementById('main');
    if (!main || !main.querySelector('.discount-tabs') || !window.fetch || !window.DOMParser) {
        return;
    }

    let controller = null;
    let current = pageUrl(window.location.href);

    function pageUrl(href) {
        const url = new URL(href, window.location.href);
        url.hash = '';
        return url.href;
    }

    function setLoading(on) {
        main.classList.toggle('is-tab-loading', on);
        main.setAttribute('aria-busy', on ? 'true' : 'false');
    }

    function markTab(href) {
        main.querySelectorAll('.discount-tabs .nav-link').forEach(function (link) {
            link.classList.toggle('active', href ? pageUrl(link.href) === href : link.hasAttribute('aria-current'));
        });
    }

    function syncSidebar(doc) {
        const next = doc.querySelectorAll('#discount-nav a');
        document.querySelectorAll('#discount-nav a').forEach(function (link, index) {
            if (next[index]) {
                link.classList.toggle('active', next[index].classList.contains('active'));
            }
        });
    }

    function runScripts() {
        main.querySelectorAll('script').forEach(function (old) {
            const script = document.createElement('script');
            Array.prototype.forEach.call(old.attributes, function (attr) {
                script.setAttribute(attr.name, attr.value);
            });
            script.textContent = old.textContent;
            old.replaceWith(script);
        });
    }

    function load(href, push) {
        if (controller) {
            controller.abort();
        }
        const request = window.AbortController ? new AbortController() : { abort: function () {} };
        controller = request;
        setLoading(true);

        fetch(href, {
            credentials: 'same-origin',
            headers: { Accept: 'text/html' },
            signal: request.signal,
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Tab request failed');
            }
            return response.text().then(function (html) {
                return { html: html, url: response.url || href };
            });
        }).then(function (result) {
            if (controller !== request) {
                return;
            }
            const doc = new DOMParser().parseFromString(result.html, 'text/html');
            const next = doc.getElementById('main');
            if (!next || !next.querySelector('.discount-tabs')) {
                throw new Error('Unexpected page');
            }

            const focused = main.contains(document.activeElement) && document.activeElement.closest('.discount-tabs');
            if (push) {
                window.history.pushState({ discountTab: true }, '', result.url);
            }
            current = pageUrl(window.location.href);

            main.innerHTML = next.innerHTML;
            syncSidebar(doc);
            runScripts();
            document.dispatchEvent(new CustomEvent('admin:content-loaded', { detail: { root: main } }));

            const active = main.querySelector('.discount-tabs .nav-link.active');
            if (active) {
                revealTab(active);
                if (focused) {
                    active.focus({ preventScroll: true });
                }
            }
            controller = null;
            setLoading(false);
        }).catch(function (error) {
            if (controller !== request || (error && error.name === 'AbortError')) {
                return;
            }
            controller = null;
            if (push) {
                window.location.assign(href);
            } else {
                window.location.reload();
            }
        });
    }

    function revealTab(link) {
        const bar = link.closest('.discount-tabs');
        if (!bar || bar.scrollWidth <= bar.clientWidth) {
            return;
        }
        const barBox = bar.getBoundingClientRect();
        const linkBox = link.getBoundingClientRect();
        if (linkBox.left < barBox.left) {
            bar.scrollLeft -= barBox.left - linkBox.left + 8;
        } else if (linkBox.right > barBox.right) {
            bar.scrollLeft += linkBox.right - barBox.right + 8;
        }
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest && event.target.closest('.discount-tabs a.nav-link');
        if (!link || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
            || (link.target && link.target !== '_self')) {
            return;
        }
        event.preventDefault();

        const href = pageUrl(link.href);
        if (href === current && !controller) {
            return;
        }
        if (href === current) {
            controller.abort();
            controller = null;
            setLoading(false);
            markTab(null);
            return;
        }
        markTab(href);
        load(href, true);
    });

    window.addEventListener('popstate', function () {
        const href = pageUrl(window.location.href);
        if (href !== current) {
            load(href, false);
        } else if (controller) {
            controller.abort();
            controller = null;
            setLoading(false);
            markTab(null);
        }
    });

    const initial = main.querySelector('.discount-tabs .nav-link.active');
    if (initial) {
        revealTab(initial);
    }
})();
