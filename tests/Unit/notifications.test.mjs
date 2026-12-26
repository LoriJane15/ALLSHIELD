import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../../resources/js/notifications.js', import.meta.url), 'utf8');

function eventTarget() {
    const listeners = new Map();
    return {
        listeners,
        addEventListener(name, listener) {
            const registered = listeners.get(name) ?? [];
            registered.push(listener);
            listeners.set(name, registered);
        },
        emit(name, event = {}) {
            for (const listener of listeners.get(name) ?? []) listener(event);
        },
    };
}

function inbox({ withHistory = false, notificationChanged = false } = {}) {
    const timers = new Map();
    const requests = [];
    const signals = [];
    let clock = 0;
    let timerId = 0;
    const trigger = {
        ...eventTarget(),
        badge: { setAttribute() {}, remove() { trigger.badge = null; } },
        expanded: 'false',
        querySelector() { return this.badge; },
        append(badge) { this.badge = badge; },
        setAttribute(_, value) { this.expanded = value; },
        getAttribute() { return this.expanded; },
    };
    const menu = {
        innerHTML: 'Original notification',
        classList: { toggle() {} },
        contains: () => false,
        querySelector() {},
        replaceChildren() { this.innerHTML = ''; },
    };
    const root = {
        dataset: {
            snapshotUrl: '/notifications/snapshot', notificationOwner: '42', notificationRevision: 'one',
            notificationChanged: notificationChanged ? '1' : '0',
        },
        querySelector: selector => selector === '[data-notification-menu]' ? menu : trigger,
    };
    let history = withHistory ? historyNode('Original history') : null;
    function historyNode(text) {
        return {
            text,
            contains: () => false,
            replaceChildren(message) { this.text = message; },
            replaceWith(fragment) { history = fragment; },
        };
    }
    const document = {
        ...eventTarget(),
        readyState: 'complete',
        hidden: false,
        querySelector: selector => selector === '[data-notification-inbox]' ? root : history,
        createElement: () => ({ dataset: {}, remove() { trigger.badge = null; }, setAttribute() {} }),
    };
    const window = { ...eventTarget(), location: { href: '/notifications?filter=read&search=review&page=2' } };
    const navigator = { onLine: true };
    const context = {
        document, window, navigator, AbortController,
        localStorage: { setItem: (...args) => signals.push(args) },
        DOMParser: class {
            parseFromString(html) {
                return { querySelector: () => historyNode(html) };
            }
        },
        setTimeout(callback, delay) {
            timers.set(++timerId, { callback, due: clock + delay });
            return timerId;
        },
        clearTimeout(id) { timers.delete(id); },
        fetch(url, options) {
            return new Promise((resolve, reject) => {
                const abort = () => reject(options.signal.reason);
                options.signal.addEventListener('abort', abort, { once: true });
                requests.push({
                    url, options,
                    reply({ status = 200, redirected = false, unread = 1, revision = 'one', html = 'Fresh notification' } = {}) {
                        options.signal.removeEventListener('abort', abort);
                        resolve({
                            status, redirected, ok: status === 200,
                            json: async () => ({ unread, revision, menu: html }),
                            text: async () => html,
                        });
                    },
                });
            });
        },
    };
    const start = () => runInNewContext('{\n' + source.replace('export function', 'function') + '\n}', context);
    start();

    return {
        root, menu, trigger, window, document, navigator, requests, signals, start,
        get history() { return history; },
        flush: () => new Promise(resolve => setImmediate(resolve)),
        advance(milliseconds) {
            clock += milliseconds;
            for (const [id, { callback, due }] of [...timers]) {
                if (due <= clock && timers.delete(id)) callback();
            }
        },
        pending: () => timers.size,
    };
}

