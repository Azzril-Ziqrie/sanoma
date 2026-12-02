(() => {
    const root = document.documentElement;
    const loader = document.getElementById('loader');
    if (!loader || !root.classList.contains('loading')) return;

    const LAP = 2400;               // ms for the letters to walk one lap
    const W = 640, H = 606;         // logo canvas size
    const CX = 318, CY = 305;       // centre of the lap
    const letters = [...loader.querySelectorAll('.letter')].map((el) => {
        const x = Number(el.dataset.x), y = Number(el.dataset.y);
        return { el, x, y, r: Math.hypot(x - CX, y - CY), a: Math.atan2(y - CY, x - CX) };
    });

    let start;
    const walk = (now) => {
        start ??= now;
        const t = Math.min(1, (now - start) / LAP);
        const eased = t < 0.5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2;
        letters.forEach((l, i) => {
            const swell = Math.sin(Math.PI * eased);
            // Walk on a wider circle so the letters never cross the hand, then settle back into the logo.
            const r = l.r + (385 - l.r) * Math.min(1, swell * 4);
            const a = l.a + eased * Math.PI * 2;
            const step = Math.sin(t * Math.PI * 14 + i * Math.PI);
            const dx = CX + r * Math.cos(a) - l.x;
            const dy = CY + r * Math.sin(a) - l.y - Math.abs(step) * 18 * swell;
            // translate() percentages are relative to the letter itself
            l.el.style.transform = `translate(${(dx / l.el.dataset.w) * 100}%, ${(dy / l.el.dataset.h) * 100}%) rotate(${step * 11 * swell}deg)`;
        });
        if (t < 1) requestAnimationFrame(walk);
    };
    requestAnimationFrame(walk);

    const wait = (ms) => new Promise((done) => setTimeout(done, ms));
    const loaded = new Promise((done) => {
        if (document.readyState === 'complete') done();
        else window.addEventListener('load', done, { once: true });
    });

    // Leave after the lap is done and the page is ready (never longer than 5 s).
    // A tap, click or key press skips the intro.
    const skipped = new Promise((done) => {
        loader.addEventListener('pointerdown', done, { once: true });
        window.addEventListener('keydown', done, { once: true });
    });

    Promise.race([skipped, Promise.all([wait(LAP + 350), Promise.race([loaded, wait(5000)])])]).then(() => {
        loader.classList.add('done');
        try { sessionStorage.setItem('sanomaIntro', '1'); } catch (e) { /* private mode */ }
        setTimeout(() => root.classList.remove('loading'), 600);
    });
})();
