import * as pdfjs from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

let workerReady;

/**
 * LiteSpeed/Apache often serves .mjs as application/octet-stream, which blocks
 * module Workers. Fetch the worker and re-host it as a JS blob URL.
 */
function ensurePdfWorker() {
    if (workerReady) {
        return workerReady;
    }

    workerReady = (async () => {
        try {
            const response = await fetch(pdfWorkerUrl);
            if (! response.ok) {
                throw new Error(`PDF worker HTTP ${response.status}`);
            }
            const code = await response.text();
            const blob = new Blob([code], { type: 'text/javascript' });
            pdfjs.GlobalWorkerOptions.workerSrc = URL.createObjectURL(blob);
        } catch (error) {
            console.warn('PDF worker blob setup failed, falling back to asset URL', error);
            pdfjs.GlobalWorkerOptions.workerSrc = pdfWorkerUrl;
        }
    })();

    return workerReady;
}

/**
 * Renders a catalog PDF as stacked full-width page canvases (same scroll feel as image catalog).
 * The page itself scrolls — there is no iframe scrollbar. Pages paint as they near the viewport.
 *
 * @param {{ url: string, label?: string }} options
 */
export function createCatalogPdfScroller(options) {
    const url = String(options?.url || '');
    const label = String(options?.label || 'Catalog page');

    // Keep non-plain objects (PDFDocumentProxy uses ES #private fields, IntersectionObserver, Promise)
    // outside Alpine's reactive Proxy so `this.#field` access never fails.
    let pdfDoc = null;
    let observer = null;
    let renderQueue = Promise.resolve();
    let initialized = false;

    return {
        url,
        label,
        status: 'loading', // loading | ready | error
        errorMessage: '',
        pageCount: 0,
        pages: [],
        maxConcurrent: 2,
        activeRenders: 0,

        async init() {
            if (initialized) {
                return;
            }
            initialized = true;

            if (! this.url) {
                this.status = 'error';
                this.errorMessage = 'Catalog file missing.';

                return;
            }

            try {
                await ensurePdfWorker();
                pdfDoc = await this.openDocument(this.resolveUrl(this.url));
                this.pageCount = pdfDoc.numPages;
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
                this.errorMessage = this.describeError(error);
            }
        },

        resolveUrl(pdfUrl) {
            try {
                return new URL(pdfUrl, window.location.href).href;
            } catch {
                return pdfUrl;
            }
        },

        describeError(error) {
            const message = String(error?.message || error || '');
            if (message.includes('Missing PDF') || message.includes('HTTP 404')) {
                return 'Catalog file was not found on the server. Re-upload the PDF in admin.';
            }
            if (message.includes('HTTP 403') || message.includes('HTTP 401')) {
                return 'Catalog could not be loaded (access denied).';
            }
            if (message.toLowerCase().includes('worker')) {
                return 'Catalog viewer failed to start. Hard-refresh the page (Ctrl+F5) and try again.';
            }

            return 'Could not open the catalog. Try Open / download PDF.';
        },

        /**
         * Prefer progressive URL + Range loading (large catalogs ~50–300 MB).
         * Fall back to a full download only when streaming fails.
         */
        async openDocument(pdfUrl) {
            try {
                return await pdfjs.getDocument({
                    url: pdfUrl,
                    withCredentials: false,
                    disableRange: false,
                    disableStream: false,
                    disableAutoFetch: true,
                    verbosity: 0,
                }).promise;
            } catch (streamError) {
                console.warn('Catalog PDF stream open failed, retrying full download', streamError);

                const response = await fetch(pdfUrl, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/pdf' },
                });

                if (! response.ok) {
                    throw new Error(`Catalog HTTP ${response.status}`);
                }

                const contentType = (response.headers.get('content-type') || '').toLowerCase();
                if (contentType.includes('text/html')) {
                    throw new Error('Catalog HTTP 404');
                }

                const data = new Uint8Array(await response.arrayBuffer());
                if (data.byteLength < 5 || String.fromCharCode(data[0], data[1], data[2], data[3]) !== '%PDF') {
                    throw new Error('Missing PDF header');
                }

                return await pdfjs.getDocument({ data, verbosity: 0 }).promise;
            }
        },

        destroy() {
            observer?.disconnect();
            observer = null;
            try {
                pdfDoc?.destroy();
            } catch {
                // ignore
            }
            pdfDoc = null;
        },

        setupObserver() {
            observer?.disconnect();
            observer = new IntersectionObserver(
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
                ?.forEach((el) => observer.observe(el));
        },

        enqueueRender(pageNum) {
            const page = this.pages[pageNum - 1];
            if (! page || page.rendered || page.rendering || page.failed || ! pdfDoc) {
                return;
            }

            page.rendering = true;
            renderQueue = renderQueue
                .then(() => this.renderPage(pageNum))
                .catch(() => {});
        },

        async renderPage(pageNum) {
            const meta = this.pages[pageNum - 1];
            if (! meta || meta.rendered || ! pdfDoc) {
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
                const pdfPage = await pdfDoc.getPage(pageNum);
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
                await pdfPage.render({ canvasContext: ctx, viewport, canvas }).promise;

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
