/*
 * Admin app: registers the service worker that shows phone notifications, keeps the
 * number on the app icon in step with new requests, and drives the "Phone notifications" page.
 */

const workerMeta = document.querySelector('meta[name="admin-app-worker"]');

const worker = 'serviceWorker' in navigator && workerMeta
    ? navigator.serviceWorker.register(workerMeta.content, { scope: workerMeta.dataset.scope || '/admin' }).catch(() => null)
    : Promise.resolve(null);

function syncAppBadge() {
    const counter = document.querySelector('[data-admin-new-requests]');

    if (!counter || !('setAppBadge' in navigator)) {
        return;
    }

    const count = Number(counter.dataset.adminNewRequests) || 0;

    (count > 0 ? navigator.setAppBadge(count) : navigator.clearAppBadge()).catch(() => {});
}

document.addEventListener('DOMContentLoaded', syncAppBadge);
document.addEventListener('livewire:navigated', syncAppBadge);

const isAppleMobile = () => /iPad|iPhone|iPod/.test(navigator.userAgent)
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

const isInstalled = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

const pushSupported = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

function keyToBytes(base64Url) {
    const base64 = (base64Url + '='.repeat((4 - (base64Url.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');

    return Uint8Array.from(atob(base64), (char) => char.charCodeAt(0));
}

function sameKey(buffer, bytes) {
    if (!buffer) {
        return false;
    }

    const current = new Uint8Array(buffer);

    return current.length === bytes.length && current.every((value, index) => value === bytes[index]);
}

async function readyWorker() {
    const registration = await worker;

    if (!registration) {
        throw new Error('The notification service could not start. Reload the page and try again.');
    }

    return navigator.serviceWorker.ready;
}

/**
 * The browser's subscription for this device, made again if the site's keys have changed.
 */
async function currentSubscription(registration, applicationServerKey) {
    const subscription = await registration.pushManager.getSubscription();

    if (subscription && !sameKey(subscription.options?.applicationServerKey, applicationServerKey)) {
        await subscription.unsubscribe();

        return null;
    }

    return subscription;
}

function phoneNotifications({ publicKey }) {
    const applicationServerKey = keyToBytes(publicKey);

    return {
        // checking | install | unsupported | denied | off | on
        state: 'checking',
        busy: false,
        error: '',

        async init() {
            if (!pushSupported()) {
                this.state = isAppleMobile() && !isInstalled() ? 'install' : 'unsupported';

                return;
            }

            if (Notification.permission === 'denied') {
                this.state = 'denied';

                return;
            }

            try {
                const subscription = Notification.permission === 'granted'
                    ? await currentSubscription(await readyWorker(), applicationServerKey)
                    : null;

                if (subscription) {
                    // Saved again in case this device was removed from the list on another device.
                    await this.$wire.saveSubscription(subscription.toJSON(), true);
                }

                this.state = subscription ? 'on' : 'off';
            } catch {
                this.state = 'off';
            }
        },

        async enable() {
            this.busy = true;
            this.error = '';

            try {
                // Asked first, straight from the tap: iPhone only shows the question for a direct tap.
                const permission = await Notification.requestPermission();

                if (permission !== 'granted') {
                    this.state = permission === 'denied' ? 'denied' : 'off';

                    return;
                }

                const registration = await readyWorker();
                const subscription = await currentSubscription(registration, applicationServerKey)
                    ?? await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey });

                if (!(await this.$wire.saveSubscription(subscription.toJSON(), false))) {
                    await subscription.unsubscribe();

                    return;
                }

                this.state = 'on';
            } catch (error) {
                this.error = error?.message || String(error);
            } finally {
                this.busy = false;
            }
        },

        async disable() {
            this.busy = true;
            this.error = '';

            try {
                const subscription = await (await readyWorker()).pushManager.getSubscription();

                if (subscription) {
                    await this.$wire.removeSubscription(subscription.endpoint);
                    await subscription.unsubscribe();
                }

                this.state = 'off';
            } catch (error) {
                this.error = error?.message || String(error);
            } finally {
                this.busy = false;
            }
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('adminPhoneNotifications', phoneNotifications);
});
