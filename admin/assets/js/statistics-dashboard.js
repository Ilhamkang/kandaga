(function () {
    'use strict';
    var root = document.getElementById('statisticsDashboard');
    if (!root) return;

    var endpoint = root.getAttribute('data-detail-endpoint');
    var modal = document.getElementById('statisticsDetailModal');
    var title = document.getElementById('statisticsDetailTitle');
    var body = document.getElementById('statisticsDetailBody');
    var cache = Object.create(null);
    var activeRequest = null;
    var charts = [];
    var renderSerial = 0;
    var numberFormat = new Intl.NumberFormat('id-ID');

    function text(value) {
        return value === null || typeof value === 'undefined' || value === '' ? '—' : String(value);
    }
    function format(value) {
        if (value === null || typeof value === 'undefined' || value === '') return '—';
        var number = Number(value);
        return Number.isFinite(number) && String(value).match(/^\d+(\.\d+)?$/)
            ? numberFormat.format(number)
            : text(value);
    }
    function percent(value) {
        var number = Number(value);
        return Number.isFinite(number)
            ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(number) + '%'
            : '—';
    }
    function el(tag, className, content) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (typeof content !== 'undefined') node.textContent = content;
        return node;
    }
    function add(parent, child) {
        parent.appendChild(child);
        return child;
    }
    function destroyCharts() {
        charts.forEach(function (chart) {
            try { chart.destroy(); } catch (error) { /* chart already gone */ }
        });
        charts = [];
    }
    function showModal() {
        if (window.bootstrap && window.bootstrap.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).show();
        else { modal.classList.add('show'); modal.style.display = 'block'; modal.removeAttribute('aria-hidden'); }
    }
    function hideModal() {
        if (window.bootstrap && window.bootstrap.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).hide();
        else { modal.classList.remove('show'); modal.style.display = 'none'; modal.setAttribute('aria-hidden', 'true'); }
    }
    function loading(message) {
        renderSerial += 1;
        destroyCharts();
        body.textContent = '';
        body.appendChild(el('p', 'text-muted mb-0', message || 'Memuat rincian…'));
    }
    function renderTable(payload) {
        renderSerial += 1;
        destroyCharts();
        body.textContent = '';
        var columns = payload.columns || {};
        var rows = payload.rows || [];
        var keys = Object.keys(columns);
        if (!rows.length) {
            body.appendChild(el('p', 'text-muted mb-0', 'Belum ada data untuk ditampilkan.'));
            return;
        }
        var wrap = el('div', 'table-responsive');
        var table = el('table', 'table table-sm table-striped mb-0');
        var thead = el('thead');
        var headRow = el('tr');
        keys.forEach(function (key) { add(headRow, el('th', '', columns[key])); });
        add(thead, headRow);
        add(table, thead);
        var tbody = el('tbody');
        rows.forEach(function (row) {
            var tr = el('tr');
            keys.forEach(function (key) {
                var td = el('td', '', key === 'jumlah' || key === 'views' || key === 'searches' ? format(row[key]) : text(row[key]));
                td.style.overflowWrap = 'anywhere';
                add(tr, td);
            });
            add(tbody, tr);
        });
        add(table, tbody);
        add(wrap, table);
        add(body, wrap);
    }
    function facetTable(headers, rows, emptyMessage) {
        var wrap = el('div', 'admin-facet-table');
        var table = el('table', 'table table-sm table-hover mb-0');
        var thead = el('thead');
        var headRow = el('tr');
        headers.forEach(function (header, index) {
            var th = el('th', index > 0 ? 'text-end' : '', header);
            add(headRow, th);
        });
        add(thead, headRow);
        add(table, thead);
        var tbody = el('tbody');
        if (!rows.length) {
            var empty = el('tr');
            var cell = el('td', 'text-center text-muted py-3', emptyMessage || 'Belum ada data.');
            cell.colSpan = headers.length;
            add(empty, cell);
            add(tbody, empty);
        } else {
            rows.forEach(function (row) {
                var tr = el('tr');
                row.forEach(function (value, index) {
                    var td = el('td', index > 0 ? 'text-end' : '', value);
                    if (index > 0) td.classList.add('text-nowrap');
                    add(tr, td);
                });
                add(tbody, tr);
            });
        }
        add(table, tbody);
        add(wrap, table);
        return wrap;
    }
    function chartCard(titleText) {
        var card = el('div', 'admin-facet-chart');
        add(card, el('h6', '', titleText));
        var canvas = document.createElement('canvas');
        add(card, canvas);
        return { card: card, canvas: canvas };
    }
    function facetPanel(name, active) {
        var panel = el('div', 'admin-facet-panel');
        panel.setAttribute('data-facet-panel', name);
        panel.hidden = !active;
        return panel;
    }
    function renderFacetCharts(facet) {
        if (typeof window.Chart === 'undefined') return;
        destroyCharts();
        var compositionCanvas = body.querySelector('[data-facet-chart="composition"]');
        var categoryCanvas = body.querySelector('[data-facet-chart="category"]');
        var composition = facet.composition || {};
        var categories = Array.isArray(facet.categories) ? facet.categories : [];

        if (compositionCanvas) {
            charts.push(new window.Chart(compositionCanvas, {
                type: 'doughnut',
                data: {
                    labels: composition.labels || [],
                    datasets: [{
                        data: composition.values || [],
                        backgroundColor: ['#0f766e', '#14b8a6', '#5eead4', '#cbd5e1'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.label + ': ' + format(context.parsed) + ' naskah';
                                }
                            }
                        }
                    }
                }
            }));
        }

        if (categoryCanvas) {
            var top = categories.slice(0, 10);
            charts.push(new window.Chart(categoryCanvas, {
                type: 'bar',
                data: {
                    labels: top.map(function (item) { return item.nama || 'Tidak Terdefinisi'; }),
                    datasets: [{
                        label: 'Cakupan',
                        data: top.map(function (item) { return Number(item.pct) || 0; }),
                        backgroundColor: '#0f766e',
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) { return percent(context.parsed.x) + ' dari total naskah'; }
                            }
                        }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { callback: function (value) { return value + '%'; } } },
                        y: { ticks: { font: { size: 10 } } }
                    }
                }
            }));
        }
    }
    function renderFacet(payload) {
        var serial = ++renderSerial;
        destroyCharts();
        var facet = payload.facet || {};
        var summary = facet.summary || {};
        var categories = Array.isArray(facet.categories) ? facet.categories : [];
        var pairs = Array.isArray(facet.pairs) ? facet.pairs : [];
        var cross = Array.isArray(facet.cross) ? facet.cross : [];
        var label = facet.label || 'Metadata';

        body.textContent = '';
        var wrap = el('div', 'admin-facet');

        var summaryGrid = add(wrap, el('div', 'admin-facet-summary'));
        [
            ['Naskah berelasi', summary.linked, summary.linkedPct],
            ['Multi-kategori', summary.multi, summary.multiPct],
            ['Tunggal', summary.single, null],
            ['Belum terisi', summary.missing, summary.missingPct]
        ].forEach(function (item) {
            var card = add(summaryGrid, el('div', 'admin-facet-stat'));
            add(card, el('span', '', item[0]));
            add(card, el('strong', '', format(item[1])));
            if (item[2] !== null) add(card, el('small', '', percent(item[2]) + ' dari total'));
        });

        var note = 'Persentase cakupan dihitung dari ' + format(summary.total) + ' naskah unik. Kategori tidak saling eksklusif; satu naskah dapat masuk lebih dari satu kategori.';
        if (facet.key === 'aksara') {
            note += ' Pegon–Arab tetap dihitung sebagai kombinasi karena Pegon adalah aksara Arab yang dimodifikasi.';
        }
        add(wrap, el('p', 'admin-facet-note mb-2', note));

        var tabs = add(wrap, el('ul', 'nav nav-tabs admin-facet-tabs'));
        var tabDefinitions = [['sebaran', 'Sebaran'], ['multi', 'Multi-kategori'], ['cross', 'Silang facet']];
        tabDefinitions.forEach(function (definition, index) {
            var item = add(tabs, el('li', 'nav-item'));
            var button = add(item, el('button', 'nav-link' + (index === 0 ? ' active' : ''), definition[1]));
            button.type = 'button';
            button.setAttribute('data-facet-tab', definition[0]);
            button.setAttribute('aria-selected', index === 0 ? 'true' : 'false');
        });

        var sebaran = add(wrap, facetPanel('sebaran', true));
        var row = add(sebaran, el('div', 'row g-3'));
        var compositionCard = chartCard('Komposisi kategori per naskah');
        compositionCard.canvas.setAttribute('data-facet-chart', 'composition');
        add(add(row, el('div', 'col-lg-5')), compositionCard.card);
        var categoryCard = chartCard('Cakupan kategori teratas (% dari total naskah)');
        categoryCard.canvas.setAttribute('data-facet-chart', 'category');
        add(add(row, el('div', 'col-lg-7')), categoryCard.card);

        add(sebaran, el('h6', 'text-muted text-uppercase small fw-bold mt-3 mb-2', 'Tabel kategori ' + label));
        add(sebaran, facetTable(
            ['Kategori', 'Naskah', 'Cakupan', 'Multi'],
            categories.map(function (item) {
                return [text(item.nama), format(item.jumlah), percent(item.pct), format(item.multi)];
            }),
            'Belum ada kategori untuk ditampilkan.'
        ));

        var multi = add(wrap, facetPanel('multi', false));
        add(multi, el('p', 'admin-facet-note mb-2', 'Pasangan kategori yang paling sering muncul bersama. Angka dihitung dari naskah unik, bukan jumlah baris relasi.'));
        add(multi, facetTable(
            [label + ' pertama', label + ' kedua', 'Naskah'],
            pairs.map(function (item) {
                return [text(item.nama1), text(item.nama2), format(item.naskah)];
            }),
            'Belum ada pasangan kategori.'
        ));

        var crossPanel = add(wrap, facetPanel('cross', false));
        add(crossPanel, el('p', 'admin-facet-note mb-2', 'Sepuluh kombinasi teratas pada dua facet. Setiap baris adalah jumlah naskah unik.'));
        add(crossPanel, facetTable(
            [facet.cross_left || 'Facet kiri', facet.cross_right || 'Facet kanan', 'Naskah'],
            cross.map(function (item) {
                return [text(item.left), text(item.right), format(item.count)];
            }),
            'Belum ada data silang.'
        ));

        var tabButtons = tabs.querySelectorAll('[data-facet-tab]');
        tabButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                tabButtons.forEach(function (item) {
                    var active = item === button;
                    item.classList.toggle('active', active);
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                wrap.querySelectorAll('[data-facet-panel]').forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-facet-panel') !== button.getAttribute('data-facet-tab');
                });
            });
        });

        add(body, wrap);
        window.setTimeout(function () {
            if (serial !== renderSerial) return;
            renderFacetCharts(facet);
        }, 200);
    }
    function render(payload) {
        if (payload.facet) renderFacet(payload);
        else renderTable(payload);
    }
    function load(type, label) {
        var key = type + ':10';
        title.textContent = label || 'Rincian statistik';
        showModal();
        if (cache[key]) { render(cache[key]); return; }
        if (activeRequest) activeRequest.abort();
        loading();
        activeRequest = new AbortController();
        fetch(endpoint + '?type=' + encodeURIComponent(type) + '&limit=10', {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeRequest.signal
        }).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        }).then(function (payload) {
            if (!payload || payload.success !== true) throw new Error(payload && payload.message ? payload.message : 'Respons tidak valid.');
            cache[key] = payload;
            render(payload);
        }).catch(function (error) {
            if (error.name === 'AbortError') return;
            destroyCharts();
            body.textContent = '';
            body.appendChild(el('div', 'alert alert-warning mb-0', 'Rincian belum dapat dimuat. Silakan coba lagi.'));
        }).finally(function () { activeRequest = null; });
    }
    root.querySelectorAll('[data-stat-detail]').forEach(function (button) {
        button.addEventListener('click', function () { load(button.dataset.statDetail, button.dataset.statLabel); });
    });
    modal.querySelectorAll('[data-bs-dismiss="modal"]').forEach(function (button) { button.addEventListener('click', hideModal); });
    modal.addEventListener('hidden.bs.modal', function () {
        renderSerial += 1;
        destroyCharts();
        body.textContent = '';
    });
})();
