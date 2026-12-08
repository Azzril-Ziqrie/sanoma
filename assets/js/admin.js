(() => {
    const dialog = document.getElementById('confirm');
    const ask = (title, yes) => {
        document.getElementById('confirm-title').textContent = title;
        dialog.returnValue = 'no';
        dialog.showModal();
        dialog.addEventListener('close', () => { if (dialog.returnValue === 'yes') yes(); }, { once: true });
    };

    // Warn before leaving a form with unsaved changes.
    let dirty = false;
    document.querySelectorAll('form[data-guard]').forEach((form) => {
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('submit', () => { dirty = false; });
    });
    window.addEventListener('beforeunload', (ev) => { if (dirty) ev.preventDefault(); });

    document.addEventListener('submit', (ev) => {
        const form = ev.target;
        if (!form.dataset.confirm || form.dataset.confirmed) return;
        ev.preventDefault();
        const button = ev.submitter;
        ask(form.dataset.confirm, () => { form.dataset.confirmed = '1'; form.requestSubmit(button); });
    });

    document.addEventListener('change', (ev) => {
        if (ev.target.type !== 'file') return;
        const img = document.querySelector(`[data-preview-for="${ev.target.id}"]`);
        if (!img) return;
        const file = ev.target.files[0];
        img.hidden = !file;
        if (file) img.src = URL.createObjectURL(file);
    });

    const search = document.querySelector('[data-search]');
    search?.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        document.querySelectorAll(`${search.dataset.search} tr`).forEach((tr) => {
            tr.hidden = !tr.textContent.toLowerCase().includes(term);
        });
    });

    const list = document.getElementById('qa-list');
    document.getElementById('qa-add')?.addEventListener('click', () => {
        list.append(document.getElementById('qa-template').content.cloneNode(true));
        list.lastElementChild.querySelector('input').focus();
    });
    list?.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-remove]');
        if (!btn) return;
        const row = btn.closest('.qa');
        if (!row.querySelector('textarea').value.trim()) row.remove();
        else ask('Delete this question and its answer?', () => { row.remove(); dirty = true; });
    });
})();
