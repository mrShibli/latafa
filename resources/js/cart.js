export function createCartStore(initialItems = []) {
    return {
        open: false,
        items: initialItems,

        get count() {
            return this.items.reduce((sum, item) => sum + item.quantity, 0);
        },

        get subtotal() {
            return this.items.reduce((sum, item) => sum + item.price * item.quantity, 0);
        },

        toggle() {
            this.open = !this.open;
        },

        show() {
            this.open = true;
        },

        hide() {
            this.open = false;
        },

        async add(payload) {
            const response = await fetch('/cart', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            this.items = data.items;
            this.open = true;

            if (typeof window.latapaTrack === 'function') {
                window.latapaTrack('AddToCart', {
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
        },

        async update(productId, quantity, key = null) {
            const response = await fetch(`/cart/${productId}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ quantity, key }),
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            this.items = data.items;
        },

        async remove(productId, key = null) {
            const response = await fetch(`/cart/${productId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ key }),
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            this.items = data.items;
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
