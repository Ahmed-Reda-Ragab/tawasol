/**
 * The feedback dialog of every dashboard page (P2-16, partials/app/feedback-dialog).
 *
 * Sends the form with fetch, so the page (and any unsaved work in it) stays open: a 201
 * shows the thank-you, a 422 shows the errors under the message, a 429 says to wait.
 * Without JavaScript the form posts normally. The page address is read again from the
 * address bar when the dialog opens, so a hash or a tab change is included.
 */
export default ({ failed, throttled }) => ({
    sending: false,
    sent: false,
    errors: {},

    init() {
        this.$refs.url.value = window.location.href;
    },

    error(key) {
        return (this.errors[key] ?? [])[0] ?? '';
    },

    again() {
        this.sent = false;
        this.$nextTick(() => this.$refs.form.querySelector('textarea')?.focus());
    },

    async submit() {
        if (this.sending) {
            return;
        }

        this.sending = true;
        this.errors = {};
        this.$refs.url.value = window.location.href;

        try {
            const response = await fetch(this.$refs.form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(this.$refs.form),
                credentials: 'same-origin',
            });

            if (response.status === 201) {
                this.$refs.form.reset();
                this.sent = true;

                return;
            }

            if (response.status === 422) {
                this.errors = (await response.json()).errors ?? {};

                return;
            }

            this.errors = { form: [response.status === 429 ? throttled : failed] };
        } catch {
            this.errors = { form: [failed] };
        } finally {
            this.sending = false;
        }
    },
});
