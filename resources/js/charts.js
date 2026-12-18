import Alpine from 'alpinejs';

const STROKE = { forest: '#14573F', accent: '#F58A2E' };
const DOT_BG = { forest: 'bg-forest-700', accent: 'bg-accent-500' };

const niceMax = (max) => {
    if (max <= 4) return 4;
    const pow = Math.pow(10, Math.floor(Math.log10(max)));
    const n = max / pow;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 4 ? 4 : n <= 5 ? 5 : n <= 8 ? 8 : 10) * pow;
};

const formatAxis = (v) => {
    if (v >= 1000) return `${(v / 1000).toFixed(v % 1000 === 0 ? 0 : 1).replace('.', ',')}K`;
    return v.toLocaleString('id-ID');
};

const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/** Bangun path cubic Bezier mulus dari array titik [x, y]. */
const smoothPath = (pts) => {
    if (pts.length === 0) return '';
    if (pts.length === 1) return `M${pts[0][0].toFixed(1)},${pts[0][1].toFixed(1)}`;
    let d = `M${pts[0][0].toFixed(1)},${pts[0][1].toFixed(1)}`;
    for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[i === 0 ? i : i - 1];
        const p1 = pts[i];
        const p2 = pts[i + 1];
        const p3 = pts[i + 2 < pts.length ? i + 2 : i + 1];
        const cp1x = p1[0] + (p2[0] - p0[0]) / 6;
        const cp1y = p1[1] + (p2[1] - p0[1]) / 6;
        const cp2x = p2[0] - (p3[0] - p1[0]) / 6;
        const cp2y = p2[1] - (p3[1] - p1[1]) / 6;
        d += ` C${cp1x.toFixed(1)},${cp1y.toFixed(1)} ${cp2x.toFixed(1)},${cp2y.toFixed(1)} ${p2[0].toFixed(1)},${p2[1].toFixed(1)}`;
    }
    return d;
};

/** Grafik garis SVG mulus dengan 3 tab dataset & tooltip interaktif. */
Alpine.data('trendChart', (labels, sets, initial) => ({
    labels, sets, tab: initial, hoverIdx: null,
    W: 720, H: 256, L: 46, R: 18, T: 14, B: 42,
    get series() {
        const raw = this.sets[this.tab] ?? [];
        const max = niceMax(Math.max(1, ...raw.flatMap((s) => s.data)));
        const iw = this.W - this.L - this.R;
        const ih = this.H - this.T - this.B;
        const step = this.labels.length > 1 ? iw / (this.labels.length - 1) : 0;
        const base = this.T + ih;

        return raw.map((s, idx) => {
            const pts = s.data.map((v, i) => [this.L + i * step, this.T + ih - (v / max) * ih, v]);
            const line = smoothPath(pts);
            const area = pts.length
                ? `${line} L${pts.at(-1)[0].toFixed(1)},${base} L${pts[0][0].toFixed(1)},${base} Z`
                : '';
            return {
                id: `${this.tab}-${idx}`,
                name: s.name,
                color: s.color,
                hex: STROKE[s.color] ?? '#14573F',
                dot: DOT_BG[s.color] ?? 'bg-forest-700',
                pts,
                line,
                area,
            };
        });
    },
    get svgHtml() {
        const raw = this.sets[this.tab] ?? [];
        const max = niceMax(Math.max(1, ...raw.flatMap((s) => s.data)));
        const iw = this.W - this.L - this.R;
        const ih = this.H - this.T - this.B;
        const step = this.labels.length > 1 ? iw / (this.labels.length - 1) : 0;
        const ser = this.series;

        const defs = ser.map((s) => (
            `<linearGradient id="tg-${s.id}" x1="0" y1="0" x2="0" y2="1">` +
            `<stop offset="0%" stop-color="${s.hex}" stop-opacity="0.18"/>` +
            `<stop offset="100%" stop-color="${s.hex}" stop-opacity="0.01"/>` +
            `</linearGradient>`
        )).join('');

        const grid = [0, 1, 2, 3, 4].map((i) => {
            const y = (this.T + ih - (i / 4) * ih).toFixed(1);
            const val = formatAxis(Math.round((max / 4) * i));
            return `<line x1="${this.L}" x2="${this.W - this.R}" y1="${y}" y2="${y}" stroke="#E6E9E0" stroke-dasharray="3 3"/>` +
                   `<text x="${this.L - 10}" y="${Number(y) + 4}" text-anchor="end" fill="#51665C" font-size="11" font-weight="500">${esc(val)}</text>`;
        }).join('');

        const hoverLine = this.hoverIdx !== null && this.labels[this.hoverIdx] !== undefined
            ? `<line x1="${(this.L + this.hoverIdx * step).toFixed(1)}" x2="${(this.L + this.hoverIdx * step).toFixed(1)}" y1="${this.T}" y2="${this.T + ih}" stroke="#14573F" stroke-opacity="0.2" stroke-dasharray="3 3"/>`
            : '';

        const paths = ser.map((s) => {
            const dots = s.pts.map((p, i) => {
                const r = this.hoverIdx === i ? 5.2 : 3.6;
                return `<circle cx="${p[0].toFixed(1)}" cy="${p[1].toFixed(1)}" r="${r}" fill="${s.hex}" stroke="#FFFFFF" stroke-width="2"/>`;
            }).join('');
            return `<path d="${s.area}" fill="url(#tg-${s.id})"/>` +
                   `<path d="${s.line}" fill="none" stroke="${s.hex}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>` +
                   dots;
        }).join('');

        const every = Math.max(1, Math.ceil(this.labels.length / 7));
        const xAxis = this.labels.map((t, i) => {
            if (i % every !== 0 && i !== this.labels.length - 1) return '';
            const parts = String(t).split('|');
            const x = (this.L + i * step).toFixed(1);
            return `<text x="${x}" y="${this.H - 20}" text-anchor="middle" fill="#51665C" font-size="11" font-weight="600">${esc(parts[0] ?? t)}</text>` +
                   `<text x="${x}" y="${this.H - 6}" text-anchor="middle" fill="#8A9A91" font-size="10">${esc(parts[1] ?? '')}</text>`;
        }).join('');

        const hitW = Math.max(18, step || iw);
        const hits = this.labels.map((_, i) => {
            const x = (this.L + i * step - hitW / 2).toFixed(1);
            return `<rect x="${x}" y="${this.T}" width="${hitW.toFixed(1)}" height="${ih}" fill="transparent" data-idx="${i}" style="cursor:pointer"/>`;
        }).join('');

        return `<defs>${defs}</defs>${grid}${hoverLine}${paths}${xAxis}${hits}`;
    },
}));
