import Chart from 'chart.js/auto';
import { initNetworkBadge, initOffline } from './offline';

window.Chart = Chart;

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

/* ---------- tema: terang / gelap / sistem ---------- */
const mq = matchMedia('(prefers-color-scheme: dark)');
const mode = () => localStorage.getItem('bk_theme') || 'system';
const isDark = () => mode() === 'dark' || (mode() === 'system' && mq.matches);

function applyTheme(notify = false) {
    const d = isDark();
    document.documentElement.classList.toggle('dark', d);
    const meta = $('meta[name=theme-color]');
    if (meta) meta.content = d ? '#0b1424' : '#112c59';
    $$('[data-theme]').forEach((b) => {
        const on = b.dataset.theme === mode();
        b.classList.toggle('seg-on', on);
        b.setAttribute('aria-pressed', on);
    });
    if (notify) window.dispatchEvent(new Event('themechange'));
}

window.setTheme = (m) => {
    localStorage.setItem('bk_theme', m);
    const h = document.documentElement;
    h.classList.add('tt');
    applyTheme(true);
    setTimeout(() => h.classList.remove('tt'), 450);
};
mq.addEventListener('change', () => mode() === 'system' && applyTheme(true));

/* ---------- modal & toast ---------- */
window.openM = (s) => $(s)?.classList.add('on');
window.closeM = (s) => $(s)?.classList.remove('on');
addEventListener('keydown', (e) => e.key === 'Escape' && $$('.m.on').forEach((m) => m.classList.remove('on')));

window.toast = (msg, warn = false) => {
    const box = $('#tc2');
    if (!box) return;
    const e = document.createElement('div');
    e.className = 'ti pointer-events-auto flex items-center gap-2 px-4 py-3 rounded-2xl text-white text-sm font-medium shadow-xl backdrop-blur-xl ring-1 ring-white/20 '
        + (warn ? 'bg-amber-600/90' : 'bg-emerald-600/90');
    e.innerHTML = '<i class="bi bi-' + (warn ? 'exclamation-circle' : 'check-circle-fill') + '"></i><span></span>';
    e.lastChild.textContent = msg;
    box.appendChild(e);
    setTimeout(() => {
        e.style.transition = 'all .3s';
        e.style.opacity = 0;
        e.style.transform = 'translateY(-12px)';
        setTimeout(() => e.remove(), 300);
    }, 2600);
};

/* ---------- animasi: stagger, count-up, progress bar ---------- */
function countTo(el, to, fmt = rp) {
    const from = el._v || 0;
    el._v = to;
    const t0 = performance.now();
    (function step(t) {
        const k = Math.min(1, (t - t0) / 650);
        el.textContent = fmt(from + (to - from) * (1 - Math.pow(1 - k, 3)));
        if (k < 1) requestAnimationFrame(step);
    })(t0);
}
window.rp = rp;
window.countTo = countTo;

function anim() {
    $$('.au').forEach((e, i) => (e.style.animationDelay = Math.min(i, 12) * 50 + 'ms'));
    $$('[data-n]').forEach((e) => countTo(e, +e.dataset.n, e.dataset.f === 'i' ? (x) => Math.round(x) : rp));
    requestAnimationFrame(() => requestAnimationFrame(() => $$('[data-w]').forEach((e) => (e.style.width = e.dataset.w + '%'))));
}

document.addEventListener('DOMContentLoaded', () => {
    applyTheme();
    anim();
    initNetworkBadge();
    initOffline();
});

/* ---------- PWA ---------- */
if ('serviceWorker' in navigator && /^https?:$/.test(location.protocol)) {
    addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
