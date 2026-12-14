(function () {
    'use strict';

    var DELAY_MS = 400;
    var FOCUS_KEY = 'list-filters-focus';

    var forms = document.querySelectorAll('form[data-live-filter]');

    Array.prototype.forEach.call(forms, function (form) {
        var search = form.querySelector('input[type="search"]');
        var timer = null;

        function send() {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }

        function rememberFocus() {
            try {
                sessionStorage.setItem(FOCUS_KEY, '1');
            } catch (e) {}
        }

        if (search) {
            try {
                if (sessionStorage.getItem(FOCUS_KEY) === '1') {
                    sessionStorage.removeItem(FOCUS_KEY);
                    search.focus();
                    var end = search.value.length;
                    search.setSelectionRange(end, end);
                }
            } catch (e) {}

            search.addEventListener('input', function () {
                clearTimeout(timer);

                timer = setTimeout(function () {
                    if (search.value === search.defaultValue) {
                        return;
                    }

                    rememberFocus();
                    send();
                }, DELAY_MS);
            });
        }

        var instant = form.querySelectorAll('select, input[type="date"]');

        Array.prototype.forEach.call(instant, function (field) {
            field.addEventListener('change', function () {
                clearTimeout(timer);
                send();
            });
        });

        form.addEventListener('submit', function () {
            clearTimeout(timer);
        });
    });
})();