(() => {
    // Keep only one menu photo open at a time (also on browsers without <details name>).
    const items = document.querySelectorAll('.item details');
    items.forEach((d) => d.addEventListener('toggle', () => {
        if (d.open) items.forEach((other) => { if (other !== d) other.open = false; });
    }));

    const filters = document.querySelector('.filters');
    if (filters) {
        filters.hidden = false;
        filters.addEventListener('click', (ev) => {
            const btn = ev.target.closest('button');
            if (!btn) return;
            filters.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
            document.querySelectorAll('.group').forEach((g) => {
                g.hidden = btn.dataset.filter !== '' && g.dataset.category !== btn.dataset.filter;
            });
        });
    }
})();
