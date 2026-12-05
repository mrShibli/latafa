import * as pdfjs from 'pdfjs-dist';
import pdfWorker from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = pdfWorker;

/**
 * Renders a catalog PDF as stacked full-width page canvases (same scroll feel as image catalog).
 * The page itself scrolls — there is no iframe scrollbar. Pages paint as they near the viewport.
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
        pages: [],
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
                this.pdfDoc = await this.openDocument(this.url);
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

        /**
         * Prefer streaming from a same-origin URL; fall back to fetching the whole file into memory
         * when the host rejects range requests (common on some CDNs).
         */
        async openDocument(pdfUrl) {
            try {
                const task = pdfjs.getDocument({
                    url: pdfUrl,
                    withCredentials: false,
                    disableStream: false,
                    disableAutoFetch: false,
                    verbosity: 0,
                });

                return await task.promise;
            } catch (streamError) {
                console.warn('Catalog PDF stream open failed, retrying as full download', streamError);
                const response = await fetch(pdfUrl, { credentials: 'same-origin' });
                if (! response.ok) {
                    throw new Error(`Catalog HTTP ${response.status}`);
                }
                const data = new Uint8Array(await response.arrayBuffer());

                return await pdfjs.getDocument({ data, verbosity: 0 }).promise;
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
                            if (num < this.pageCount) {
                                this.enqueueRender(num + 1);
                            }
                        }
                    }
                },
                {
                    root: null,
                    rootMargin: '500px 0px',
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
                .catch(() => {});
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
                const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
                const scale = (cssWidth / base.width) * dpr;
                const viewport = pdfPage.getViewport({ scale });

                canvas.width = Math.floor(viewport.width);
                canvas.height = Math.floor(viewport.height);
                canvas.style.width = '100%';
                canvas.style.height = 'auto';
                canvas.style.display = 'block';

                meta.width = Math.round(base.width);
                meta.height = Math.round(base.height);

                const ctx = canvas.getContext('2d', { alpha: false });
                await pdfPage.render({ canvasContext: ctx, viewport }).promise;

                meta.rendered = true;
                host.classList.add('is-rendered');
                host.removeAttribute('aria-busy');
            } catch (error) {
                console.error(`Catalog page ${pageNum} failed`, error);
                meta.failed = true;
                const host = this.$refs.scroller?.querySelector(`[data-page="${pageNum}"]`);
                host?.removeAttribute('aria-busy');
            } finally {
                meta.rendering = false;
                this.activeRenders = Math.max(0, this.activeRenders - 1);
            }
        },
    };
}
