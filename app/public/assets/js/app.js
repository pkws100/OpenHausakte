document.documentElement.dataset.js = 'enabled';

const loadingButtonSelector = '.primary-button, .secondary-button, .edit-button, .success-button, .warning-button, .export-button, .download-button, .print-button, .qr-button, .danger-button, .link-button';

const markLoading = (control, disable = false) => {
    if (!(control instanceof HTMLElement) || control.classList.contains('is-loading')) {
        return;
    }

    control.classList.add('is-loading');
    control.setAttribute('aria-busy', 'true');

    if (disable && control instanceof HTMLButtonElement) {
        window.requestAnimationFrame(() => {
            control.disabled = true;
        });
    }
};

const unmarkLoading = (control) => {
    if (!(control instanceof HTMLElement)) {
        return;
    }

    control.classList.remove('is-loading');
    control.removeAttribute('aria-busy');

    if (control instanceof HTMLButtonElement) {
        control.disabled = false;
        control.removeAttribute('aria-disabled');
    }
};

const isPlainLeftClick = (event) => (
    event.button === 0
    && !event.metaKey
    && !event.ctrlKey
    && !event.shiftKey
    && !event.altKey
);

const isInternalNavigationLink = (link) => {
    if (!(link instanceof HTMLAnchorElement)) {
        return false;
    }

    const href = link.getAttribute('href') || '';

    if (
        href === ''
        || href.startsWith('#')
        || link.hasAttribute('download')
        || link.hasAttribute('onclick')
        || link.target !== ''
    ) {
        return false;
    }

    const url = new URL(link.href, window.location.href);

    if (url.origin !== window.location.origin) {
        return false;
    }

    if (['/documents/download', '/objects/export', '/objects/export-bundle'].includes(url.pathname)) {
        return false;
    }

    return !(
        url.pathname === window.location.pathname
        && url.search === window.location.search
        && url.hash !== ''
    );
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented || !form.checkValidity()) {
        return;
    }

    if (form.dataset.loadingSubmit === 'true') {
        event.preventDefault();
        return;
    }

    const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"], input[type="submit"]');

    if (submitter instanceof HTMLElement && submitter.matches(loadingButtonSelector)) {
        markLoading(submitter, true);
    }

    form.dataset.loadingSubmit = 'true';
});

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || !isPlainLeftClick(event)) {
        return;
    }

    const link = event.target instanceof Element
        ? event.target.closest('a.primary-button, a.secondary-button, a.edit-button, a.success-button, a.warning-button, a.export-button, a.download-button, a.print-button, a.qr-button, a.nav-link')
        : null;

    if (isInternalNavigationLink(link)) {
        event.preventDefault();
        markLoading(link);
        window.requestAnimationFrame(() => {
            window.location.assign(link.href);
        });
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-loading-submit="true"]').forEach((form) => {
        delete form.dataset.loadingSubmit;
    });

    document.querySelectorAll('.is-loading[aria-busy="true"]').forEach((control) => {
        control.classList.remove('is-loading');
        control.removeAttribute('aria-busy');

        if (control instanceof HTMLButtonElement) {
            control.disabled = false;
        }
    });
});

let deferredPwaInstallPrompt = null;

const isPwaStandalone = () => (
    window.matchMedia?.('(display-mode: standalone)').matches === true
    || window.matchMedia?.('(display-mode: fullscreen)').matches === true
    || window.matchMedia?.('(display-mode: minimal-ui)').matches === true
    || window.navigator?.standalone === true
);

const initPwaInstallPrompt = () => {
    const panel = document.querySelector('[data-pwa-install]');
    const button = document.querySelector('[data-pwa-install-button]');

    if (!(panel instanceof HTMLElement) || !(button instanceof HTMLButtonElement)) {
        return;
    }

    const hide = () => {
        deferredPwaInstallPrompt = null;
        panel.hidden = true;
        button.disabled = true;
        button.setAttribute('aria-disabled', 'true');
    };

    const show = () => {
        if (!deferredPwaInstallPrompt || isPwaStandalone()) {
            hide();
            return;
        }

        panel.hidden = false;
        button.disabled = false;
        button.setAttribute('aria-disabled', 'false');
    };

    hide();

    if (isPwaStandalone()) {
        return;
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        if (isPwaStandalone()) {
            return;
        }

        // Chrome meldet danach informativ, dass der automatische Banner unterdrueckt wurde.
        // Der native Prompt wird bewusst erst nach Klick auf "App installieren" ausgeloest.
        event.preventDefault();
        deferredPwaInstallPrompt = event;
        show();
    });

    window.addEventListener('appinstalled', () => {
        hide();
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && isPwaStandalone()) {
            hide();
        }
    });

    button.addEventListener('click', async () => {
        if (!deferredPwaInstallPrompt) {
            hide();
            return;
        }

        const promptEvent = deferredPwaInstallPrompt;
        deferredPwaInstallPrompt = null;
        markLoading(button, true);

        try {
            await promptEvent.prompt();
            if (promptEvent.userChoice && typeof promptEvent.userChoice.then === 'function') {
                await promptEvent.userChoice.catch(() => null);
            }
        } catch (error) {
            // Browser-Unterstuetzung fuer den Prompt ist bewusst optional.
        } finally {
            unmarkLoading(button);
            hide();
        }
    });
};

initPwaInstallPrompt();

