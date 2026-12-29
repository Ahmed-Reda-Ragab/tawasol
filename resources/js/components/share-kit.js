/**
 * The share kit (P2-13): copies the website address or a ready message and says so in a
 * polite live region (the toast), and keeps the WhatsApp and Telegram links in step with a
 * message while the owner edits it. Without JavaScript the links keep the ready text and
 * the address stays selectable in its field.
 */
const TOAST_MS = 2500;

export default ({ failed }) => ({
    toast: '',
    timer: null,

    async copy(text, done) {
        try {
            await navigator.clipboard.writeText(text);
            this.say(done);
        } catch {
            this.say(failed);
        }
    },

    say(message) {
        clearTimeout(this.timer);
        this.toast = '';
        this.$nextTick(() => {
            this.toast = message;
        });
        this.timer = setTimeout(() => {
            this.toast = '';
        }, TOAST_MS);
    },

    whatsapp(text) {
        return `https://wa.me/?text=${encodeURIComponent(text)}`;
    },

    telegram(url, text) {
        const intro = text.replace(url, '').trim();

        return `https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(intro)}`;
    },

    destroy() {
        clearTimeout(this.timer);
    },
});
