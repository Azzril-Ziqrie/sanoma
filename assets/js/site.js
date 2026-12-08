(() => {
    const book = document.querySelector('.book');
    const turn = document.querySelector('.turn');
    if (!book) return;
    const [prev, next] = turn.querySelectorAll('button');
    const update = () => {
        prev.disabled = book.scrollLeft < 5;
        next.disabled = book.scrollLeft + book.clientWidth > book.scrollWidth - 5;
    };
    turn.hidden = false;
    turn.addEventListener('click', (ev) => {
        const btn = ev.target.closest('button');
        if (btn) book.scrollBy({ left: btn.dataset.turn * book.clientWidth });
    });
    // Category links turn the book without scrolling the page sideways or adding history.
    document.querySelector('.marks').addEventListener('click', (ev) => {
        const link = ev.target.closest('a');
        if (!link) return;
        ev.preventDefault();
        const leaf = document.querySelector(link.getAttribute('href'));
        book.scrollBy({ left: leaf.getBoundingClientRect().left - book.getBoundingClientRect().left - book.clientLeft });
    });
    book.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
})();

(() => {
    const box = document.querySelector('.slides');
    const controls = box?.querySelector('.controls');
    if (!controls) return;
    const slides = box.querySelectorAll('.slide');
    const play = controls.querySelector('[data-play]');
    let at = 0, timer = null;
    // dir 1: the next photo comes in from the right; -1: from the left.
    const show = (n, dir = 1) => {
        const old = slides[at];
        at = (n + slides.length) % slides.length;
        old.classList.remove('on');
        slides[at].classList.add('on');
        if (old === slides[at] || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const timing = { duration: 800, easing: 'cubic-bezier(.65, 0, .35, 1)' };
        const shown = { opacity: 1, visibility: 'visible' };
        old.animate([{ ...shown, transform: 'none' }, { ...shown, transform: `translateX(${-100 * dir}%)` }], timing);
        slides[at].animate([{ transform: `translateX(${100 * dir}%)` }, { transform: 'none' }], timing);
    };
    const run = (on) => {
        clearInterval(timer);
        timer = on ? setInterval(() => show(at + 1), box.dataset.seconds * 1000) : null;
        play.textContent = on ? 'Pause' : 'Play';
    };
    controls.hidden = false;
    // Swipe on phones. Listens on the page because the logo and text lie over the photos.
    let from = null;
    document.addEventListener('touchstart', (ev) => { from = ev.touches[0]; }, { passive: true });
    document.addEventListener('touchend', (ev) => {
        if (!from) return;
        const dx = ev.changedTouches[0].clientX - from.clientX;
        const dy = ev.changedTouches[0].clientY - from.clientY;
        from = null;
        if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy)) return;
        const dir = dx < 0 ? 1 : -1;
        show(at + dir, dir);
        run(false);
    }, { passive: true });
    controls.addEventListener('click', (ev) => {
        const btn = ev.target.closest('button');
        if (!btn) return;
        if (btn === play) run(!timer);
        else { show(at + Number(btn.dataset.step), Math.sign(btn.dataset.step)); run(false); }
    });
    run(!matchMedia('(prefers-reduced-motion: reduce)').matches);
})();
