/**
 * Shows the floating "back to top" button once the visitor has scrolled past the first screen.
 */
export function initScrollTop(root = document) {
    const button = root.querySelector('[data-scroll-top]');

    if (!button) {
        return;
    }

    const update = () => {
        button.toggleAttribute('data-visible', window.scrollY > window.innerHeight * 0.6);
    };

    window.addEventListener('scroll', update, { passive: true });
    update();
}
