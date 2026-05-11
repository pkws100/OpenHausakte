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

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/service-worker.js').catch(() => {
            // Installation bleibt auch ohne Service Worker nutzbar.
        });
    });
}
