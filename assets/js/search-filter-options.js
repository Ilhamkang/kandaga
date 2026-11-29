/* Context-aware advanced search filters. Option lists are rebuilt from the
 * database after each change, so a choice such as Gebang or Pegon only leaves
 * values that actually co-occur in the catalogue relations. */
(function (window, document) {
    'use strict';

    var modal = document.getElementById('searchFiltersModal');
    if (!modal || !modal.getAttribute('data-options-url') || typeof window.fetch !== 'function') return;

    var names = ['aksara', 'bahasa', 'alas_tulis', 'id_lokasi'];
    var selects = names
        .map(function (name) { return modal.querySelector('select[name="' + name + '"]'); })
        .filter(Boolean);
    if (!selects.length) return;

    var keywordInput = document.querySelector('.kandaga-search-hero input[name="search"]');
    var controller = null;

    function queryString() {
        var params = new URLSearchParams();
        params.set('filter_options', '1');
        if (keywordInput && keywordInput.value.trim() !== '') params.set('search', keywordInput.value.trim());
        selects.forEach(function (select) {
            if (select.value) params.set(select.name, select.value);
        });
        return params.toString();
    }

    function rebuild(select, options) {
        var current = select.value;
        select.innerHTML = '';

        var all = document.createElement('option');
        all.value = '';
        all.textContent = 'Semua';
        select.appendChild(all);

        (options || []).forEach(function (option) {
            var node = document.createElement('option');
            node.value = String(option.id);
            node.textContent = option.nama + ' (' + Number(option.jumlah || 0) + ')';
            if (String(option.id) === current) node.selected = true;
            select.appendChild(node);
        });
    }

    function refresh() {
        if (controller) controller.abort();
        controller = new AbortController();

        var signal = controller.signal;
        var url = modal.getAttribute('data-options-url') + '?' + queryString();
        modal.setAttribute('aria-busy', 'true');

        fetch(url, { signal: signal, headers: { 'X-Requested-With': 'fetch' } })
            .then(function (response) {
                if (!response.ok) throw new Error('Gagal memuat opsi filter.');
                return response.json();
            })
            .then(function (data) {
                selects.forEach(function (select) {
                    rebuild(select, data.options && data.options[select.name]);
                });
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') return;
                // Keep the last known-good option lists when the network fails.
            })
            .finally(function () {
                modal.setAttribute('aria-busy', 'false');
            });
    }

    selects.forEach(function (select) {
        select.addEventListener('change', refresh);
    });
})(window, document);
