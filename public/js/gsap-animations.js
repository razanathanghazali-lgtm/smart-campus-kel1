// Minimalist GSAP + ScrollTrigger reveal (subtle, optional). Progressive enhancement:
// content is fully visible without JS; reduced motion disables all animation.
(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) { return; }
    if (typeof window.gsap === 'undefined') { return; }

    var gsap = window.gsap;
    if (window.ScrollTrigger) { gsap.registerPlugin(window.ScrollTrigger); }

    function reveal(targets, opts) {
        var els = gsap.utils.toArray(targets).filter(function (el) { return el && !el.closest('.no-reveal'); });
        if (!els.length) { return; }
        els.forEach(function (el, i) {
            var trigger = window.ScrollTrigger ? {
                scrollTrigger: { trigger: el, start: 'top 92%', once: true },
            } : {};
            gsap.from(el, Object.assign({
                opacity: 0,
                y: 16,
                duration: 0.5,
                ease: 'power2.out',
                delay: Math.min(i * 0.04, 0.2),
            }, trigger, opts || {}));
            // strip a null scrollTrigger if caller disabled it
            // (handled by caller choosing no-trigger reveal separately)
        });
    }

    function init() {
        // Page heading + key content blocks (works across all pages without editing every view).
        reveal('.content > h1, .content > h2');
        reveal('.content .card, .content .stat, .content .alert-box, .content .flash', {});
        reveal('.content .table-wrap');
        reveal('.content .notif-list li');
        reveal('.sidebar .nav li', { x: -8, y: 0, duration: 0.4 });
        // topbar reveal (no scroll trigger)
        gsap.from('.topbar', { opacity: 0, y: -8, duration: 0.4 });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else { init(); }

    // Re-scan after async content injection (booking grid reloads).
    window.scReveal = reveal;
    if (window.ScrollTrigger) {
        document.addEventListener('sc:refresh', function () { window.ScrollTrigger.refresh(); });
    }
})();
