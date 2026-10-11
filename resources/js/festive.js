// Festival greeting with confetti (or petals, or colour powder) and fireworks on a single canvas. No libraries.

const SHOW_FOR = 10000; // the greeting closes by itself after this
const SPAWN_FOR = 7500; // new confetti and fireworks taper off and stop after this
const FADE_FROM = 9500; // anything still on screen fades out from here
const FADE_OVER = 1200;

const rand = (min, max) => min + Math.random() * (max - min);
const pick = (list) => list[Math.floor(Math.random() * list.length)];

function sessionStore() {
    try {
        return window.sessionStorage;
    } catch {
        return null;
    }
}

export default function festive(root) {
    const key = root.dataset.festive;
    const isPreview = root.hasAttribute('data-festive-preview');
    const storage = sessionStore();

    if (!isPreview && storage?.getItem(key)) {
        root.remove();

        return;
    }

    const colors = (root.dataset.festiveColors || '#ffd166').split(',');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const stage = root.querySelector('.festive-stage');
    const hint = root.querySelector('[data-festive-close]');
    const focusable = [...root.querySelectorAll('a[href], button')];
    let previousFocus = null;
    let autoClose = 0;
    let closed = false;

    const onKey = (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'Tab' && focusable.length > 0) {
            // Keep keyboard focus on the greeting while it is open.
            const index = focusable.indexOf(document.activeElement);
            const next = event.shiftKey ? index - 1 : index + 1;

            event.preventDefault();
            focusable[(next + focusable.length) % focusable.length].focus();
        }
    };

    function close() {
        if (closed) {
            return;
        }

        closed = true;
        clearTimeout(autoClose);
        document.removeEventListener('keydown', onKey, true);
        root.classList.add('is-closing');
        root.classList.remove('is-open');
        setTimeout(() => (root.hidden = true), 600);

        if (previousFocus instanceof HTMLElement && previousFocus !== document.body && document.contains(previousFocus)) {
            previousFocus.focus({ preventScroll: true });
        }
    }

    function open() {
        // Never cover a form dialog that opened on load (e.g. one showing errors).
        if (document.querySelector('dialog[open]')) {
            return;
        }

        if (!isPreview) {
            storage?.setItem(key, '1');
        }

        previousFocus = document.activeElement;
        root.hidden = false;
        // Two frames so the browser paints the hidden state before the fade-in starts.
        requestAnimationFrame(() => requestAnimationFrame(() => root.classList.add('is-open')));
        hint?.focus({ preventScroll: true });
        document.addEventListener('keydown', onKey, true);
        autoClose = setTimeout(close, SHOW_FOR);

        if (!reduceMotion) {
            startEffects(root, colors, root.dataset.festiveParticles || 'confetti');
        }
    }

    stage.addEventListener('click', (event) => {
        // The text link navigates as normal; any other click or tap closes the greeting.
        if (!event.target.closest('[data-festive-link]')) {
            close();
        }
    });

    // The card title uses a display font that is only downloaded for the greeting; wait for it
    // briefly so the title does not open in a fallback font.
    const title = root.querySelector('.festive-title');
    const titleFont = () => {
        if (!title || !document.fonts) {
            return Promise.resolve();
        }

        const loading = document.fonts.load(`1em ${getComputedStyle(title).fontFamily}`, title.textContent.trim()).catch(() => {});

        return Promise.race([loading, new Promise((resolve) => setTimeout(resolve, 1500))]);
    };

    // Wait for the page to finish loading (and to be on screen) so the greeting never slows it down.
    const start = () => {
        if (document.hidden) {
            document.addEventListener('visibilitychange', start, { once: true });
        } else {
            Promise.all([titleFont(), new Promise((resolve) => setTimeout(resolve, 450))]).then(open);
        }
    };

    if (document.readyState === 'complete') {
        start();
    } else {
        window.addEventListener('load', start, { once: true });
    }
}

