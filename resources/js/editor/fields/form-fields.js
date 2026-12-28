/**
 * The standard fields of a form section (<x-sections.form-fields>): a "Show" and a
 * "Required" box per field. A hidden field cannot be required, so its "Required" box is
 * cleared and disabled (its hidden 0 still posts). A warning shows while neither the phone
 * nor the email is required; the server refuses to save that (FormFieldsField).
 *
 * The boxes are ordinary inputs inside the section form, so their change events bubble to
 * the editor, which marks itself dirty and autosaves.
 */
export default () => ({
    noReplyChannel: false,
    host: null,

    init() {
        this.host = this.$el;
        this.host.querySelectorAll('[data-form-field]').forEach((row) => this.sync(row));
        this.check();
    },

    changed(event) {
        const row = event.target.closest('[data-form-field]');

        if (row) {
            this.sync(row);
        }

        this.check();
    },

    sync(row) {
        const shown = row.querySelector('[data-shown]');
        const required = row.querySelector('[data-required]');

        if (!shown || !required) {
            return;
        }

        required.disabled = !shown.checked;

        if (!shown.checked) {
            required.checked = false;
        }
    },

    isRequired(key) {
        const row = this.host.querySelector(`[data-form-field="${key}"]`);

        if (!row) {
            return null;
        }

        return row.dataset.locked === 'true' || Boolean(row.querySelector('[data-required]')?.checked);
    },

    check() {
        const channels = ['phone', 'email'].map((key) => this.isRequired(key)).filter((state) => state !== null);

        this.noReplyChannel = channels.length > 0 && !channels.includes(true);
    },
});