let serviceWorkerRegistrationPromise = null;

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        serviceWorkerRegistrationPromise = navigator.serviceWorker.register('/service-worker.js').catch((error) => {
            console.warn('Service Worker registration failed', error);
            // Installation bleibt auch ohne Service Worker nutzbar.
            return null;
        });
    });
}

const urlBase64ToUint8Array = (base64String) => {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; i += 1) {
        outputArray[i] = rawData.charCodeAt(i);
    }

    return outputArray;
};

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const postJson = async (url, payload) => {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken(),
        },
        body: JSON.stringify(payload),
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok || data.ok === false) {
        throw new Error(data.message || 'Aktion konnte nicht ausgefuehrt werden.');
    }

    return data;
};

const initPushSettings = async () => {
    const panel = document.querySelector('[data-push-panel]');
    if (!(panel instanceof HTMLElement)) {
        return;
    }

    const status = panel.querySelector('[data-push-status]');
    const enableButton = panel.querySelector('[data-push-enable]');
    const disableButton = panel.querySelector('[data-push-disable]');
    const serverEnabled = panel.dataset.serverEnabled === '1';
    const setStatus = (message) => {
        if (status instanceof HTMLElement) {
            status.textContent = message;
        }
    };
    const setDisableButton = (enabled) => {
        if (!(disableButton instanceof HTMLButtonElement)) {
            return;
        }

        disableButton.disabled = !enabled;
        disableButton.setAttribute('aria-disabled', enabled ? 'false' : 'true');
    };

    if (!(enableButton instanceof HTMLButtonElement) || !(disableButton instanceof HTMLButtonElement)) {
        return;
    }

    if (!serverEnabled) {
        setStatus('Browser-Push ist serverseitig noch nicht aktiviert.');
        return;
    }

    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        enableButton.disabled = true;
        enableButton.setAttribute('aria-disabled', 'true');
        setStatus('Dieser Browser-Modus unterstuetzt Browser-Push nicht. Auf iPhone/iPad OpenHausakte zuerst zum Home-Bildschirm hinzufuegen und von dort starten.');
        return;
    }

    const registration = await (serviceWorkerRegistrationPromise || navigator.serviceWorker.ready);
    if (!registration) {
        enableButton.disabled = true;
        enableButton.setAttribute('aria-disabled', 'true');
        setStatus('Service Worker konnte nicht registriert werden.');
        return;
    }

    const serverConfig = await fetch('/settings/push/public-key', { credentials: 'same-origin' })
        .then((response) => response.json());

    if (!serverConfig.enabled || !serverConfig.publicKey) {
        enableButton.disabled = true;
        enableButton.setAttribute('aria-disabled', 'true');
        setStatus('Browser-Push ist serverseitig noch nicht vollstaendig konfiguriert.');
        return;
    }

    const refreshState = async () => {
        const subscription = await registration.pushManager.getSubscription();
        const permission = Notification.permission;

        if (subscription) {
            setStatus('Browser-Push ist auf diesem Geraet aktiv.');
            enableButton.textContent = 'Push auf diesem Geraet erneuern';
            setDisableButton(true);
            return subscription;
        }

        setDisableButton(false);
        enableButton.textContent = 'Push auf diesem Geraet aktivieren';
        if (permission === 'denied') {
            enableButton.disabled = true;
            enableButton.setAttribute('aria-disabled', 'true');
            setStatus('Browser-Push wurde im Browser blockiert. Bitte die Browser-Berechtigung pruefen.');
            return null;
        }

        setStatus(permission === 'granted'
            ? 'Browser-Push ist erlaubt, dieses Geraet ist aber noch nicht aktiviert.'
            : 'Browser-Push wird erst nach Klick auf diesem Geraet angefragt.');
        return null;
    };

    await refreshState();

    enableButton.addEventListener('click', async () => {
        markLoading(enableButton, true);
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                setStatus('Browser-Push wurde nicht erlaubt.');
                return;
            }

            const subscription = await registration.pushManager.getSubscription()
                || await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(serverConfig.publicKey),
                });
            const payload = subscription.toJSON();
            payload.contentEncoding = 'aes128gcm';
            const result = await postJson('/settings/push/subscribe', payload);
            setStatus(result.message || 'Browser-Push wurde aktiviert.');
            await refreshState();
        } catch (error) {
            setStatus(error instanceof Error ? error.message : 'Browser-Push konnte nicht aktiviert werden.');
        } finally {
            unmarkLoading(enableButton);
            await refreshState().catch(() => {});
        }
    });

    disableButton.addEventListener('click', async () => {
        markLoading(disableButton, true);
        try {
            const subscription = await registration.pushManager.getSubscription();
            if (!subscription) {
                await refreshState();
                return;
            }

            await postJson('/settings/push/unsubscribe', { endpoint: subscription.endpoint });
            await subscription.unsubscribe();
            setStatus('Browser-Push wurde fuer dieses Geraet deaktiviert.');
            await refreshState();
        } catch (error) {
            setStatus(error instanceof Error ? error.message : 'Browser-Push konnte nicht deaktiviert werden.');
        } finally {
            unmarkLoading(disableButton);
            await refreshState().catch(() => {});
        }
    });
};

window.addEventListener('load', () => {
    initPushSettings().catch(() => {
        const status = document.querySelector('[data-push-status]');
        if (status instanceof HTMLElement) {
            status.textContent = 'Browser-Push-Status konnte nicht geladen werden.';
        }
    });
});
