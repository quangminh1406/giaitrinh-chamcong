(function () {
    'use strict';

    // 1. Dang ky Service Worker (chi hoat dong tren HTTPS hoac localhost)
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
                // Bo qua trong moi truong khong ho tro SW
            });
        });
    }

    // 2. Hien thi nut "Cai ung dung" khi trinh duyet cho phep cai PWA
    let deferredPrompt = null;
    const installBtn = document.getElementById('pwaInstallBtn');

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (installBtn) {
            installBtn.classList.remove('d-none');
        }
    });

    if (installBtn) {
        installBtn.addEventListener('click', function () {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            deferredPrompt.userChoice.finally(function () {
                deferredPrompt = null;
                installBtn.classList.add('d-none');
            });
        });
    }

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        if (installBtn) {
            installBtn.classList.add('d-none');
        }
    });

    // 3. Canh bao mat mang / co mang tro lai ngay tren giao dien
    function updateNetworkBanner() {
        const banner = document.getElementById('pwaOfflineBanner');
        if (!banner) return;
        if (navigator.onLine) {
            banner.classList.add('d-none');
        } else {
            banner.classList.remove('d-none');
        }
    }

    window.addEventListener('online', updateNetworkBanner);
    window.addEventListener('offline', updateNetworkBanner);
    document.addEventListener('DOMContentLoaded', updateNetworkBanner);
})();
