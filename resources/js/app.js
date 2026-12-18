import '@fontsource/manrope/400.css';
import '@fontsource/manrope/500.css';
import '@fontsource/manrope/600.css';
import '@fontsource/manrope/700.css';
import '@fontsource/manrope/800.css';
import '../css/app.css';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import './charts';
import './map';

Alpine.plugin(focus);
window.Alpine = Alpine;
Alpine.start();

const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
document.documentElement.classList.add('js');

// Hitung naik pada angka statistik (format id-ID) hanya saat diinginkan
const counters = () => {
    const fmt = new Intl.NumberFormat('id-ID');
    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = parseInt(el.dataset.count, 10) || 0;
        if (reduce || target === 0) { el.textContent = fmt.format(target); return; }
        const start = performance.now(), dur = 700;
        const tick = (t) => {
            const p = Math.min((t - start) / dur, 1);
            el.textContent = fmt.format(Math.round(target * (1 - Math.pow(1 - p, 3))));
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
};

const revealOnScroll = () => {
    if (reduce || !('IntersectionObserver' in window)) return;

    const elements = document.querySelectorAll('[data-reveal], .card-hover');
    if (!elements.length) return;

    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.remove('is-pending');
            currentObserver.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });

    elements.forEach((element) => {
        if (element.getBoundingClientRect().top < window.innerHeight * 0.92) return;
        element.classList.add('is-pending');
        observer.observe(element);
    });
};

document.addEventListener('DOMContentLoaded', () => {
    counters();
    revealOnScroll();
});

// Pintasan Ctrl/Cmd + K untuk pencarian global
document.addEventListener('keydown', (e) => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        const input = document.querySelector('[data-global-search]');
        if (input) { e.preventDefault(); input.focus(); }
    }
});

// Kolom nomor telepon / WhatsApp: hanya angka 0-9 dan maksimal 13 digit
document.addEventListener('beforeinput', (e) => {
    const el = e.target;
    if (!(el instanceof HTMLInputElement) || !el.hasAttribute('data-phone-numeric')) return;
    if (e.data && /\D/.test(e.data)) e.preventDefault();
});

document.addEventListener('paste', (e) => {
    const el = e.target;
    if (!(el instanceof HTMLInputElement) || !el.hasAttribute('data-phone-numeric')) return;
    const text = e.clipboardData?.getData('text') ?? '';
    if (/\D/.test(text) || text.length > 13) {
        e.preventDefault();
        const digits = text.replace(/\D+/g, '');
        const start = el.selectionStart ?? el.value.length;
        const end = el.selectionEnd ?? el.value.length;
        el.value = (el.value.slice(0, start) + digits + el.value.slice(end)).replace(/\D+/g, '').slice(0, 13);
    }
});

document.addEventListener('input', (e) => {
    const el = e.target;
    if (!(el instanceof HTMLInputElement) || !el.hasAttribute('data-phone-numeric')) return;
    const clean = el.value.replace(/\D+/g, '').slice(0, 13);
    if (el.value !== clean) el.value = clean;
});
