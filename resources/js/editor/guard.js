/**
 * The unsaved-changes guard of the section editor (S5-19).
 *
 * While a change is not saved yet (or a save is running), leaving the page asks first:
 * closing the tab or reloading gets the browser's own prompt (beforeunload); a link
 * (another section in the list, the breadcrumbs) or a form that loads another page
 * (add, duplicate, delete) opens the "unsaved-changes" modal instead of window.confirm:
 * save and continue, leave without saving, or keep editing.
 */
export const guardPart = () => ({
    leaving: false,
    pendingNavigation: null,

    initGuard() {
        window.addEventListener('beforeunload', (event) => {
            if (this.hasUnsavedChanges()) {
                event.preventDefault();
                event.returnValue = '';
            }
        });

        document.addEventListener('click', (event) => this.guardLink(event), true);
        document.addEventListener('submit', (event) => this.guardSubmit(event), true);
    },

    hasUnsavedChanges() {
        return !this.leaving && (this.dirty || this.saving);
    },

    guardLink(event) {
        const link = event.target.closest?.('a[href]');

        if (!link || event.defaultPrevented || !this.hasUnsavedChanges()) {
            return;
        }

        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }

        const url = new URL(link.href, window.location.href);

        if (url.hash && url.pathname === window.location.pathname && url.search === window.location.search) {
            return;
        }

        event.preventDefault();
        this.askToLeave(() => window.location.assign(link.href));
    },

    guardSubmit(event) {
        const form = event.target;

        if (!this.hasUnsavedChanges() || form.matches('[data-editor-form], [data-list-action]') || form.method === 'dialog') {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        const submitter = event.submitter;
        this.askToLeave(() => form.requestSubmit(submitter?.form === form ? submitter : undefined));
    },

    askToLeave(proceed) {
        this.pendingNavigation = proceed;
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'unsaved-changes' }));
    },

    async guardSave() {
        const saved = await this.save({ manual: true });

        if (saved && !this.dirty) {
            this.proceed();
        } else {
            this.guardStay();
        }
    },

    guardDiscard() {
        this.proceed();
    },

    guardStay() {
        this.pendingNavigation = null;
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'unsaved-changes' }));
    },

    proceed() {
        const go = this.pendingNavigation;
        this.pendingNavigation = null;
        this.leaving = true;
        this.cancelAutosave();
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'unsaved-changes' }));
        go?.();
    },
});
