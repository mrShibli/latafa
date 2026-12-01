import Alpine from 'alpinejs';
import Lenis from 'lenis';
import { createCartStore } from './cart';
import { createDistrictCombobox } from './district-combobox';

window.Alpine = Alpine;

const initialCart = window.__LATAFA_CART__ ?? [];

Alpine.store('cart', createCartStore(initialCart));
Alpine.data('districtCombobox', createDistrictCombobox);

Alpine.start();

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

document.addEventListener('DOMContentLoaded', startLenis);
window.addEventListener('beforeunload', stopLenis);
