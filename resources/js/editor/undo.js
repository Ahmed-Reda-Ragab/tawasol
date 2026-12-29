/**
 * Ctrl+Z (Cmd+Z on a Mac) in the section editor (P2-01): presses the header's Undo
 * button (websites/editor/undo), a plain form, so the unsaved-changes guard still asks
 * first. Inside a text field the browser's own undo of typing wins, and nothing happens
 * while a dialog is open or when there is nothing to undo. The key is matched by its
 * position too (KeyZ), so it also works with an Arabic keyboard layout.
 */
const TEXT_INPUTS = 'textarea, select, input:not([type="checkbox"], [type="radio"], [type="button"], [type="submit"], [type="reset"], [type="file"], [type="range"], [type="color"], [type="image"])';

export function isTextEntry(element) {
    return element instanceof Element && (element.isContentEditable || element.matches(TEXT_INPUTS));
}

export const undoPart = () => ({
    initUndo() {
        window.addEventListener('keydown', (event) => this.onUndoKey(event));
    },

    onUndoKey(event) {
        const isZ = event.code === 'KeyZ' || event.key?.toLowerCase() === 'z';

        if (!isZ || !(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey || event.repeat) {
            return;
        }

        if (isTextEntry(event.target) || document.querySelector('dialog[open]')) {
            return;
        }

        const form = document.getElementById('editor-undo-form');
        const button = form?.querySelector('[data-editor-undo]');

        if (!form || !button || button.disabled) {
            return;
        }

        event.preventDefault();
        form.requestSubmit(button);
    },
});
