/**
 * Live preview before saving (P2-01). While the owner edits the selected section, its
 * form is posted (as a save would post it, without _method) to the section's preview
 * endpoint about 400 ms after the last change; the server answers the section drawn from
 * that input, and the editor hands it to the preview frame by postMessage, which swaps
 * it in by section id (resources/js/site/preview.js). Nothing is saved: autosave and the
 * Save button still save, and the frame still reloads after a real save.
 *
 *   - One request at a time: a newer change aborts the request in flight.
 *   - A 422 (a field is not valid yet) leaves the preview as it was; the save shows the errors.
 *   - While the frame loads, nothing is sent: once loaded, a form with unsaved changes is
 *     sent again (onPreviewLoad), so a reload or a language switch keeps the unsaved edits.
 */
export const PREVIEW_MESSAGE = 'tawasol:section-preview';

export const livePreviewPart = (config) => ({
    livePreviewUrl: config.livePreviewUrl ?? null,
    livePreviewDelay: config.livePreviewDelay ?? 400,
    livePreviewTimer: null,
    livePreviewRequest: null,

    scheduleLivePreview(delay = this.livePreviewDelay) {
        if (!this.livePreviewUrl) {
            return;
        }

        clearTimeout(this.livePreviewTimer);
        this.livePreviewTimer = setTimeout(() => this.sendLivePreview(), delay);
    },

    cancelLivePreview() {
        clearTimeout(this.livePreviewTimer);
        this.livePreviewTimer = null;
        this.livePreviewRequest?.abort();
        this.livePreviewRequest = null;
    },

    async sendLivePreview() {
        this.livePreviewTimer = null;
        const form = this.sectionForm();
        const frame = this.previewFrame();

        if (!form || !frame || !this.livePreviewUrl || this.previewLoading) {
            return;
        }

        this.livePreviewRequest?.abort();
        const request = new AbortController();
        this.livePreviewRequest = request;

        const body = new FormData(form);
        body.delete('_method');
        body.set('lang', this.previewLanguage);

        try {
            const response = await fetch(this.livePreviewUrl, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: request.signal,
            });

            if (!response.ok) {
                return;
            }

            const { data } = await response.json();

            if (request === this.livePreviewRequest && !this.previewLoading && data?.locale === this.previewLanguage) {
                frame.contentWindow?.postMessage(
                    { type: PREVIEW_MESSAGE, sectionId: data.section_id, html: data.html },
                    window.location.origin,
                );
            }
        } catch {
            // Aborted by a newer change, or offline: the next change or save tries again.
        } finally {
            if (this.livePreviewRequest === request) {
                this.livePreviewRequest = null;
            }
        }
    },
});
