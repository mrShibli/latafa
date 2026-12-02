function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function cartHeaders() {
    return {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
    };
}

async function parseCartError(response) {
    try {
        const data = await response.json();
        if (data.message) {
            return data.message;
        }
        if (data.errors) {
            const first = Object.values(data.errors).flat()[0];
            if (first) {
                return first;
            }
        }
    } catch {
        // ignore
    }

    return 'Something went wrong. Please try again.';
}

function showCartToast(message, isError = true) {
    if (!message) {
        return;
    }

    let el = document.getElementById('latafa-cart-toast');
    if (!el) {
        el = document.createElement('div');
        el.id = 'latafa-cart-toast';
        el.setAttribute('role', 'status');
        el.className = 'fixed bottom-6 left-1/2 z-[110] max-w-sm -translate-x-1/2 px-5 py-3 text-center text-xs uppercase tracking-eyebrow shadow-lg transition-opacity duration-300';
        document.body.appendChild(el);
    }

    el.textContent = message;
    el.style.background = isError ? '#1C1B1A' : '#8C6D46';
    el.style.color = '#F7F4EF';
    el.style.opacity = '1';

    clearTimeout(el._hideTimer);
    el._hideTimer = setTimeout(() => {
        el.style.opacity = '0';
    }, 3200);
}

function lockBodyScroll(locked) {
    document.body.classList.toggle('overflow-hidden', Boolean(locked));
}

export function createCartStore(initialItems = []) {
    return {
        open: false,
        items: Array.isArray(initialItems) ? initialItems : [],
        pending: false,
        lastError: null,

        get count() {
            return this.items.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        },

        get subtotal() {
            return this.items.reduce((sum, item) => sum + Number(item.price || 0) * Number(item.quantity || 0), 0);
        },

        toggle() {
            if (this.open) {
                this.hide();
            } else {
                this.show();
            }
        },

        openOrCheckout() {
            this.show();
        },

        show() {
            this.open = true;
            lockBodyScroll(true);
            if (typeof window.latafaOpenCart === 'function') {
                // Prefer DOM sync path when available.
                const drawer = document.getElementById('latafa-cart-drawer');
                if (drawer) {
                    drawer.hidden = false;
                    drawer.classList.add('is-open');
                    drawer.setAttribute('aria-hidden', 'false');
                }
            }
        },

        hide() {
            this.open = false;
            lockBodyScroll(false);
            const drawer = document.getElementById('latafa-cart-drawer');
            if (drawer) {
                drawer.classList.remove('is-open');
                drawer.hidden = true;
                drawer.setAttribute('aria-hidden', 'true');
            }
        },

        goCheckout() {
            window.location.href = '/checkout';
        },

        async add(payload, { openDrawer = true } = {}) {
            if (this.pending) {
                return false;
            }

            this.pending = true;
            this.lastError = null;

            try {
                const response = await fetch('/cart', {
                    method: 'POST',
                    headers: cartHeaders(),
                    body: JSON.stringify(payload),
                });

                if (!response.ok) {
                    const message = await parseCartError(response);
                    this.lastError = message;
                    showCartToast(message);
                    return false;
                }

                const data = await response.json();
                this.items = data.items;
                if (openDrawer) {
                    if (typeof window.latafaOpenCart === 'function') {
                        window.latafaOpenCart();
                    } else {
                        this.show();
                    }
                }

                if (typeof window.latafaTrack === 'function') {
                    window.latafaTrack('AddToCart', {
                        content_ids: [payload.sku || payload.product_id].filter(Boolean),
                        content_name: payload.name,
                        content_type: 'product',
                        value: payload.price,
                        currency: 'BDT',
                        contents: [{
                            id: payload.product_id,
                            quantity: payload.quantity || 1,
                            item_price: payload.price,
                        }],
                    });
                }

                return true;
            } catch {
                this.lastError = 'Network error. Please try again.';
                showCartToast(this.lastError);
                return false;
            } finally {
                this.pending = false;
            }
        },

        async buyNow(payload) {
            const ok = await this.add(payload, { openDrawer: false });
            if (ok) {
                this.goCheckout();
            }
            return ok;
        },

        async update(productId, quantity, key = null) {
            if (this.pending) {
                return false;
            }

            this.pending = true;
            this.lastError = null;

            try {
                const response = await fetch(`/cart/${productId}`, {
                    method: 'PATCH',
                    headers: cartHeaders(),
                    body: JSON.stringify({ quantity, key }),
                });

                if (!response.ok) {
                    const message = await parseCartError(response);
                    this.lastError = message;
                    showCartToast(message);
                    return false;
                }

                const data = await response.json();
                this.items = data.items;
                return true;
            } catch {
                showCartToast('Network error. Please try again.');
                return false;
            } finally {
                this.pending = false;
            }
        },

        async remove(productId, key = null) {
            if (this.pending) {
                return false;
            }

            this.pending = true;
            this.lastError = null;

            try {
                const response = await fetch(`/cart/${productId}`, {
                    method: 'DELETE',
                    headers: cartHeaders(),
                    body: JSON.stringify({ key }),
                });

                if (!response.ok) {
                    const message = await parseCartError(response);
                    this.lastError = message;
                    showCartToast(message);
                    return false;
                }

                const data = await response.json();
                this.items = data.items;
                return true;
            } catch {
                showCartToast('Network error. Please try again.');
                return false;
            } finally {
                this.pending = false;
            }
        },

        formatPrice(amount) {
            return new Intl.NumberFormat('en-BD', {
                style: 'currency',
                currency: 'BDT',
                maximumFractionDigits: 0,
            }).format(amount);
        },
    };
}
