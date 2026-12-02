<script>
(() => {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    const swUrl = @json(url('/admin/sw.js'));

    const register = () => {
        navigator.serviceWorker.register(swUrl, { scope: '/admin/' }).catch(() => {});
    };

    if (document.readyState === 'complete') {
        register();
    } else {
        window.addEventListener('load', register);
    }

    let deferredPrompt = null;
    const installKey = 'latafa-admin-pwa-dismissed';

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        const button = document.getElementById('latafa-pwa-install');
        if (button && !localStorage.getItem(installKey)) {
            button.hidden = false;
        }
    });

    window.latafaInstallAdminPwa = async () => {
        const button = document.getElementById('latafa-pwa-install');
        if (!deferredPrompt) {
            const tip = document.getElementById('latafa-pwa-ios-tip');
            if (tip) {
                tip.hidden = !tip.hidden;
            }
            return;
        }
        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        if (button) {
            button.hidden = true;
        }
    };

    window.latafaDismissAdminPwa = () => {
        localStorage.setItem(installKey, '1');
        const button = document.getElementById('latafa-pwa-install');
        if (button) {
            button.hidden = true;
        }
    };

    if (window.matchMedia('(display-mode: standalone)').matches) {
        document.documentElement.classList.add('latafa-pwa-standalone');
    }
})();
</script>
