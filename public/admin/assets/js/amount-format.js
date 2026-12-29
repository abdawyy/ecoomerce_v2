(function () {
    function digits(value) {
        return value
            .replace(/[٠-٩]/g, function (d) { return String(d.charCodeAt(0) - 1632); })
            .replace(/[۰-۹]/g, function (d) { return String(d.charCodeAt(0) - 1776); })
            .replace(/٫/g, '.');
    }

    function format(value) {
        const clean = digits(value).replace(/[^\d.]/g, '');
        const dot = clean.indexOf('.');
        let whole = dot === -1 ? clean : clean.slice(0, dot);
        whole = whole.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        if (dot === -1) return whole;
        const fraction = clean.slice(dot + 1).replace(/\./g, '').slice(0, 2);
        return (whole || '0') + '.' + fraction;
    }

    function bind(input) {
        if (input.dataset.amountBound === '1') return;
        input.dataset.amountBound = '1';

        input.addEventListener('input', function () {
            const caret = input.selectionStart ?? input.value.length;
            const before = digits(input.value.slice(0, caret)).replace(/[^\d.]/g, '').length;
            const next = format(input.value);
            if (next === input.value) return;
            input.value = next;

            let position = 0;
            let seen = 0;
            while (position < next.length && seen < before) {
                if (next[position] !== ',') seen++;
                position++;
            }
            input.setSelectionRange(position, position);
        });

        input.addEventListener('blur', function () {
            const plain = input.value.replace(/,/g, '');
            if (plain === '' || isNaN(Number(plain))) return;
            const amount = Math.round(Number(plain) * 100) / 100;
            const places = Number.isInteger(amount) ? 0 : 2;
            input.value = amount.toLocaleString('en-US', {
                minimumFractionDigits: places,
                maximumFractionDigits: places,
            });
        });
    }

    function setup(root) {
        root.querySelectorAll('input[data-amount]').forEach(bind);
    }

    setup(document);
    document.addEventListener('admin:content-loaded', function (event) {
        setup(event.detail.root);
    });
})();
