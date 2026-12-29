/**
 * The receiving end of the editor's live preview (P2-01, resources/js/editor/live-preview.js).
 *
 * Only the owner's embedded draft preview listens: sites/page prints data-editor-frame on
 * <html> there and nowhere else, so a public page never accepts markup from a message.
 * A message is taken only from the parent window, from this same origin, and only
 * replaces the section that carries the same data-section-id. Alpine starts the new
 * markup by itself (it watches the page for added elements).
 */
const MESSAGE = 'tawasol:section-preview';

export function listenForEditorPreview() {
    if (!document.documentElement.hasAttribute('data-editor-frame') || window.parent === window) {
        return;
    }

    window.addEventListener('message', (event) => {
        if (event.source !== window.parent || event.origin !== window.location.origin) {
            return;
        }

        const { type, sectionId, html } = event.data ?? {};

        if (type !== MESSAGE || typeof sectionId !== 'string' || typeof html !== 'string') {
            return;
        }

        const selector = `[data-section-id="${CSS.escape(sectionId)}"]`;
        const current = document.querySelector(selector);

        if (!current) {
            return;
        }

        const template = document.createElement('template');
        template.innerHTML = html;
        const fresh = template.content.querySelector(selector);

        if (fresh) {
            current.replaceWith(fresh);
        }
    });
}