test('one polling loop responds to focus, dropdown opening, reconnection, and owner-specific tab changes', async () => {
    const h = inbox({ notificationChanged: true });
    h.start();
    assert.equal(h.signals.length, 1);
    assert.equal(h.signals[0][0], 'allshield:notifications:42');
    assert.equal(h.window.listeners.get('focus').length, 1);
    assert.equal(h.window.listeners.get('pagehide').length, 1);
    assert.equal(h.trigger.listeners.get('click').length, 1);
    assert.equal(h.pending(), 1);
    h.advance(44_999);
    assert.equal(h.requests.length, 0);
    h.advance(1);
    h.requests[0].reply({ unread: 103 });
    await h.flush();
    assert.equal(h.trigger.badge.textContent, '99+');
    assert.equal(h.pending(), 1);

    for (const refresh of [
        () => h.window.emit('focus'),
        () => h.trigger.emit('click', { preventDefault() {} }),
        () => h.window.emit('online'),
        () => h.window.emit('storage', { key: 'allshield:notifications:42' }),
    ]) {
        const before = h.requests.length;
        refresh();
        h.advance(0);
        assert.equal(h.requests.length, before + 1);
        h.requests.at(-1).reply({ unread: 0 });
        await h.flush();
        assert.equal(h.pending(), 1);
    }
    assert.equal(h.trigger.badge, null);
    h.window.emit('storage', { key: 'allshield:notifications:77' });
    h.advance(0);
    assert.equal(h.requests.length, 5);
});

test('a stalled request aborts and the 45-second refresh recovers without clearing the last valid inbox', async () => {
    const h = inbox();
    h.window.emit('focus');
    h.advance(0);
    const stalled = h.requests[0];
    h.advance(9_999);
    assert.equal(stalled.options.signal.aborted, false);
    h.advance(1);
    await h.flush();
    assert.equal(stalled.options.signal.aborted, true);
    assert.equal(h.menu.innerHTML, 'Original notification');
    assert.equal(h.pending(), 1);
    h.advance(45_000);
    h.requests[1].reply({ html: 'Recovered' });
    await h.flush();
    assert.equal(h.menu.innerHTML, 'Recovered');
});

test('hidden and offline pages suspend refresh and stale responses cannot replace a newer inbox', async () => {
    const h = inbox();
    h.window.emit('focus');
    h.advance(0);
    h.window.emit('focus');
    h.advance(0);
    assert.equal(h.requests.length, 1);
    h.requests[0].reply({ html: 'Stale' });
    await h.flush();
    assert.equal(h.menu.innerHTML, 'Original notification');
    h.advance(0);
    h.document.hidden = true;
    h.document.emit('visibilitychange');
    await h.flush();
    assert.equal(h.requests[1].options.signal.aborted, true);
    assert.equal(h.pending(), 0);
    h.document.hidden = false;
    h.document.emit('visibilitychange');
    h.navigator.onLine = false;
    h.window.emit('offline');
    h.advance(45_000);
    assert.equal(h.requests.length, 2);
    h.navigator.onLine = true;
    h.window.emit('online');
    h.advance(0);
    h.requests[2].reply({ html: 'Current' });
    await h.flush();
    assert.equal(h.menu.innerHTML, 'Current');
});

test('history restoration clears previews and preserves the History URL while revalidating', async () => {
    const h = inbox({ withHistory: true });
    h.window.emit('focus');
    h.advance(0);
    h.window.emit('pagehide');
    await h.flush();
    assert.equal(h.requests[0].options.signal.aborted, true);
    assert.equal(h.root.hidden, true);
    assert.equal(h.trigger.badge, null);
    assert.equal(h.menu.innerHTML, '');
    assert.doesNotMatch(h.history.text, /Original/);
    h.window.emit('pageshow', { persisted: false });
    h.advance(0);
    assert.equal(h.requests.length, 1);

    h.window.emit('pageshow', { persisted: true });
    h.advance(0);
    assert.equal(h.root.hidden, true);
    h.requests[1].reply();
    await h.flush();
    assert.equal(h.requests[2].url, h.window.location.href);
    assert.equal(h.requests[2].options.headers['X-Notification-History'], '1');
    assert.equal(h.requests[2].options.headers['X-Notification-Owner'], '42');
    h.requests[2].reply({ html: 'Fresh filtered history' });
    await h.flush();
    assert.equal(h.history.text, 'Fresh filtered history');
    assert.equal(h.root.hidden, false);
    assert.equal(h.pending(), 1);
});

for (const status of [401, 403, 409, 419]) {
    test('authentication response ' + status + ' clears both views and stops refresh', async () => {
        const h = inbox({ withHistory: true });
        h.window.emit('focus');
        h.advance(0);
        h.requests[0].reply({ status });
        await h.flush();
        assert.equal(h.root.hidden, true);
        assert.equal(h.trigger.badge, null);
        assert.equal(h.menu.innerHTML, '');
        assert.match(h.history.text, /session has changed/);
        h.window.emit('focus');
        h.advance(90_000);
        assert.equal(h.requests.length, 1);
        assert.equal(h.pending(), 0);
    });
}
