/**
 * Top progress bar for navigation / clickable commerce actions.
 */
export function createLoadingBar() {
    let el = document.getElementById('latafa-loading-bar');
    if (!el) {
        el = document.createElement('div');
        el.id = 'latafa-loading-bar';
        el.setAttribute('aria-hidden', 'true');
        el.innerHTML = '<div class="latafa-loading-bar__progress"></div>';
        document.body.appendChild(el);
    }

    const progress = el.querySelector('.latafa-loading-bar__progress');
    let timer = null;
    let active = false;

    function start() {
        if (active) {
            return;
        }
        active = true;
        el.classList.add('is-active');
        progress.style.width = '0%';
        progress.style.opacity = '1';
        requestAnimationFrame(() => {
            progress.style.width = '35%';
        });
        clearInterval(timer);
        timer = setInterval(() => {
            const current = parseFloat(progress.style.width) || 0;
            if (current < 85) {
                progress.style.width = `${current + Math.random() * 8}%`;
            }
        }, 280);
    }

    function done() {
        if (!active) {
            return;
        }
        clearInterval(timer);
        progress.style.width = '100%';
        setTimeout(() => {
            el.classList.remove('is-active');
            progress.style.opacity = '0';
            progress.style.width = '0%';
            active = false;
        }, 220);
    }

    function shouldIgnore(target) {
        if (!target || !(target instanceof Element)) {
            return true;
        }
        if (target.closest('[data-no-loading]')) {
            return true;
        }
        if (target.closest('#latafa-cart-drawer')) {
            // qty +/- inside drawer — no full-page loading
            const btn = target.closest('button');
            if (btn && !btn.closest('a.btn-primary')) {
                return true;
            }
        }
        return false;
    }

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (shouldIgnore(target)) {
            return;
        }

        const link = target.closest('a[href]');
        if (link) {
            const href = link.getAttribute('href') || '';
            if (
                href.startsWith('#')
                || href.startsWith('javascript:')
                || link.hasAttribute('download')
                || link.target === '_blank'
                || event.metaKey
                || event.ctrlKey
                || event.shiftKey
                || event.altKey
            ) {
                return;
            }
            start();
            return;
        }

        const submitBtn = target.closest('button[type="submit"], input[type="submit"]');
        if (submitBtn) {
            start();
            return;
        }

        const bagBtn = target.closest('#latafa-bag-button, [data-open-cart]');
        if (bagBtn) {
            // brief pulse so click feedback is visible
            start();
            setTimeout(done, 450);
        }
    }, true);

    document.addEventListener('submit', () => start(), true);
    window.addEventListener('pageshow', () => done());
    window.addEventListener('load', () => done());

    return { start, done };
}