function startEffects(root, colors, particles) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        return;
    }

    canvas.className = 'festive-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    root.after(canvas);

    let width = 0;
    let height = 0;
    let dpr = 1;

    const resize = () => {
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = document.documentElement.clientWidth;
        height = window.innerHeight;
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
    };

    resize();
    window.addEventListener('resize', resize);

    const small = width < 640;
    const confettiPerSecond = small ? 26 : 50;
    const maxConfetti = small ? 220 : 420;
    const sparksPerBurst = small ? 42 : 70;
    const confetti = [];
    const sparks = [];
    const flashes = [];

    // Petals are bigger and drift down slowly; colour powder is fine, soft and slower still.
    const addConfetti = (y) => {
        const size = particles === 'petals' ? rand(9, 15) : particles === 'powder' ? rand(3, 9) : rand(6, 11);
        const shape = particles === 'confetti' ? (Math.random() < 0.18 ? 'round' : 'rect') : particles === 'petals' ? 'petal' : 'powder';

        confetti.push({
            x: rand(0, width),
            y,
            w: size,
            h: size * rand(0.4, 0.7),
            shape,
            vy: particles === 'confetti' ? rand(110, 210) : rand(60, 130),
            vx: rand(-25, 25),
            sway: rand(12, 40),
            swaySpeed: rand(1, 3),
            phase: rand(0, Math.PI * 2),
            rotation: rand(0, Math.PI * 2),
            spin: rand(-6, 6),
            flip: rand(0, Math.PI * 2),
            flipSpeed: rand(4, 10),
            color: pick(colors),
        });
    };

    const burst = () => {
        const x = rand(0.12, 0.88) * width;
        const y = rand(0.1, 0.45) * height;
        const main = pick(colors);
        const second = pick(colors);
        const speed = (small ? 0.75 : 1) * rand(0.85, 1.2);

        flashes.push({ x, y, age: 0, radius: (small ? 70 : 120) * speed, color: main });

        for (let i = 0; i < sparksPerBurst; i++) {
            const angle = (i / sparksPerBurst) * Math.PI * 2 + rand(-0.1, 0.1);
            const velocity = rand(170, 340) * speed;

            sparks.push({
                x,
                y,
                vx: Math.cos(angle) * velocity,
                vy: Math.sin(angle) * velocity,
                age: 0,
                life: rand(1.2, 1.9),
                size: rand(2, 3.2),
                color: Math.random() < 0.3 ? second : main,
            });
        }
    };

    // An opening shower, already partly on screen, so the effect starts straight away.
    for (let i = 0; i < maxConfetti * 0.5; i++) {
        addConfetti(rand(-height * 0.6, height * 0.15));
    }

    let elapsed = 0;
    let last = performance.now();
    let spawnDebt = 0;
    let nextBurst = 250;

    const frame = (now) => {
        const dt = Math.min((now - last) / 1000, 0.05);

        last = now;
        elapsed += dt * 1000;

        const taper = Math.max(0, 1 - elapsed / SPAWN_FOR);

        spawnDebt += confettiPerSecond * taper * dt;

        while (spawnDebt >= 1 && confetti.length < maxConfetti) {
            addConfetti(rand(-40, -10));
            spawnDebt -= 1;
        }

        if (elapsed >= nextBurst && elapsed < SPAWN_FOR) {
            burst();
            nextBurst = elapsed + rand(450, 1000) / Math.max(taper, 0.35);
        }

        const fade = elapsed > FADE_FROM ? Math.max(0, 1 - (elapsed - FADE_FROM) / FADE_OVER) : 1;

        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Confetti: drifting, spinning and flipping as it falls.
        ctx.globalCompositeOperation = 'source-over';

        for (let i = confetti.length - 1; i >= 0; i--) {
            const piece = confetti[i];

            piece.y += piece.vy * dt;
            piece.x += piece.vx * dt + Math.cos(elapsed / 1000 * piece.swaySpeed + piece.phase) * piece.sway * dt;
            piece.rotation += piece.spin * dt;
            piece.flip += piece.flipSpeed * dt;

            if (piece.y > height + 20) {
                confetti.splice(i, 1);
                continue;
            }

            const cos = Math.cos(piece.rotation);
            const sin = Math.sin(piece.rotation);
            const flip = Math.cos(piece.flip);

            ctx.globalAlpha = fade * (0.7 + 0.3 * Math.abs(flip));
            ctx.fillStyle = piece.color;
            ctx.setTransform(cos * dpr, sin * dpr, -sin * flip * dpr, cos * flip * dpr, piece.x * dpr, piece.y * dpr);

            if (piece.shape === 'round' || piece.shape === 'powder') {
                if (piece.shape === 'powder') {
                    ctx.globalAlpha *= 0.75;
                }

                ctx.beginPath();
                ctx.arc(0, 0, piece.w / 2, 0, Math.PI * 2);
                ctx.fill();
            } else if (piece.shape === 'petal') {
                const length = piece.w;
                const half = piece.h / 2;

                ctx.beginPath();
                ctx.moveTo(0, -length / 2);
                ctx.bezierCurveTo(half * 1.6, -length / 4, half, length / 2, 0, length / 2);
                ctx.bezierCurveTo(-half, length / 2, -half * 1.6, -length / 4, 0, -length / 2);
                ctx.fill();
            } else {
                ctx.fillRect(-piece.w / 2, -piece.h / 2, piece.w, piece.h);
            }
        }

        // Fireworks: sparks slow down, fall and fade, drawn as short glowing streaks.
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.globalCompositeOperation = 'lighter';
        ctx.lineCap = 'round';

        for (let i = flashes.length - 1; i >= 0; i--) {
            const flash = flashes[i];

            flash.age += dt;

            const alpha = 1 - flash.age / 0.45;

            if (alpha <= 0) {
                flashes.splice(i, 1);
                continue;
            }

            const glow = ctx.createRadialGradient(flash.x, flash.y, 0, flash.x, flash.y, flash.radius);

            glow.addColorStop(0, flash.color);
            glow.addColorStop(1, 'transparent');
            ctx.globalAlpha = alpha * 0.35 * fade;
            ctx.fillStyle = glow;
            ctx.beginPath();
            ctx.arc(flash.x, flash.y, flash.radius, 0, Math.PI * 2);
            ctx.fill();
        }

        for (let i = sparks.length - 1; i >= 0; i--) {
            const spark = sparks[i];
            const drag = 1 - 1.7 * dt;

            spark.age += dt;
            spark.vx *= drag;
            spark.vy = spark.vy * drag + 150 * dt;
            spark.x += spark.vx * dt;
            spark.y += spark.vy * dt;

            const alpha = 1 - spark.age / spark.life;

            if (alpha <= 0) {
                sparks.splice(i, 1);
                continue;
            }

            ctx.globalAlpha = alpha * fade;
            ctx.strokeStyle = spark.color;
            ctx.lineWidth = spark.size;
            ctx.beginPath();
            ctx.moveTo(spark.x - spark.vx * 0.06, spark.y - spark.vy * 0.06);
            ctx.lineTo(spark.x, spark.y);
            ctx.stroke();
        }

        const finished = fade === 0 || (elapsed > SPAWN_FOR && confetti.length === 0 && sparks.length === 0 && flashes.length === 0);

        if (finished) {
            window.removeEventListener('resize', resize);
            canvas.remove();
        } else {
            requestAnimationFrame(frame);
        }
    };

    requestAnimationFrame(frame);
}
