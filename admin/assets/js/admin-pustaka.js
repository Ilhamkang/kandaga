(() => {
    const modal = document.getElementById('bibRelated');
    const list = modal.querySelector('#bibRelatedList');
    const status = modal.querySelector('#bibRelatedStatus');
    const more = modal.querySelector('#bibMore');
    const base = modal.dataset.base;
    let id, controller;

    function manuscript(item) {
        const link = document.createElement('a');
        link.className = 'list-group-item list-group-item-action text-break';
        link.href = `${base}/detail.php?id=${encodeURIComponent(item.id)}`;
        link.target = '_blank';
        link.rel = 'noopener';
        const title = document.createElement('strong');
        title.textContent = item.judul || 'Tanpa judul';
        const meta = document.createElement('small');
        meta.className = 'd-block text-muted';
        meta.textContent = [item.kode_inventaris, item.nama_tempat].filter(Boolean).join(' · ');
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-arrow-up-right-from-square float-end ms-2';
        icon.setAttribute('aria-label', 'Buka detail di tab baru');
        link.append(icon, title, meta);
        return link;
    }

    async function load() {
        controller?.abort();
        controller = new AbortController();
        const {signal} = controller;
        status.textContent = 'Memuat naskah…';
        more.disabled = true;
        const params = new URLSearchParams({id, source: modal.dataset.source, offset: list.childElementCount});
        try {
            const response = await fetch(`${base}/admin/actions/pustaka-naskah.php?${params}`, {signal});
            const result = await response.json();
            if (signal.aborted) return;
            if (!response.ok || !result.success) throw new Error();
            const rows = result.items.map(manuscript);
            const focusNext = document.activeElement === more;
            list.append(...rows);
            if (focusNext) rows[0]?.focus();
            status.textContent = list.childElementCount ? `${list.childElementCount} naskah ditampilkan` : 'Belum ada naskah terkait.';
            more.hidden = !result.more;
            more.textContent = 'Muat lagi';
        } catch {
            if (signal.aborted) return;
            status.textContent = 'Daftar naskah gagal dimuat. Periksa koneksi atau muat ulang halaman.';
            more.textContent = 'Coba lagi';
            more.hidden = false;
        } finally {
            if (!signal.aborted) more.disabled = false;
        }
    }

    modal.addEventListener('show.bs.modal', event => {
        const source = event.relatedTarget.dataset;
        id = source.bibId;
        modal.querySelector('#bibRelatedSource').textContent = source.bibTitle;
        list.replaceChildren();
        more.hidden = true;
        load();
    });
    modal.addEventListener('hide.bs.modal', () => controller?.abort());
    more.addEventListener('click', load);
})();
