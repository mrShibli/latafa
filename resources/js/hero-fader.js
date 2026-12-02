/**
 * Home hero crossfade: opacity only, no movement, no controls.
 * The first slide is server-rendered; the rest load after the page has finished loading.
 */
export function createHeroFader({ interval = 6, fade = 1.2 } = {}) {
    return {
        current: 0,
        timer: null,

        init() {
            const slides = this.slides();
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (slides.length < 2 || prefersReducedMotion) {
                return;
            }

            slides.forEach((slide) => {
                slide.style.transitionDuration = `${fade}s`;
            });

            const loadRest = () => {
                slides.slice(1).forEach((slide) => {
                    slide.querySelectorAll('source[data-srcset]').forEach((source) => {
                        source.srcset = source.dataset.srcset;
                        source.removeAttribute('data-srcset');
                    });
                    const image = slide.querySelector('img[data-src]');
                    if (image) {
                        image.src = image.dataset.src;
                        image.removeAttribute('data-src');
                    }
                });
                this.start();
            };

            if (document.readyState === 'complete') {
                loadRest();
            } else {
                window.addEventListener('load', loadRest, { once: true });
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.stop();
                } else {
                    this.start();
                }
            });
        },

        slides() {
            return Array.from(this.$el.querySelectorAll('[data-hero-slide]'));
        },

        start() {
            this.stop();
            this.timer = window.setInterval(() => this.advance(), interval * 1000);
        },

        stop() {
            if (this.timer) {
                window.clearInterval(this.timer);
                this.timer = null;
            }
        },

        advance() {
            const slides = this.slides();
            const next = (this.current + 1) % slides.length;
            const image = slides[next].querySelector('img');

            if (!image || !image.complete || image.naturalWidth === 0) {
                return;
            }

            slides[this.current].style.opacity = '0';
            slides[next].style.opacity = '1';
            this.current = next;
        },
    };
}
