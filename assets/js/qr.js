(() => {
    const input = document.getElementById('qr_link');
    const canvas = document.getElementById('qr');
    const buttons = [document.getElementById('qr-download'), document.getElementById('qr-print')];

    const draw = () => {
        let link = '';
        try {
            const u = new URL(input.value.trim());
            if (/^https?:$/.test(u.protocol) && u.href.length <= 500) link = u.href;
        } catch (e) { /* not an address yet */ }
        buttons.forEach((b) => { b.disabled = !link; });
        canvas.hidden = !link;
        if (!link) return;
        const qr = qrcode(0, 'M');
        qr.addData(link);
        qr.make();
        // Four empty modules around the code are needed for scanners.
        const size = 20, quiet = 4, count = qr.getModuleCount();
        canvas.width = canvas.height = (count + quiet * 2) * size;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#000';
        for (let r = 0; r < count; r++) {
            for (let c = 0; c < count; c++) {
                if (qr.isDark(r, c)) ctx.fillRect((c + quiet) * size, (r + quiet) * size, size, size);
            }
        }
    };

    input.addEventListener('input', draw);
    buttons[0].addEventListener('click', () => {
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = 'menu-qr.png';
        a.click();
    });
    buttons[1].addEventListener('click', () => window.print());
    draw();
})();
