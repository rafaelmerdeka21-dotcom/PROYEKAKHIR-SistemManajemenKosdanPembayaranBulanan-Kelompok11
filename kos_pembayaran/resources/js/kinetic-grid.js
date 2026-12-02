const CELL_SIZE = 55;
const INFLUENCE_RADIUS = 260;
const MAX_WARP = 24;
const DOT_SPACING = 28;
const LERP_SPEED = 0.08;
const NODE_BASE_RADIUS = 1.8;
const NODE_ACTIVE_RADIUS = 3.2;

function lerpN(a, b, t) {
    return a + (b - a) * t;
}

function lerpColor(base, active, t) {
    const r = Math.round(lerpN(base.r, active.r, t));
    const g = Math.round(lerpN(base.g, active.g, t));
    const b = Math.round(lerpN(base.b, active.b, t));
    const a = lerpN(base.a, active.a, t);
    return `rgba(${r},${g},${b},${a.toFixed(3)})`;
}

function getThemePalette() {
    const isDark = document.documentElement.dataset.theme === 'dark';

    if (isDark) {
        return {
            bg: '#161618',
            dot: 'rgba(255,255,255,0.05)',
            lineBase: { r: 255, g: 255, b: 255, a: 0.13 },
            lineActive: { r: 74, g: 158, b: 255, a: 0.9 },
            nodeBase: { r: 255, g: 255, b: 255, a: 0.2 },
            nodeActive: { r: 74, g: 158, b: 255, a: 1.0 },
            glow: '74,158,255',
            ripple: '100,180,255',
        };
    }

    return {
        bg: '#f8fafc',
        dot: 'rgba(15,23,42,0.045)',
        lineBase: { r: 15, g: 23, b: 42, a: 0.075 },
        lineActive: { r: 0, g: 91, b: 247, a: 0.58 },
        nodeBase: { r: 15, g: 23, b: 42, a: 0.14 },
        nodeActive: { r: 0, g: 91, b: 247, a: 0.88 },
        glow: '0,91,247',
        ripple: '37,99,235',
    };
}

function getWarpedPoint(gx, gy, col, row, mouse, ripples, cols, rows) {
    const edgeMargin = 1.5;
    const colPin = Math.min(col / edgeMargin, (cols - 1 - col) / edgeMargin, 1);
    const rowPin = Math.min(row / edgeMargin, (rows - 1 - row) / edgeMargin, 1);
    const pinFactor = colPin * colPin * rowPin * rowPin;

    const dx = gx - mouse.x;
    const dy = gy - mouse.y;
    const dist = Math.sqrt(dx * dx + dy * dy);
    const proximity = Math.max(0, 1 - dist / INFLUENCE_RADIUS) * pinFactor;

    let rx = 0;
    let ry = 0;

    for (const r of ripples) {
        const rdx = gx - r.x;
        const rdy = gy - r.y;
        const rdist = Math.sqrt(rdx * rdx + rdy * rdy);
        const waveWidth = 55;
        const diff = rdist - r.radius;
        if (Math.abs(diff) < waveWidth) {
            const strength = (1 - Math.abs(diff) / waveWidth) * r.opacity * 18 * pinFactor;
            const angle = Math.atan2(rdy, rdx);
            const sign = diff < 0 ? -1 : 1;
            rx += Math.cos(angle) * strength * sign * -1;
            ry += Math.sin(angle) * strength * sign * -1;
        }
    }

    if (dist < INFLUENCE_RADIUS && dist > 0 && pinFactor > 0) {
        const t = dist / INFLUENCE_RADIUS;
        const eased = t < 0.01 ? 0 : (1 - t) * (1 - t) * Math.min(1, dist / 60);
        const warpAmt = eased * MAX_WARP * pinFactor;
        const angle = Math.atan2(dy, dx);
        return {
            pt: {
                x: gx - Math.cos(angle) * warpAmt + rx,
                y: gy - Math.sin(angle) * warpAmt + ry,
            },
            proximity,
        };
    }

    return { pt: { x: gx + rx, y: gy + ry }, proximity };
}

