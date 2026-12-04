(() => {
    const canvas = document.getElementById('casino-wheel');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const spinBtn = document.getElementById('casino-spin');
    const balanceEl = document.getElementById('casino-balance');
    const resultEl = document.getElementById('casino-result');
    const historyEl = document.getElementById('casino-history');

    const segments = [
        { label: '0',  value: 0,  bg: '#1a2e3a', fg: '#5a7a8a' },
        { label: '2',  value: 2,  bg: '#1f3545', fg: '#eab12f' },
        { label: '5',  value: 5,  bg: '#1a2e3a', fg: '#7ac4a0' },
        { label: '0',  value: 0,  bg: '#1f3545', fg: '#5a7a8a' },
        { label: '10', value: 10, bg: '#1a2e3a', fg: '#eab12f' },
        { label: '2',  value: 2,  bg: '#1f3545', fg: '#7ac4a0' },
        { label: '25', value: 25, bg: '#1a2e3a', fg: '#eab12f' },
        { label: '5',  value: 5,  bg: '#1f3545', fg: '#7ac4a0' },
        { label: '50', value: 50, bg: '#eab12f', fg: '#0d1f2b' },
        { label: '0',  value: 0,  bg: '#1a2e3a', fg: '#5a7a8a' },
        { label: '15', value: 15, bg: '#1f3545', fg: '#eab12f' },
        { label: '2',  value: 2,  bg: '#1a2e3a', fg: '#7ac4a0' },
    ];

    const N = segments.length;
    const ARC = (2 * Math.PI) / N;
    let currentAngle = 0;
    let spinning = false;

    function drawWheel(angle) {
        const W = canvas.width;
        const cx = W / 2;
        const cy = W / 2;
        const r = W / 2 - 4;

        ctx.clearRect(0, 0, W, W);

        // Outer ring
        ctx.beginPath();
        ctx.arc(cx, cy, r + 2, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(234, 177, 47, .3)';
        ctx.lineWidth = 3;
        ctx.stroke();

        for (let i = 0; i < N; i++) {
            const start = angle + i * ARC;
            const end = start + ARC;
            const seg = segments[i];

            // Segment
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, r, start, end);
            ctx.closePath();
            ctx.fillStyle = seg.bg;
            ctx.fill();

            // Border
            ctx.strokeStyle = 'rgba(255,255,255,.08)';
            ctx.lineWidth = 1;
            ctx.stroke();

            // Label
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(start + ARC / 2);
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = seg.value >= 25 ? 'bold 22px Gabarito, sans-serif' : '18px Gabarito, sans-serif';
            ctx.fillStyle = seg.fg;
            ctx.fillText(seg.label, r * 0.65, 0);
            ctx.restore();
        }

        // Center circle
        ctx.beginPath();
        ctx.arc(cx, cy, 28, 0, Math.PI * 2);
        ctx.fillStyle = '#0d1f2b';
        ctx.fill();
        ctx.strokeStyle = 'rgba(234, 177, 47, .5)';
        ctx.lineWidth = 2;
        ctx.stroke();

        // Center dot
        ctx.beginPath();
        ctx.arc(cx, cy, 6, 0, Math.PI * 2);
        ctx.fillStyle = '#eab12f';
        ctx.fill();
    }

    function animateSpin(winIndex) {
        return new Promise(resolve => {
            spinning = true;
            canvas.classList.add('spinning');

            // Target: pointer at top (3π/2) should land in middle of winning segment
            const targetSegCenter = winIndex * ARC + ARC / 2;
            // Pointer is at top = -π/2 = 3π/2. We want the winning segment under the pointer.
            // The wheel rotates CW, so we need: finalAngle + targetSegCenter = -π/2 (mod 2π)
            // finalAngle = -π/2 - targetSegCenter
            const targetAngle = -(Math.PI / 2) - targetSegCenter;
            const fullSpins = 5 + Math.random() * 3;
            const totalRotation = fullSpins * Math.PI * 2 + (targetAngle - currentAngle % (Math.PI * 2));

            const startAngle = currentAngle;
            const endAngle = startAngle + totalRotation;
            const duration = 4000 + Math.random() * 1000;
            const startTime = performance.now();

            function easeOut(t) {
                return 1 - Math.pow(1 - t, 3);
            }

            function step(now) {
                const elapsed = now - startTime;
                const t = Math.min(elapsed / duration, 1);
                currentAngle = startAngle + (endAngle - startAngle) * easeOut(t);
                drawWheel(currentAngle);

                if (t < 1) {
                    requestAnimationFrame(step);
                } else {
                    spinning = false;
                    canvas.classList.remove('spinning');
                    resolve();
                }
            }

            requestAnimationFrame(step);
        });
    }

    async function spin() {
        if (spinning) return;
        spinBtn.disabled = true;
        resultEl.textContent = '';
        resultEl.className = 'casino-result';

        try {
            const res = await fetch('/casino/spin', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '_token=' + encodeURIComponent(spinBtn.dataset.csrf),
            });
            const data = await res.json();

            if (data.error) {
                resultEl.textContent = data.error;
                resultEl.classList.add('casino-result--error');
                spinBtn.disabled = false;
                return;
            }

            await animateSpin(data.winIndex);

            balanceEl.textContent = data.balance;
            // Update nav token count
            const navTokens = document.getElementById('jetons');
            if (navTokens) navTokens.textContent = data.balance;

            if (data.gain > 0) {
                resultEl.innerHTML = `Vous gagnez <strong>${data.gain} jetons</strong> ! Net : +${data.gain - 5}`;
                resultEl.classList.add('casino-result--win');
            } else {
                resultEl.textContent = 'Pas de chance ! -5 jetons.';
                resultEl.classList.add('casino-result--lose');
            }

            addHistory(data.gain);
        } catch (e) {
            resultEl.textContent = 'Erreur réseau : ' + e.message;
            resultEl.classList.add('casino-result--error');
        }

        spinBtn.disabled = false;
    }

    function addHistory(gain) {
        const el = document.createElement('div');
        el.className = 'casino-history__item' + (gain > 0 ? ' casino-history__item--win' : '');
        const time = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
        el.innerHTML = `<span>${time}</span><span>${gain > 0 ? '+' + gain : '0'} jetons</span>`;
        const title = historyEl.querySelector('.casino-history__title');
        if (title && title.nextSibling) {
            historyEl.insertBefore(el, title.nextSibling);
        } else {
            historyEl.appendChild(el);
        }
    }

    spinBtn.addEventListener('click', spin);
    drawWheel(currentAngle);
})();
