(function () {
    'use strict';
    var module = document.getElementById('laporanModule');
    var form = document.getElementById('formLaporan');
    var hasil = document.getElementById('laporanHasil');
    var cetak = document.getElementById('laporanCetak');
    var status = document.getElementById('laporanStatus');
    var btnCetak = document.getElementById('btnCetakLaporan');
    if (!module || !form || !hasil || !cetak || !status || !btnCetak) return;

    var endpoint = module.dataset.endpoint || '';
    var controller = null;

    function paramsFromForm() {
        return new URLSearchParams(new FormData(form));
    }

    function syncUrl(params) {
        if (!window.history || !window.history.replaceState) return;
        var query = params.toString();
        window.history.replaceState(null, '', window.location.pathname + '?page=laporan&' + query);
    }

    function setBusy(busy, message) {
        btnCetak.disabled = busy;
        status.textContent = busy ? (message || 'Memuat laporan…') : '';
    }

    function applyUrlState() {
        var url = new URLSearchParams(window.location.search);
        Array.prototype.forEach.call(form.elements, function (el) {
            if (!el.name || el.disabled) return;
            var value = url.get(el.name);
            if (value === null) return;
            if (el.type === 'checkbox') el.checked = ['1', 'on', 'true'].indexOf(value) !== -1;
            else el.value = value;
        });
        refreshToggleState();
    }

    function refreshToggleState() {
        var domain = form.elements.domain ? form.elements.domain.value : 'naskah';
        var view = form.elements.view ? form.elements.view.value : 'tabel';
        Array.prototype.forEach.call(document.querySelectorAll('[data-laporan-domain]'), function (btn) {
            btn.classList.toggle('active', btn.dataset.laporanDomain === domain);
            btn.setAttribute('aria-pressed', btn.dataset.laporanDomain === domain ? 'true' : 'false');
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-laporan-view]'), function (btn) {
            btn.classList.toggle('active', btn.dataset.laporanView === view);
            btn.setAttribute('aria-pressed', btn.dataset.laporanView === view ? 'true' : 'false');
        });
    }

    function requestReport(params, forPrint) {
        if (controller) controller.abort();
        controller = new AbortController();
        setBusy(true, forPrint ? 'Menyiapkan cetakan…' : 'Memuat laporan…');
        return fetch(endpoint + '?' + params.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            signal: controller.signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        }).then(function (res) {
            if (!res.success) throw new Error(res.message || 'Gagal memuat laporan.');
            if (forPrint) {
                cetak.innerHTML = res.html || '';
                setBusy(false);
                window.print();
            } else {
                hasil.innerHTML = res.html || '';
                setBusy(false);
            }
            return res;
        }).catch(function (error) {
            if (error && error.name === 'AbortError') return null;
            setBusy(false);
            if (window.Swal) window.Swal.fire('Gagal', error.message || 'Gagal memuat laporan.', 'error');
            return null;
        });
    }

    function load(page) {
        var params = paramsFromForm();
        params.set('print', '0');
        params.set('halaman', String(page || 1));
        syncUrl(params);
        return requestReport(params, false);
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (form.elements.halaman) form.elements.halaman.value = '1';
        load(1);
    });

    Array.prototype.forEach.call(document.querySelectorAll('[data-laporan-domain]'), function (btn) {
        btn.addEventListener('click', function () {
            form.elements.domain.value = btn.dataset.laporanDomain;
            form.elements.halaman.value = '1';
            refreshToggleState();
            load(1);
        });
    });

    Array.prototype.forEach.call(document.querySelectorAll('[data-laporan-view]'), function (btn) {
        btn.addEventListener('click', function () {
            form.elements.view.value = btn.dataset.laporanView;
            refreshToggleState();
            load(1);
        });
    });

    var reset = document.getElementById('btnResetLaporan');
    if (reset) {
        reset.addEventListener('click', function () {
            form.reset();
            form.elements.domain.value = 'naskah';
            form.elements.view.value = 'tabel';
            form.elements.halaman.value = '1';
            refreshToggleState();
            load(1);
        });
    }

    hasil.addEventListener('click', function (e) {
        var pageButton = e.target.closest('[data-page]');
        if (!pageButton) return;
        var page = parseInt(pageButton.dataset.page, 10);
        if (!page || isNaN(page)) return;
        if (form.elements.halaman) form.elements.halaman.value = String(page);
        load(page);
        window.scrollTo({ top: hasil.getBoundingClientRect().top + window.scrollY - 80, behavior: 'smooth' });
    });

    btnCetak.addEventListener('click', function () {
        var params = paramsFromForm();
        params.set('print', '1');
        params.set('halaman', '1');
        return requestReport(params, true);
    });

    applyUrlState();
    load(parseInt(form.elements.halaman.value, 10) || 1);
})();
