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

(() => {
    const box = document.querySelector('.slides');
    const controls = box?.querySelector('.controls');
    if (!controls) return;
    const slides = box.querySelectorAll('.slide');
    const play = controls.querySelector('[data-play]');
    let at = 0, timer = null;
    const show = (n) => {
        slides[at].classList.remove('on');
        at = (n + slides.length) % slides.length;
        slides[at].classList.add('on');
    };
    const run = (on) => {
        clearInterval(timer);
        timer = on ? setInterval(() => show(at + 1), box.dataset.seconds * 1000) : null;
        play.textContent = on ? 'Pause' : 'Play';
    };
    controls.hidden = false;
    controls.addEventListener('click', (ev) => {
        const btn = ev.target.closest('button');
        if (!btn) return;
        if (btn === play) run(!timer);
        else { show(at + Number(btn.dataset.step)); run(false); }
    });
    run(!matchMedia('(prefers-reduced-motion: reduce)').matches);
})();
