document.documentElement.dataset.js = 'enabled';

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/service-worker.js').catch(() => {
            // Installation bleibt auch ohne Service Worker nutzbar.
        });
    });
}