function initKineticGrid() {
    const canvas = document.querySelector('[data-kinetic-grid]');
    if (!(canvas instanceof HTMLCanvasElement)) {
        return;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    const mouse = { x: -9999, y: -9999 };
    const targetMouse = { x: -9999, y: -9999 };
    const ripples = [];
    const size = { w: 0, h: 0 };
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const setSize = () => {
        const w = window.innerWidth;
        const h = window.innerHeight;
        canvas.width = w;
        canvas.height = h;
        size.w = w;
        size.h = h;
    };

    const draw = (now) => {
        const { w: W, h: H } = size;
        if (!W || !H) {
            return;
        }

        const theme = getThemePalette();

        ctx.clearRect(0, 0, W, H);
        ctx.fillStyle = theme.bg;
        ctx.fillRect(0, 0, W, H);

        // Static background dot texture
        ctx.fillStyle = theme.dot;
        for (let x = DOT_SPACING / 2; x < W; x += DOT_SPACING) {
            for (let y = DOT_SPACING / 2; y < H; y += DOT_SPACING) {
                ctx.beginPath();
                ctx.arc(x, y, 0.7, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        // Update ripples
        for (let i = ripples.length - 1; i >= 0; i--) {
            const r = ripples[i];
            const age = (now - r.born) / 1000;
            r.radius = Math.max(0, age * 400);
            r.opacity = Math.max(0, 1 - age * 1.2);
            if (r.opacity <= 0) {
                ripples.splice(i, 1);
            }
        }

        // Build warped grid
        const cols = Math.max(2, Math.ceil(W / CELL_SIZE)) + 1;
        const rows = Math.max(2, Math.ceil(H / CELL_SIZE)) + 1;
        const cellW = W / (cols - 1);
        const cellH = H / (rows - 1);

        const pts = [];
        const prox = [];

        for (let row = 0; row < rows; row++) {
            pts[row] = [];
            prox[row] = [];
            for (let col = 0; col < cols; col++) {
                const result = getWarpedPoint(
                    col * cellW,
                    row * cellH,
                    col,
                    row,
                    mouse,
                    ripples,
                    cols,
                    rows,
                );
                pts[row][col] = result.pt;
                prox[row][col] = result.proximity;
            }
        }

        const drawSeg = (p1, p2, pr1, pr2) => {
            const avg = (pr1 + pr2) / 2;
            const t = avg * avg * (3 - 2 * avg);
            ctx.beginPath();
            ctx.moveTo(p1.x, p1.y);
            ctx.lineTo(p2.x, p2.y);
            ctx.strokeStyle = lerpColor(theme.lineBase, theme.lineActive, t);
            ctx.lineWidth = lerpN(0.8, 1.5, t);
            ctx.stroke();
        };

        ctx.lineCap = 'butt';

        for (let row = 0; row < rows; row++) {
            for (let col = 0; col < cols - 1; col++) {
                drawSeg(pts[row][col], pts[row][col + 1], prox[row][col], prox[row][col + 1]);
            }
        }

        for (let col = 0; col < cols; col++) {
            for (let row = 0; row < rows - 1; row++) {
                drawSeg(pts[row][col], pts[row + 1][col], prox[row][col], prox[row + 1][col]);
            }
        }

        // Intersection nodes
        for (let row = 0; row < rows; row++) {
            for (let col = 0; col < cols; col++) {
                const p = pts[row][col];
                const pr = prox[row][col];
                const t = pr * pr * (3 - 2 * pr);
                const r = lerpN(NODE_BASE_RADIUS, NODE_ACTIVE_RADIUS, t);

                if (t > 0.3) {
                    const glowR = r + lerpN(0, 6, (t - 0.3) / 0.7);
                    const grd = ctx.createRadialGradient(p.x, p.y, r * 0.5, p.x, p.y, glowR);
                    grd.addColorStop(0, `rgba(${theme.glow},${(t * 0.3).toFixed(3)})`);
                    grd.addColorStop(1, `rgba(${theme.glow},0)`);
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, glowR, 0, Math.PI * 2);
                    ctx.fillStyle = grd;
                    ctx.fill();
                }

                ctx.beginPath();
                ctx.arc(p.x, p.y, r, 0, Math.PI * 2);
                ctx.fillStyle = lerpColor(theme.nodeBase, theme.nodeActive, t);
                ctx.fill();
            }
        }

        // Ripple rings
        for (const r of ripples) {
            const safeRadius = Math.max(0, r.radius);
            ctx.beginPath();
            ctx.arc(r.x, r.y, safeRadius, 0, Math.PI * 2);
            ctx.strokeStyle = `rgba(${theme.ripple},${(r.opacity * 0.28).toFixed(3)})`;
            ctx.lineWidth = 1.5;
            ctx.stroke();
        }
    };

    setSize();
    window.addEventListener('resize', () => {
        setSize();
        if (prefersReducedMotion) {
            draw(performance.now());
        }
    });

    if (prefersReducedMotion) {
        draw(performance.now());
        const observer = new MutationObserver(() => draw(performance.now()));
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        return;
    }

    window.addEventListener('mousemove', (e) => {
        targetMouse.x = e.clientX;
        targetMouse.y = e.clientY;
    });

    window.addEventListener('click', (e) => {
        ripples.push({
            x: e.clientX,
            y: e.clientY,
            radius: 0,
            opacity: 1,
            born: performance.now(),
        });
    });

    const animate = (now) => {
        mouse.x = lerpN(mouse.x, targetMouse.x, LERP_SPEED);
        mouse.y = lerpN(mouse.y, targetMouse.y, LERP_SPEED);
        draw(now);
        requestAnimationFrame(animate);
    };

    requestAnimationFrame(animate);
}

initKineticGrid();
