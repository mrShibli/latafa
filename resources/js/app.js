import Alpine from 'alpinejs';
import Lenis from 'lenis';
import { createCartStore } from './cart';
import { createCatalogPdfScroller } from './catalog-pdf-scroller';
import { createDistrictCombobox } from './district-combobox';
import { createHeroFader } from './hero-fader';
import { createLoadingBar } from './loading-bar';

window.Alpine = Alpine;

const initialCart = window.__LATAFA_CART__ ?? [];

Alpine.store('cart', createCartStore(initialCart));
Alpine.data('districtCombobox', createDistrictCombobox);
Alpine.data('heroFader', createHeroFader);
Alpine.data('catalogPdfScroller', createCatalogPdfScroller);

function syncCartDrawerDom(open) {
    const drawer = document.getElementById('latafa-cart-drawer');
    if (!drawer) {
        return;
    }

    if (open) {
        drawer.hidden = false;
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    } else {
        drawer.classList.remove('is-open');
        drawer.hidden = true;
        drawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    }
}

/** Primary bag opener — vanilla DOM, then Alpine store sync. */
window.latafaOpenCart = function latafaOpenCart() {
    syncCartDrawerDom(true);
    try {
        const store = Alpine.store('cart');
        if (store) {
            store.open = true;
        }
    } catch {
        // DOM already opened
    }
};

window.latafaCloseCart = function latafaCloseCart() {
    syncCartDrawerDom(false);
    try {
        const store = Alpine.store('cart');
        if (store) {
            store.open = false;
        }
    } catch {
        // ignore
    }
};

Alpine.start();

const loadingBar = createLoadingBar();
window.latafaLoading = loadingBar;

// Keep Alpine store.open in sync with DOM if something sets it.
document.addEventListener('alpine:initialized', () => {
    // no-op hook for debugging
});

document.addEventListener('click', (event) => {
    const openTrigger = event.target.closest('#latafa-bag-button, [data-open-cart]');
    if (openTrigger) {
        event.preventDefault();
        event.stopPropagation();
        window.latafaOpenCart();
        return;
    }

    const addBtn = event.target.closest('[data-add-to-bag]');
    if (! addBtn) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    if (addBtn.disabled) {
        return;
    }

    const payload = {
        product_id: Number(addBtn.dataset.productId),
        name: addBtn.dataset.name || '',
        sku: addBtn.dataset.sku || '',
        price: Number(addBtn.dataset.price || 0),
        quantity: 1,
        stitching: addBtn.dataset.stitching || 'unstitched',
        size: addBtn.dataset.size || null,
        image: addBtn.dataset.image || null,
    };

    if (! payload.size) {
        delete payload.size;
    }

    addBtn.disabled = true;
    window.latafaLoading?.start();

    const finish = () => {
        addBtn.disabled = false;
        window.latafaLoading?.done();
    };

    const run = async () => {
        try {
            const store = Alpine.store('cart');
            if (store?.add) {
                await store.add(payload);
                return;
            }
        } catch {
            // fall through to fetch
        }

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
            const response = await fetch('/cart', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            if (! response.ok) {
                const data = await response.json().catch(() => ({}));
                const message = data.message || Object.values(data.errors || {}).flat()[0] || 'Could not add to bag.';
                alert(message);
                return;
            }

            const data = await response.json();
            try {
                const store = Alpine.store('cart');
                if (store) {
                    store.items = data.items || [];
                }
            } catch {
                // ignore
            }
            window.latafaOpenCart();
        } catch {
            alert('Network error. Please try again.');
        }
    };

    run().finally(finish);
}, true);

let lenis = null;
let rafId = null;

function startLenis() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    lenis = new Lenis({
        duration: 1.15,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
    });

    const raf = (time) => {
        lenis.raf(time);
        rafId = requestAnimationFrame(raf);
    };

    rafId = requestAnimationFrame(raf);
}

function stopLenis() {
    if (rafId) {
        cancelAnimationFrame(rafId);
        rafId = null;
    }

    if (lenis) {
        lenis.destroy();
        lenis = null;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    startLenis();
    syncCartDrawerDom(false);
});
window.addEventListener('beforeunload', () => {
    loadingBar.start();
    stopLenis();
});
