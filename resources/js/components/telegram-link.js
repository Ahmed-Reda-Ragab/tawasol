/**
 * The one-time Telegram link on Settings → Notifications (P1-16, plan §8.4 step 7).
 *
 * While the link is valid, asks the server every few seconds whether a chat got
 * connected (a new connected_at), then reloads the page to show it. Stops when
 * the link expires or the component goes away.
 */
const POLL_INTERVAL_MS = 3000;

export default ({ statusUrl, connectedAt, expiresInSeconds }) => ({
    copied: false,
    waiting: true,
    timer: null,

    init() {
        const stopAt = Date.now() + expiresInSeconds * 1000;

        this.timer = setInterval(() => {
            if (Date.now() > stopAt) {
                this.stop();

                return;
            }

            this.check();
        }, POLL_INTERVAL_MS);
    },

    destroy() {
        this.stop();
    },

    async check() {
        try {
            const response = await fetch(statusUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                return;
            }

            const status = await response.json();

            if (status.connected && status.connected_at !== connectedAt) {
                this.stop();
                window.location.reload();
            }
        } catch {
            // A failed check is tried again on the next tick.
        }
    },

    stop() {
        clearInterval(this.timer);
        this.waiting = false;
    },

    copy(link) {
        navigator.clipboard.writeText(link).then(() => {
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        });
    },
});
