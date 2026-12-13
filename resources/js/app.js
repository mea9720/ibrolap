import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;
document.documentElement.classList.add('js');

const progressBar = document.getElementById('scroll-progress');
if (progressBar && !CSS.supports('animation-timeline: scroll()')) {
    const updateScrollProgress = () => {
        const scrollableHeight = document.documentElement.scrollHeight - window.innerHeight;
        const progress = scrollableHeight > 0 ? Math.min(window.scrollY / scrollableHeight, 1) : 0;
        progressBar.style.transform = `scaleX(${progress})`;
    };

    window.addEventListener('scroll', updateScrollProgress, { passive: true });
    window.addEventListener('resize', updateScrollProgress, { passive: true });
    updateScrollProgress();
}

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const revealTargets = document.querySelectorAll('[data-reveal], .reveal-on-scroll');
if (!prefersReducedMotion && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.06 });

    revealTargets.forEach((element, index) => {
        element.style.setProperty('--reveal-delay', `${(index % 4) * 55}ms`);
        revealObserver.observe(element);
    });
} else {
    revealTargets.forEach((element) => element.classList.add('is-visible'));
}

// Fallback for <dialog closedby="any"> where not natively supported
if (!('closedBy' in HTMLDialogElement.prototype)) {
    const outside = (e, dialog) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
            pressedOutside = outside(e, dialog);
        });
        dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && outside(e, dialog)) dialog.close();
        });
    });
}

// Accessible native <dialog> confirmation for destructive forms
const confirmDialog = document.getElementById('admin-confirm-dialog');
if (confirmDialog instanceof HTMLDialogElement) {
    const messageEl = confirmDialog.querySelector('[data-confirm-message]');
    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }
        event.preventDefault();
        pendingForm = form;
        if (messageEl) messageEl.textContent = form.dataset.confirm;
        confirmDialog.returnValue = '';
        confirmDialog.showModal();
    });

    confirmDialog.addEventListener('close', () => {
        const confirmed = confirmDialog.returnValue === 'confirm';
        confirmDialog.returnValue = '';
        if (confirmed && pendingForm) {
            pendingForm.dataset.confirmed = 'true';
            pendingForm.requestSubmit();
        }
        pendingForm = null;
    });
}

Alpine.data('offerCountdown', (initialSeconds) => ({
    secondsLeft: Math.max(0, Math.floor(Number(initialSeconds) || 0)),
    interval: null,
    init() {
        this.interval = window.setInterval(() => {
            if (this.secondsLeft > 0) {
                this.secondsLeft -= 1;
            } else {
                window.clearInterval(this.interval);
            }
        }, 1000);
    },
    destroy() {
        window.clearInterval(this.interval);
    },
    get formatted() {
        const days = Math.floor(this.secondsLeft / 86400);
        const hours = Math.floor((this.secondsLeft % 86400) / 3600);
        const minutes = Math.floor((this.secondsLeft % 3600) / 60);
        const seconds = this.secondsLeft % 60;

        return [days, hours, minutes, seconds].map((part) => String(part).padStart(2, '0')).join(' : ');
    },
}));

Alpine.start();
