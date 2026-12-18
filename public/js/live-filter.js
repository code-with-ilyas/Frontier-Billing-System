/**
 * Live filters — no Filter/Apply buttons anywhere.
 *
 * Any form with [data-live-filter] applies itself:
 *  - text inputs debounce ~300ms, selects/dates/checkboxes apply on change
 *  - results are fetched with AJAX and swapped into [data-live-target]
 *  - pagination links inside the target are AJAX-loaded too
 *  - links with [data-live-href] (CSV export / print) always carry the
 *    current filter query string
 * Enter still works (submit is intercepted and applied live).
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-live-filter]').forEach(function (form) {
        var targetSelector = form.getAttribute('data-live-target');
        var target = targetSelector ? document.querySelector(targetSelector) : null;
        var timer = null;

        function currentParams() {
            var params = new URLSearchParams();
            new FormData(form).forEach(function (value, key) {
                params.append(key, value);
            });
            return params;
        }

        function updateLiveLinks(params) {
            document.querySelectorAll('[data-live-href]').forEach(function (link) {
                var base = link.getAttribute('data-live-href');
                var extra = link.getAttribute('data-live-extra') || '';
                var query = params.toString();
                link.href = base + (query ? '?' + query : '') + (extra ? (query ? '&' : '?') + extra : '');
            });
        }

        function swap(url) {
            if (!target) { window.location = url; return; }
            target.style.opacity = '.45';
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var fresh = doc.querySelector(targetSelector);
                    if (fresh) {
                        target.innerHTML = fresh.innerHTML;
                        bindPagination();
                    }
                    target.style.opacity = '';
                    history.replaceState(null, '', url);
                })
                .catch(function () { target.style.opacity = ''; });
        }

        function apply() {
            var params = currentParams();
            updateLiveLinks(params);
            swap(form.action + '?' + params.toString());
        }

        function bindPagination() {
            if (!target) return;
            target.querySelectorAll('.pagination a').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    swap(a.href);
                });
            });
        }

        form.addEventListener('input', function (e) {
            if (e.target.matches('input[type="text"], input[type="search"], input[type="number"]')) {
                clearTimeout(timer);
                timer = setTimeout(apply, 300);
            }
        });

        form.addEventListener('change', function (e) {
            if (e.target.matches('select, input[type="date"], input[type="checkbox"], input[type="radio"]')) {
                apply();
            }
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            apply();
        });

        bindPagination();
        updateLiveLinks(currentParams());
    });
});
