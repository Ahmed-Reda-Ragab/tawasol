/**
 * Autosave for the section editor (S5-19): the form is saved about 1.5 s after the
 * last change, through the same save() as the Save button. A change made while a save
 * is running is saved right after it.
 */
export const autosavePart = (config) => ({
    autosaveDelay: config.autosaveDelay ?? 1500,
    autosaveTimer: null,

    scheduleAutosave() {
        clearTimeout(this.autosaveTimer);
        this.autosaveTimer = setTimeout(() => this.autosave(), this.autosaveDelay);
    },

    cancelAutosave() {
        clearTimeout(this.autosaveTimer);
        this.autosaveTimer = null;
    },

    async autosave() {
        this.autosaveTimer = null;

        if (!this.dirty) {
            return;
        }

        if (this.saving) {
            this.saveAgain = true;

            return;
        }

        await this.save();
    },
});
