/**
 * NoticeNest - Interactive Notes, Pages, Ink & Stationery Effects
 * Pure vanilla JS (no extra dependencies).
 */
(function () {
    'use strict';

    const RIPPLE_COLORS = ['#4f46e5', '#7c3aed', '#0d9488', '#f59e0b', '#ec4899', '#0284c7'];
    const PARTICLE_GLYPHS = ['✦', '•', '✧', '✎', '★', '◆'];
    const PARTICLE_COLORS = ['#4f46e5', '#7c3aed', '#0d9488', '#f59e0b', '#f43f5e', '#06b6d4'];

    function initReadingProgressBar() {
        if (document.getElementById('nnReadingProgress')) return;
        const bar = document.createElement('div');
        bar.id = 'nnReadingProgress';
        document.body.appendChild(bar);

        const updateBar = () => {
            const scrollTop = window.scrollY || document.documentElement.scrollTop;
            const docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const pct = docHeight > 0 ? Math.min(100, (scrollTop / docHeight) * 100) : 0;
            bar.style.width = pct + '%';
        };
        window.addEventListener('scroll', updateBar, { passive: true });
        updateBar();
    }

    function initFloatingStationery() {
        if (document.querySelector('.nn-floating-notes')) return;
        const layer = document.createElement('div');
        layer.className = 'nn-floating-notes';
        layer.setAttribute('aria-hidden', 'true');

        const items = [
            { cls: 'bi-journal-text',    top: '12%', left: '4%',   rot: '-14deg', dur: '8s',  delay: '0s' },
            { cls: 'bi-pen',             top: '28%', left: '92%',  rot: '18deg',  dur: '7s',  delay: '1s' },
            { cls: 'bi-paperclip',       top: '68%', left: '6%',   rot: '-24deg', dur: '9s',  delay: '0.5s' },
            { cls: 'bi-bookmark-star',   top: '76%', left: '90%',  rot: '12deg',  dur: '8.5s',delay: '1.8s' },
            { cls: 'bi-file-earmark-text',top: '48%', left: '95%', rot: '-10deg', dur: '10s', delay: '2.2s' },
            { cls: 'bi-pencil-square',   top: '88%', left: '46%',  rot: '8deg',   dur: '7.5s',delay: '0.8s' }
        ];

        items.forEach(item => {
            const i = document.createElement('i');
            i.className = `bi ${item.cls} nn-floating-note`;
            i.style.top = item.top;
            i.style.left = item.left;
            i.style.setProperty('--rot', item.rot);
            i.style.setProperty('--dur', item.dur);
            i.style.setProperty('--delay', item.delay);
            layer.appendChild(i);
        });

        document.body.prepend(layer);
    }

    function spawnInkRipple(x, y, isInteractive) {
        const ripple = document.createElement('span');
        ripple.className = 'nn-ink-ripple';
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';
        const color = RIPPLE_COLORS[Math.floor(Math.random() * RIPPLE_COLORS.length)];
        ripple.style.setProperty('--ripple-color', color);
        document.body.appendChild(ripple);
        setTimeout(() => ripple.remove(), 700);

        if (!isInteractive) return;

        // Delicate burst of floating ink/note sparkles around interactive clicks
        const count = 6;
        for (let i = 0; i < count; i++) {
            const p = document.createElement('span');
            p.className = 'nn-click-particle';
            p.textContent = PARTICLE_GLYPHS[Math.floor(Math.random() * PARTICLE_GLYPHS.length)];
            p.style.left = x + 'px';
            p.style.top = y + 'px';
            p.style.color = PARTICLE_COLORS[Math.floor(Math.random() * PARTICLE_COLORS.length)];

            const angle = (Math.PI * 2 * i) / count + (Math.random() * 0.45 - 0.22);
            const dist = 26 + Math.random() * 34;
            const tx = Math.cos(angle) * dist;
            const ty = Math.sin(angle) * dist - 10;
            const rot = (Math.random() * 90 - 45).toFixed(0) + 'deg';

            p.style.setProperty('--tx', tx.toFixed(1) + 'px');
            p.style.setProperty('--ty', ty.toFixed(1) + 'px');
            p.style.setProperty('--tr', rot);
            document.body.appendChild(p);
            setTimeout(() => p.remove(), 760);
        }
    }

    function initClickEffects() {
        document.addEventListener('pointerdown', (e) => {
            if (e.button !== 0) return;
            const target = e.target.closest('button, a, .card, .stat-filter-card, .badge, .nav-link');
            spawnInkRipple(e.clientX, e.clientY, Boolean(target));
        }, { passive: true });
    }

    function initCardTilt() {
        document.addEventListener('mousemove', (e) => {
            const card = e.target.closest('.nn-note-card');
            if (!card) return;
            const rect = card.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;
            const rotateY = (px - 0.5) * 7;
            const rotateX = (0.5 - py) * 7;
            card.style.transform = `perspective(700px) translateY(-5px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg)`;
        });

        document.addEventListener('mouseout', (e) => {
            const card = e.target.closest('.nn-note-card');
            if (card && !card.contains(e.relatedTarget)) {
                card.style.transform = '';
            }
        });
    }

    function initStaggerCards() {
        const cards = document.querySelectorAll('.card');
        cards.forEach((card, idx) => {
            if (idx < 10) {
                card.style.animationDelay = (idx * 0.05).toFixed(2) + 's';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initReadingProgressBar();
            initFloatingStationery();
            initClickEffects();
            initCardTilt();
            initStaggerCards();
        });
    } else {
        initReadingProgressBar();
        initFloatingStationery();
        initClickEffects();
        initCardTilt();
        initStaggerCards();
    }
})();
