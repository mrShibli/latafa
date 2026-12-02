@if ($slug === 'delivery-returns')
    <section id="shipping-rates">
        <h2 class="font-display text-2xl tracking-display">Shipping Rates</h2>
        <p class="mt-4 text-muted">Dhaka Metro delivery is <strong class="text-ink font-medium">BDT 80</strong>. Nationwide delivery outside Dhaka Metro is <strong class="text-ink font-medium">BDT 150</strong>.</p>
    </section>
    <section id="cod">
        <h2 class="font-display text-2xl tracking-display">Payment & confirmation</h2>
        <p class="mt-4 text-muted">Orders are confirmed by phone. Any advance payment and remaining balance (including COD) are arranged during that call before packing and dispatch.</p>
    </section>
    <section id="open-box">
        <h2 class="font-display text-2xl tracking-display">Open-Box Inspection</h2>
        <p class="mt-4 text-muted">You may inspect the parcel with the courier present. Refuse defective parcels and contact concierge within 24 hours.</p>
    </section>
    <section id="exchanges">
        <h2 class="font-display text-2xl tracking-display">Exchanges</h2>
        <p class="mt-4 text-muted">Size exchanges for ready-to-wear within 7 days if unused with tags.</p>
    </section>
    <section id="returns">
        <h2 class="font-display text-2xl tracking-display">Returns</h2>
        <p class="mt-4 text-muted">We accept returns. Unstitched and ready-to-wear pieces can be returned within 7 days if unused with tags. Custom-stitched pieces can also be returned when there is a clear size or atelier issue; contact us within 48 hours of delivery.</p>
    </section>
@elseif ($slug === 'privacy')
    <section id="collect">
        <h2 class="font-display text-2xl tracking-display">Information We Collect</h2>
        <p class="mt-4 text-muted">We collect name, phone, address, and order details to fulfil purchases.</p>
    </section>
    <section id="use">
        <h2 class="font-display text-2xl tracking-display">How We Use Data</h2>
        <p class="mt-4 text-muted">Data is used for fulfilment, concierge, and service messages.</p>
    </section>
    <section id="sharing">
        <h2 class="font-display text-2xl tracking-display">Sharing</h2>
        <p class="mt-4 text-muted">We share only what couriers and payment partners need. We do not sell personal data.</p>
    </section>
    <section id="rights">
        <h2 class="font-display text-2xl tracking-display">Your Rights</h2>
        <p class="mt-4 text-muted">Request access or deletion via hello@latafa.com.</p>
    </section>
@else
    <section id="orders">
        <h2 class="font-display text-2xl tracking-display">Orders</h2>
        <p class="mt-4 text-muted">Placing an order constitutes an offer to purchase.</p>
    </section>
    <section id="stitching">
        <h2 class="font-display text-2xl tracking-display">Custom Stitching</h2>
        <p class="mt-4 text-muted">Confirmed custom pieces are made-to-order. Returns are accepted for clear size or atelier issues if you contact us within 48 hours of delivery.</p>
    </section>
    <section id="pricing">
        <h2 class="font-display text-2xl tracking-display">Pricing</h2>
        <p class="mt-4 text-muted">Prices are in BDT and may change without notice before order confirmation.</p>
    </section>
    <section id="liability">
        <h2 class="font-display text-2xl tracking-display">Liability</h2>
        <p class="mt-4 text-muted">Latafa’s liability is limited to the value of the order.</p>
    </section>
@endif
