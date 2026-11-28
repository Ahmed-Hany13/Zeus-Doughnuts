import './bootstrap';

import Alpine from 'alpinejs';

Alpine.data('emailVerificationPoller', (statusUrl) => ({
    checking: false,
    timedOut: false,
    verified: false,
    timerId: null,
    channel: null,
    startedAt: Date.now(),
    maxDurationMs: 30 * 60 * 1000,
    intervalMs: 4000,
    onVisibilityChange: null,
    onStorage: null,

    init() {
        this.onVisibilityChange = () => {
            if (document.hidden) {
                this.stopPolling();
            } else if (! this.timedOut && ! this.verified) {
                this.checkStatus();
                this.startPolling();
            }
        };

        document.addEventListener('visibilitychange', this.onVisibilityChange);

        if ('BroadcastChannel' in window) {
            try {
                this.channel = new BroadcastChannel('zeus-email-verification');
                this.channel.onmessage = (event) => {
                    if (event?.data?.type === 'verified' && ! this.verified) {
                        this.checkStatus();
                    }
                };
            } catch (_) {
                this.channel = null;
            }
        }

        this.onStorage = (event) => {
            if (event.key === 'zeus_email_verified' && ! this.verified) {
                this.checkStatus();
            }
        };
        window.addEventListener('storage', this.onStorage);

        if (! document.hidden) {
            this.startPolling();
        }
    },

    destroy() {
        this.stopPolling();

        if (this.onVisibilityChange) {
            document.removeEventListener('visibilitychange', this.onVisibilityChange);
        }

        if (this.onStorage) {
            window.removeEventListener('storage', this.onStorage);
        }

        if (this.channel) {
            this.channel.close();
            this.channel = null;
        }
    },

    startPolling() {
        if (this.timerId || this.timedOut || this.verified) {
            return;
        }

        this.timerId = setInterval(() => {
            this.checkStatus();
        }, this.intervalMs);
    },

    stopPolling() {
        if (this.timerId) {
            clearInterval(this.timerId);
            this.timerId = null;
        }
    },

    async checkStatus() {
        if (this.checking || this.verified || this.timedOut || document.hidden) {
            return;
        }

        if (Date.now() - this.startedAt >= this.maxDurationMs) {
            this.timedOut = true;
            this.stopPolling();
            return;
        }

        this.checking = true;

        try {
            const response = await fetch(statusUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (response.ok) {
                const data = await response.json();

                if (data && data.verified && typeof data.redirect === 'string' && data.redirect.startsWith('/')) {
                    this.verified = true;
                    this.stopPolling();
                    window.location.assign(data.redirect);
                    return;
                }
            }
        } catch (_) {
            // Retry silently on the next tick.
        } finally {
            this.checking = false;
        }
    },
}));

Alpine.data('emailVerifiedNotifier', () => ({
    init() {
        if ('BroadcastChannel' in window) {
            try {
                const channel = new BroadcastChannel('zeus-email-verification');
                channel.postMessage({ type: 'verified' });
                channel.close();
            } catch (_) {
                // Ignore BroadcastChannel errors.
            }
        }

        try {
            localStorage.setItem('zeus_email_verified', String(Date.now()));
        } catch (_) {
            // Ignore storage errors.
        }
    },
}));

window.Alpine = Alpine;

Alpine.start();
