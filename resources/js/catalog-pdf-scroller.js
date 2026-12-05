import * as pdfjs from 'pdfjs-dist';
import pdfWorker from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = pdfWorker;

/**
 * Renders a catalog PDF as stacked full-width page canvases (same scroll feel as image catalog).
 * Pages paint only when near the viewport so a large PDF does not decode all at once.
 *
 * @param {{ url: string, label?: string }} options
 */
export function createCatalogPdfScroller(options) {
    const url = String(options?.url || '');
    const label = String(options?.label || 'Catalog page');

    return {
        url,
        label,
        status: 'loading', // loading | ready | error
        errorMessage: '',
        pageCount: 0,
        pages: [], // { num, width, height, rendered, rendering, failed }
        pdfDoc: null,
        observer: null,
        renderQueue: Promise.resolve(),
        maxConcurrent: 2,
        activeRenders: 0,

        async init() {
            if (! this.url) {
                this.status = 'error';
                this.errorMessage = 'Catalog file missing.';

                return;
            }

            try {
                const loadingTask = pdfjs.getDocument({
                    url: this.url,
                    // Stream + range when the host supports Accept-Ranges (progressive download).
                    disableStream: false,
                    disableAutoFetch: true,
                    // Cap memory: don't preload the whole file into memory when possible.
                    verbosity: 0,
                });

                this.pdfDoc = await loadingTask.promise;
                this.pageCount = this.pdfDoc.numPages;
                this.pages = Array.from({ length: this.pageCount }, (_, i) => ({
                    num: i + 1,
                    width: 1200,
                    height: 1800,
                    rendered: false,
                    rendering: false,
                    failed: false,
                }));
                this.status = 'ready';

                await this.$nextTick();
                this.setupObserver();
                // Warm the first page immediately so the fold isn't empty.
                this.enqueueRender(1);
                if (this.pageCount > 1) {
                    this.enqueueRender(2);
                }
            } catch (error) {
                console.error('Catalog PDF failed to open', error);
                this.status = 'error';
                this.errorMessage = 'Could not open the catalog. Try Open / download PDF.';
            }
        },

        destroy() {
            this.observer?.disconnect();
            this.observer = null;
            try {
                this.pdfDoc?.destroy();
            } catch {
                // ignore
            }
            this.pdfDoc = null;
        },

        setupObserver() {
            this.observer?.disconnect();
            this.observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (! entry.isIntersecting) {
                            continue;
                        }
                        const num = Number(entry.target.getAttribute('data-page'));
                        if (Number.isFinite(num) && num > 0) {
                            this.enqueueRender(num);
                            // Prefetch the next page while this one is in view.
                            if (num < this.pageCount) {
                                this.enqueueRender(num + 1);
                            }
                        }
                    }
                },
                {
                    root: null,
                    rootMargin: '400px 0px',
                    threshold: 0.01,
                },
            );

            this.$refs.scroller
                ?.querySelectorAll('[data-page]')
                ?.forEach((el) => this.observer.observe(el));
        },

        enqueueRender(pageNum) {
            const page = this.pages[pageNum - 1];
            if (! page || page.rendered || page.rendering || page.failed || ! this.pdfDoc) {
                return;
            }

            page.rendering = true;
            this.renderQueue = this.renderQueue
                .then(() => this.renderPage(pageNum))
                .catch(() => {
                    // keep queue alive
                });
        },

        async renderPage(pageNum) {
            const meta = this.pages[pageNum - 1];
            if (! meta || meta.rendered || ! this.pdfDoc) {
                if (meta) {
                    meta.rendering = false;
                }

                return;
            }

            while (this.activeRenders >= this.maxConcurrent) {
                await new Promise((r) => setTimeout(r, 40));
            }

            this.activeRenders++;
            try {
                const pdfPage = await this.pdfDoc.getPage(pageNum);
                const base = pdfPage.getViewport({ scale: 1 });
                const host = this.$refs.scroller?.querySelector(`[data-page="${pageNum}"]`);
                const canvas = host?.querySelector('canvas');
                if (! canvas || ! host) {
                    meta.rendering = false;

                    return;
                }

                const cssWidth = Math.max(host.clientWidth || 600, 320);
                // Cap DPR so a 20-page catalog does not explode GPU memory on phones.
                const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
                const scale = (cssWidth / base.width) * dpr;
                const viewport = pdfPage.getViewport({ scale });

                canvas.width = Math.floor(viewport.width);
                canvas.height = Math.floor(viewport.height);
                canvas.style.width = '100%';
                canvas.style.height = 'auto';

                meta.width = Math.round(base.width);
                meta.height = Math.round(base.height);

                const ctx = canvas.getContext('2d', { alpha: false });
                await pdfPage.render({ canvasContext: ctx, viewport }).promise;

                meta.rendered = true;
                host.classList.add('is-rendered');
                host.setAttribute('aria-busy', 'false');
            } catch (error) {
                console.error(`Catalog page ${pageNum} failed`, error);
                meta.failed = true;
                const host = this.$refs.scroller?.querySelector(`[data-page="${pageNum}"]`);
                host?.setAttribute('aria-busy', 'false');
            } finally {
                meta.rendering = false;
                this.activeRenders = Math.max(0, this.activeRenders - 1);
            }
        },
    };
}
