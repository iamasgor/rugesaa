/**
 * Home page hero carousel.
 *
 * Cross-fades between slides every few seconds: the incoming slide fades in on
 * top while the outgoing one stays fully visible underneath, so the dark card
 * background never shows through. Each image slowly zooms while it is shown.
 * Previous/next buttons, the dots, the arrow keys and swiping move between
 * slides. Autoplay pauses while the pointer or keyboard focus is inside, and is
 * off for reduced-motion users.
 */
const INTERVAL_MS = 6000;
const FADE_MS = 1200;
const ACTIVE_DOT = ['w-9', 'bg-amber'];
const IDLE_DOT = ['w-6', 'bg-white/55', 'hover:bg-white'];

export function initHeroCarousel(root = document) {
    root.querySelectorAll('[data-hero-carousel]').forEach((carousel) => {
        const slides = [...carousel.querySelectorAll('[data-hero-slide]')];
        const dots = [...carousel.querySelectorAll('[data-hero-dot]')];

        if (slides.length < 2) {
            return;
        }

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let current = 0;
        let timer = null;
        let paused = false;
        const leaveTimers = new Map();

        const imageOf = (slide) => slide.querySelector('[data-hero-image]');

        const zoomIn = (slide) => {
            if (reducedMotion) {
                return;
            }

            // Let the browser paint the unzoomed image first so the zoom animates.
            requestAnimationFrame(() => requestAnimationFrame(() => imageOf(slide)?.setAttribute('data-zoom', '')));
        };

        const resetZoom = (slide) => {
            const image = imageOf(slide);

            if (!image) {
                return;
            }

            image.style.transition = 'none';
            image.removeAttribute('data-zoom');
            void image.offsetWidth;
            image.style.transition = '';
        };

        const finishLeaving = (slide) => {
            clearTimeout(leaveTimers.get(slide));
            leaveTimers.delete(slide);
            slide.removeAttribute('data-leaving');
            resetZoom(slide);
        };

        const show = (index) => {
            const next = (index + slides.length) % slides.length;

            if (next === current) {
                return;
            }

            const outgoing = slides[current];
            const incoming = slides[next];
            current = next;

            slides.forEach((slide) => {
                if (slide !== outgoing && slide !== incoming && slide.hasAttribute('data-leaving')) {
                    finishLeaving(slide);
                }
            });

            if (leaveTimers.has(incoming)) {
                clearTimeout(leaveTimers.get(incoming));
                leaveTimers.delete(incoming);
                incoming.removeAttribute('data-leaving');
            }

            outgoing.removeAttribute('data-active');
            outgoing.setAttribute('data-leaving', '');
            outgoing.setAttribute('aria-hidden', 'true');
            leaveTimers.set(outgoing, setTimeout(() => finishLeaving(outgoing), FADE_MS));

            incoming.setAttribute('data-active', '');
            incoming.removeAttribute('aria-hidden');
            zoomIn(incoming);

            dots.forEach((dot, i) => {
                const active = i === current;
                ACTIVE_DOT.forEach((name) => dot.classList.toggle(name, active));
                IDLE_DOT.forEach((name) => dot.classList.toggle(name, !active));
                dot.toggleAttribute('aria-current', active);
            });
        };

        const stop = () => {
            clearInterval(timer);
            timer = null;
        };

        const start = () => {
            stop();

            if (!reducedMotion && !paused) {
                timer = setInterval(() => show(current + 1), INTERVAL_MS);
            }
        };

        const go = (index) => {
            show(index);
            start();
        };

        carousel.querySelector('[data-hero-prev]')?.addEventListener('click', () => go(current - 1));
        carousel.querySelector('[data-hero-next]')?.addEventListener('click', () => go(current + 1));
        dots.forEach((dot, i) => dot.addEventListener('click', () => go(i)));

        carousel.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                go(current - 1);
            } else if (event.key === 'ArrowRight') {
                go(current + 1);
            }
        });

        const pause = () => {
            paused = true;
            stop();
        };
        const resume = () => {
            paused = false;
            start();
        };

        carousel.addEventListener('mouseenter', pause);
        carousel.addEventListener('mouseleave', resume);
        carousel.addEventListener('focusin', pause);
        carousel.addEventListener('focusout', (event) => {
            if (!carousel.contains(event.relatedTarget)) {
                resume();
            }
        });

        let touchStartX = null;
        carousel.addEventListener('touchstart', (event) => {
            touchStartX = event.touches[0].clientX;
        }, { passive: true });
        carousel.addEventListener('touchend', (event) => {
            if (touchStartX === null) {
                return;
            }

            const delta = event.changedTouches[0].clientX - touchStartX;
            touchStartX = null;

            if (Math.abs(delta) > 40) {
                go(delta < 0 ? current + 1 : current - 1);
            }
        });

        document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

        zoomIn(slides[0]);
        start();
    });
}
