(() => {
    const editor = document.getElementById('prefEditor');
    editor.addEventListener('show.bs.modal', event => {
        const form = editor.querySelector('form');
        form.reset();
        form.querySelector('[data-record-id]').value = '';
        const entry = JSON.parse(event.relatedTarget.dataset.entry || 'null');
        editor.querySelector('#prefTitle').textContent = `${entry ? 'Edit' : 'Tambah'} ${editor.dataset.label}`;
        for (const [key, value] of Object.entries(entry || {})) {
            const field = form.elements.namedItem(key);
            if (!field || field.type === 'file') continue;
            if (field.type === 'checkbox') field.checked = Number(value) === 1;
            else field.value = value ?? '';
        }
        const photo = editor.querySelector('#prefPreview');
        if (photo) {
            photo.hidden = !entry?.foto_lokasi;
            if (!photo.hidden) photo.src = editor.dataset.images + encodeURIComponent(entry.foto_lokasi);
            else photo.removeAttribute('src');
        }
    });
    const key = 'kandagaCatalogPrefs';
    let prefs = {};
    try { prefs = JSON.parse(localStorage.getItem(key)) || {}; } catch {}
    const panel = document.querySelector('.pref-panel');
    function apply() {
        panel.classList.toggle('pref-dense', !!prefs.prefCompactRows);
        panel.querySelectorAll('.pref-iso-col').forEach(el => el.hidden = prefs.prefShowIso === false);
        panel.querySelectorAll('.pref-photo-col').forEach(el => el.hidden = prefs.prefShowPhoto === false);
    }
    panel.querySelectorAll('.pref-setting').forEach(input => {
        input.checked = prefs[input.id] ?? (input.id !== 'prefCompactRows');
        input.addEventListener('change', () => {
            prefs[input.id] = input.checked;
            apply();
            try { localStorage.setItem(key, JSON.stringify(prefs)); } catch {}
        });
    });
    apply();
})();
