const POLL_INTERVAL = 45_000;
const REQUEST_TIMEOUT = 10_000;

export function initializeNotifications() {
    const root = document.querySelector('[data-notification-inbox]');
    if (!root || root.dataset.notificationInitialized === '1') return;

    const trigger = root.querySelector('[data-notification-trigger]');
    const menu = root.querySelector('[data-notification-menu]');
    if (!trigger || !menu) return;
    root.dataset.notificationInitialized = '1';

    const storageKey = 'allshield:notifications:' + root.dataset.notificationOwner;
    let timer;
    let activeRequest;
    let generation = 0;
    let stopped = false;
    let away = false;
    let historyRevision = root.dataset.notificationRevision;
    let historyChecks = 0;

    const canRefresh = () => !stopped && !away && !document.hidden && navigator.onLine !== false;

    function schedule(delay = POLL_INTERVAL) {
        clearTimeout(timer);
        if (canRefresh() && !activeRequest) timer = setTimeout(refresh, delay);
    }

    function invalidate() {
        if (!canRefresh()) return;
        generation++;
        schedule(0);
    }

    function suspend() {
        clearTimeout(timer);
        generation++;
        activeRequest?.abort();
    }

    function clearInbox(message) {
        setOpen(false);
        root.hidden = true;
        trigger.querySelector('[data-notification-badge]')?.remove();
        menu.replaceChildren();
        document.querySelector('[data-notification-history]')?.replaceChildren(message);
        historyRevision = null;
    }

    async function fetchPrivate(url, headers, signal, stillCurrent) {
        const response = await fetch(url, {
            headers: { ...headers, 'X-Notification-Owner': root.dataset.notificationOwner },
            credentials: 'same-origin',
            cache: 'no-store',
            signal,
        });
        if (stillCurrent() && (response.redirected || [401, 403, 409, 419].includes(response.status))) {
            stopped = true;
            clearInbox('Your session has changed. Reload this page to continue.');
        }
        if (!stillCurrent() || !response.ok) throw new Error('Notification refresh unavailable');
        return response;
    }

    function updateMenu(snapshot) {
        let badge = trigger.querySelector('[data-notification-badge]');
        if (snapshot.unread === 0) {
            badge?.remove();
        } else {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'notif-count-badge';
                badge.dataset.notificationBadge = '';
                trigger.append(badge);
            }
            badge.textContent = snapshot.unread > 99 ? '99+' : String(snapshot.unread);
            badge.setAttribute('aria-label', snapshot.unread + ' unread notifications');
        }

        const focused = document.activeElement;
        const focusInMenu = menu.contains(focused);
        const focusedAction = focusInMenu ? focused.closest('form')?.action : null;
        const focusInFooter = focusInMenu && focused.matches('.notif-manage-btn');
        const list = menu.querySelector('.notif-dropdown-list');
        const scroll = list?.scrollTop ?? 0;
        menu.innerHTML = snapshot.menu;
        const newList = menu.querySelector('.notif-dropdown-list');
        if (newList) newList.scrollTop = scroll;

        if (focusInMenu) {
            const replacement = focusInFooter ? menu.querySelector('.notif-manage-btn')
                : [...menu.querySelectorAll('form')].find(form => form.action === focusedAction)?.querySelector('button');
            (replacement || trigger).focus({ preventScroll: true });
        }
    }

    async function refresh() {
        if (!canRefresh() || activeRequest) return;
        const request = new AbortController();
        activeRequest = request;
        const timeout = setTimeout(() => request.abort(), REQUEST_TIMEOUT);
        const requestGeneration = generation;
        const stillCurrent = () => !request.signal.aborted && requestGeneration === generation && canRefresh();

        try {
            const response = await fetchPrivate(root.dataset.snapshotUrl, { Accept: 'application/json' }, request.signal, stillCurrent);
            const snapshot = await response.json();
            if (!stillCurrent() || !Number.isInteger(snapshot.unread) || snapshot.unread < 0
                || typeof snapshot.menu !== 'string' || typeof snapshot.revision !== 'string') return;
            updateMenu(snapshot);
            root.hidden = false;

            const history = document.querySelector('[data-notification-history]');
            historyChecks++;
            if (history && !history.contains(document.activeElement)
                && (historyRevision !== snapshot.revision || historyChecks >= 4)) {
                const response = await fetchPrivate(window.location.href, { 'X-Notification-History': '1' }, request.signal, stillCurrent);
                const html = await response.text();
                if (stillCurrent() && !history.contains(document.activeElement)) {
                    const fragment = new DOMParser().parseFromString(html, 'text/html')
                        .querySelector('[data-notification-history]');
                    if (fragment) {
                        history.replaceWith(fragment);
                        historyRevision = snapshot.revision;
                        historyChecks = 0;
                    }
                }
            }
        } catch {
            // Keep the last successful inbox when the server or connection is unavailable.
        } finally {
            clearTimeout(timeout);
            activeRequest = null;
            schedule(generation === requestGeneration ? POLL_INTERVAL : 0);
        }
    }

    function setOpen(open, restoreFocus = false) {
        trigger.setAttribute('aria-expanded', String(open));
        menu.classList.toggle('show', open);
        if (restoreFocus) trigger.focus();
        if (open) invalidate();
    }

    trigger.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        setOpen(trigger.getAttribute('aria-expanded') !== 'true');
    });
    trigger.addEventListener('keydown', event => {
        if (event.key === ' ') {
            event.preventDefault();
            trigger.click();
        }
    });
    document.addEventListener('click', event => {
        if (!root.contains(event.target)) setOpen(false);
    }, true);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
            event.preventDefault();
            setOpen(false, true);
        }
    });
    document.addEventListener('visibilitychange', () => document.hidden ? suspend() : invalidate());
    window.addEventListener('offline', suspend);
    window.addEventListener('online', invalidate);
    window.addEventListener('focus', invalidate);
    window.addEventListener('pagehide', () => {
        away = true;
        suspend();
        clearInbox(stopped ? 'Your session has changed. Reload this page to continue.' : 'Checking your notifications…');
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        away = false;
        invalidate();
    });
    window.addEventListener('storage', event => {
        if (event.key === storageKey) {
            historyRevision = null;
            invalidate();
        }
    });

    if (root.dataset.notificationChanged === '1') {
        try {
            localStorage.setItem(storageKey, String(Date.now()));
        } catch {
            // Other tabs still refresh when focused or on their next poll.
        }
    }
    schedule();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeNotifications, { once: true });
} else {
    initializeNotifications();
}
