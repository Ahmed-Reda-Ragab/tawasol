/**
 * The section editor (P1-07, P1-28, P1-30): websites/editor.blade.php.
 *
 * Every button in the page is a plain form that works without JavaScript. This
 * component enhances them with fetch, so the page does not reload:
 *
 *   - Saving the selected section (save): about 1.5 s after the last change
 *     (autosave part) and with the Save button. 422 errors show under their
 *     fields and on their tabs (field-errors part); a manual save focuses the first.
 *   - Leaving with unsaved changes asks first, in a modal (guard part).
 *   - Moving and hiding sections in the list (runListAction): the list is
 *     re-rendered by the server and swapped in, focus returns to the same
 *     button, and the change is announced through the aria-live region.
 *   - The preview iframe reloads after each save (one reload at a time, the
 *     newest wins) and scrolls to the section. Before a save, the edited section
 *     is drawn from the unsaved form and swapped into the frame (live-preview part).
 *   - The preview is drawn at phone, tablet or desktop width; the choice is kept
 *     in localStorage for the signed-in user.
 *   - After every save and list change, the header's Undo button and publish
 *     badge are swapped in from the server too ([data-editor-region]).
 *   - Ctrl/Cmd+Z outside text fields presses Undo (undo part); the message of the
 *     undo (or of any action that reloaded the page) is read out after the load.
 *
 * Adding, duplicating and deleting sections still submit normally, because
 * they change which section is selected.
 *
 * The component is built from parts, one per concern; each part is a factory
 * that receives the config and the shared dom helper (find elements through
 * it, not this.$el). Parts hook into each other through:
 *
 *   - save({ manual }): returns a Promise<boolean>.
 *   - markDirty() / dirty: set on any input or change inside the form.
 *   - the events section-saving, section-saved { section } and
 *     section-invalid { errors } dispatched on the form.
 *
 * Field widgets are separate Alpine components (resources/js/editor/fields),
 * registered by registerEditor(). They live inside the form, write normal inputs
 * (hidden ones too) and fire a bubbling change event when they change a value,
 * so save() posts the whole form as FormData and the editor marks itself dirty.
 */

import { autosavePart } from './editor/autosave';
import { fieldErrorsPart } from './editor/field-errors';
import sectionFields from './editor/fields/form';
import formFields from './editor/fields/form-fields';
import imagePicker from './editor/fields/image';
import imageLibrary from './editor/fields/library';
import repeaterField from './editor/fields/repeater';
import urlField from './editor/fields/url';
import { guardPart } from './editor/guard';
import { livePreviewPart } from './editor/live-preview';
import { createDom, sendForm, translate } from './editor/support';
import { undoPart } from './editor/undo';

/**
 * Saving the selected section's form.
 *
 * saveState: idle, dirty (changes not saved yet), saving, saved or failed. Every
 * change bumps editVersion, so a change made during a save keeps the form dirty.
 */
const savingPart = (dom) => ({
    saving: false,
    saveAgain: false,
    saveState: 'idle',
    dirty: false,
    editVersion: 0,
    currentSave: null,
    errors: [],

    sectionForm() {
        return dom.find('[data-editor-form]');
    },

    markDirty() {
        this.dirty = true;
        this.editVersion++;

        if (this.saveState !== 'saving') {
            this.saveState = 'dirty';
        }

        this.scheduleAutosave();
        this.scheduleLivePreview();
    },

    saveMessage() {
        return {
            dirty: this.messages.unsaved,
            saving: this.messages.saving,
            saved: this.messages.saved,
            failed: this.messages.notSaved,
        }[this.saveState] ?? '';
    },

    /**
     * One save at a time: a save asked for during another one runs right after it.
     */
    async save(options = {}) {
        if (this.saving) {
            await this.currentSave;

            return this.dirty ? this.save(options) : this.saveState === 'saved';
        }

        this.currentSave = this.sendSave(options);

        return this.currentSave;
    },

    async sendSave({ manual = false } = {}) {
        const form = this.sectionForm();

        if (!form) {
            return false;
        }

        this.cancelAutosave();
        const version = this.editVersion;
        this.saving = true;
        this.saveState = 'saving';
        this.errors = [];
        this.clearFieldErrors(form);
        form.dispatchEvent(new CustomEvent('section-saving', { bubbles: true }));

        try {
            const response = await sendForm(form);

            if (response.status === 422) {
                this.onInvalid(form, (await response.json()).errors ?? {}, manual);

                return false;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            this.onSaved(form, (await response.json()).data, version);

            return true;
        } catch {
            this.saveState = 'failed';
            this.errors = [this.messages.failed];

            return false;
        } finally {
            this.saving = false;

            if (this.saveAgain) {
                this.saveAgain = false;

                if (this.dirty) {
                    this.scheduleAutosave();
                }
            }
        }
    },

    onSaved(form, section, version) {
        this.dirty = this.editVersion !== version;
        this.saveState = this.dirty ? 'dirty' : 'saved';
        form.dispatchEvent(new CustomEvent('section-saved', { bubbles: true, detail: { section } }));
        this.reloadPreview();
        this.refreshList().catch(() => {});

        if (this.dirty) {
            this.scheduleAutosave();
        }
    },

    /**
     * Each message goes under its field; the rest are listed at the top of the form.
     */
    onInvalid(form, errors, manual) {
        this.saveState = 'failed';
        const { unplaced, first } = this.showFieldErrors(form, errors);
        this.errors = unplaced.slice(0, 5);
        form.dispatchEvent(new CustomEvent('section-invalid', { bubbles: true, detail: { errors } }));

        if (manual && first) {
            this.focusFieldError(first);
        }
    },
});

/**
 * Moving and hiding sections in the list without a page load.
 */
const listPart = (config, dom) => ({
    listUrl: config.listUrl,
    listBusy: false,
    announcement: '',

    async runListAction(event) {
        const form = event.target;
        const focusKey = (event.submitter ?? form.querySelector('button'))?.dataset.focusKey;

        if (this.listBusy) {
            return;
        }

        this.listBusy = true;

        try {
            const response = await sendForm(form);

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const { data } = await response.json();
            await this.refreshList();
            this.restoreFocus(focusKey, data.id);
            this.announceChange(form.dataset.listAction, data);
            this.reloadPreview();
        } catch {
            this.announce(this.messages.failed);
        } finally {
            this.listBusy = false;
        }
    },

    /**
     * Asks the server for the page again and swaps in its section list, so the
     * list has a single source of markup. Alpine initialises the new rows.
     */
    async refreshList() {
        const response = await fetch(this.listUrl, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const fresh = page.getElementById('editor-section-list');
        const current = dom.find('#editor-section-list');

        if (fresh && current) {
            current.innerHTML = fresh.innerHTML;
        }

        this.refreshRegions(page);
        await this.$nextTick();
    },

    /**
     * The header's Undo button and publish badge sit outside the component; they are
     * plain markup, so they are swapped in by id from the same page.
     */
    refreshRegions(page) {
        page.querySelectorAll('[data-editor-region][id]').forEach((fresh) => {
            const current = document.getElementById(fresh.id);

            if (current && current.innerHTML !== fresh.innerHTML) {
                current.innerHTML = fresh.innerHTML;
            }
        });
    },

    row(sectionId) {
        return dom.findAll('[data-section-row]').find((row) => row.dataset.sectionRow === sectionId) ?? null;
    },

    /**
     * Back to the same button of the same row; when it is now disabled (the row
     * reached an end), to the row's first button that still works.
     */
    restoreFocus(focusKey, sectionId) {
        const same = focusKey ? dom.find(`[data-focus-key="${focusKey}"]`) : null;
        const target = same && !same.disabled ? same : this.row(sectionId)?.querySelector('button:not([disabled]), a[href]');

        target?.focus();
    },

    announceChange(action, section) {
        const row = this.row(section.id);
        const rows = dom.findAll('[data-section-row]');
        const name = row?.dataset.name ?? '';

        if (action === 'move') {
            this.announce(translate(this.messages.moved, { section: name, position: rows.indexOf(row) + 1, total: rows.length }));
        } else if (action === 'visibility') {
            this.announce(translate(section.is_visible ? this.messages.shown : this.messages.hidden, { section: name }));
        }
    },

    /**
     * Cleared first, so the same words twice in a row are still read out.
     */
    announce(message) {
        this.announcement = '';
        setTimeout(() => {
            this.announcement = message;
        }, 50);
    },
});

/**
 * The width each device is drawn at; desktop also fills a panel wider than this.
 */
export const DEVICE_WIDTHS = { mobile: 375, tablet: 768, desktop: 1280 };

/**
 * The preview: language, device width, reload and scroll.
 */
const previewPart = (config, dom) => ({
    previewUrls: config.previewUrls,
    previewLanguage: config.language,
    deviceKey: config.deviceKey ?? 'tawasol.editor.device',
    device: 'mobile',
    box: { width: 0, height: 0 },
    previewLoading: false,
    previewQueued: false,
    previewTimeout: null,
    previewScrollPending: false,

    previewFrame() {
        return dom.find('[data-editor-preview]');
    },

    initPreview() {
        const box = dom.find('[data-editor-preview-box]');
        const frame = this.previewFrame();

        if (!box || !frame) {
            return;
        }

        const measure = () => {
            this.box = { width: box.clientWidth, height: box.clientHeight };

            if (this.previewScrollPending && box.clientWidth > 0) {
                this.previewScrollPending = false;
                this.$nextTick(() => requestAnimationFrame(() => this.scrollPreviewToSection()));
            }
        };

        measure();
        this.device = this.storedDevice() ?? (this.box.width >= DEVICE_WIDTHS.tablet ? 'desktop' : 'mobile');
        new ResizeObserver(measure).observe(box);

        if (frame.contentDocument?.readyState === 'complete' && frame.contentDocument.body?.childElementCount) {
            this.scrollPreviewToSection();
        }
    },

    /**
     * The page is drawn at the device's width and scaled down to fit the panel; desktop
     * takes the whole panel when the panel is wider than 1280 px.
     */
    frameStyle() {
        if (!this.box.width || !this.box.height) {
            return 'width: 100%; height: 100%;';
        }

        const deviceWidth = DEVICE_WIDTHS[this.device] ?? DEVICE_WIDTHS.mobile;
        const width = this.device === 'desktop' ? Math.max(deviceWidth, this.box.width) : deviceWidth;
        const scale = Math.min(1, this.box.width / width);

        return `width: ${width}px; height: ${this.box.height / scale}px; transform: scale(${scale});`;
    },

    setDevice(device) {
        if (!(device in DEVICE_WIDTHS)) {
            return;
        }

        this.device = device;

        try {
            window.localStorage.setItem(this.deviceKey, device);
        } catch {
            // Storage can be off (private mode): the choice lasts until the page closes.
        }
    },

    storedDevice() {
        try {
            const device = window.localStorage.getItem(this.deviceKey);

            return device in DEVICE_WIDTHS ? device : null;
        } catch {
            return null;
        }
    },

    setPreviewLanguage(code) {
        if (!(code in this.previewUrls) || code === this.previewLanguage) {
            return;
        }

        this.previewLanguage = code;
        this.previewQueued = false;
        this.startPreviewLoad();
        this.previewFrame()?.setAttribute('src', this.previewUrls[code]);
    },

    /**
     * Follows the language tab open in the form, so the preview shows the language being edited.
     */
    followContentLanguage() {
        this.$nextTick(() => {
            const tab = this.sectionForm()?.querySelector('[data-locale-tabs] [role="tab"][aria-selected="true"][data-tab]');

            if (tab) {
                this.setPreviewLanguage(tab.dataset.tab);
            }
        });
    },

    /**
     * At most one reload in flight: a reload asked for while one runs waits for it and
     * then runs once, so a burst of autosaves ends with the newest content and the
     * frame never flickers through every save.
     */
    reloadPreview() {
        const frame = this.previewFrame();

        if (!frame) {
            return;
        }

        if (this.previewLoading) {
            this.previewQueued = true;

            return;
        }

        this.startPreviewLoad();

        try {
            frame.contentWindow.location.reload();
        } catch {
            frame.setAttribute('src', this.previewUrls[this.previewLanguage]);
        }
    },

    /**
     * Marks a load as running. A load that never ends (a network error fires no load
     * event in some browsers) stops blocking reloads after a while.
     */
    startPreviewLoad() {
        this.cancelLivePreview();
        this.previewLoading = true;
        clearTimeout(this.previewTimeout);
        this.previewTimeout = setTimeout(() => this.onPreviewLoad(), 15000);
    },

    onPreviewLoad() {
        clearTimeout(this.previewTimeout);
        this.previewLoading = false;

        if (this.previewQueued) {
            this.previewQueued = false;
            this.reloadPreview();

            return;
        }

        this.scrollPreviewToSection();

        if (this.dirty) {
            this.scheduleLivePreview(0);
        }
    },

    /**
     * The renderer's anchor for a section: its type, then type-2, type-3… for later
     * visible sections of the same type. Used when the wrapper has no data-section-id.
     */
    anchorFor(sectionId) {
        const rows = dom.findAll('[data-section-row]');
        const row = rows.find((candidate) => candidate.dataset.sectionRow === sectionId);

        if (!row || row.dataset.visible !== '1') {
            return null;
        }

        const count = rows
            .slice(0, rows.indexOf(row) + 1)
            .filter((candidate) => candidate.dataset.type === row.dataset.type && candidate.dataset.visible === '1').length;

        return count === 1 ? row.dataset.type : `${row.dataset.type}-${count}`;
    },

    /**
     * Scrolls the preview's own window only (scrollIntoView would scroll the editor too).
     * A hidden preview (its panel closed on a phone) cannot scroll: the scroll waits
     * until the panel opens and the frame has a size again.
     */
    scrollPreviewToSection() {
        const frame = this.previewFrame();
        const doc = frame?.contentDocument;
        const win = frame?.contentWindow;

        if (!doc || !win || !this.sectionId) {
            return;
        }

        if (frame.getClientRects().length === 0) {
            this.previewScrollPending = true;

            return;
        }

        const anchor = this.anchorFor(this.sectionId);
        const target = doc.querySelector(`[data-section-id="${this.sectionId}"]`) ?? (anchor ? doc.getElementById(anchor) : null);

        if (!target) {
            return;
        }

        const margin = parseFloat(win.getComputedStyle(target).scrollMarginTop) || 0;
        win.scrollTo({ top: Math.max(0, target.getBoundingClientRect().top + win.scrollY - margin), behavior: 'instant' });
    },
});

/**
 * The add-section picker: a type, then one of its layouts.
 */
const pickerPart = (dom) => ({
    picker: { step: 'type', type: null, variant: null },

    openPicker() {
        this.picker = { step: 'type', type: null, variant: null };
        this.$dispatch('open-modal', 'add-section');
    },

    choosePickerType(type, firstVariant) {
        this.picker = { step: 'variant', type, variant: firstVariant };
        this.$nextTick(() => {
            dom.find('[data-picker-variants]:not([disabled]) input[type="radio"]:checked')?.focus();
        });
    },

    pickerBack() {
        const type = this.picker.type;
        this.picker = { step: 'type', type: null, variant: null };
        this.$nextTick(() => {
            dom.find(`[data-picker-type="${type}"]`)?.focus();
        });
    },
});

/**
 * @param {{
 *   sectionId: string|null,
 *   listUrl: string,
 *   previewUrls: Record<string, string>,
 *   livePreviewUrl?: string|null,
 *   deviceKey?: string,
 *   language: string,
 *   announcement?: string|null,
 *   autosaveDelay?: number,
 *   livePreviewDelay?: number,
 *   messages: Record<string, string>,
 * }} config
 */
export function sectionEditor(config) {
    const dom = createDom();

    return {
        sectionId: config.sectionId,
        messages: config.messages,

        ...savingPart(dom),
        ...autosavePart(config),
        ...fieldErrorsPart(dom),
        ...guardPart(dom),
        ...listPart(config, dom),
        ...previewPart(config, dom),
        ...livePreviewPart(config),
        ...pickerPart(dom),
        ...undoPart(),

        init() {
            dom.root = this.$el;
            this.initPreview();
            this.initGuard();
            this.initUndo();
            this.ignoreStrayDrops();

            if (config.announcement) {
                this.announce(config.announcement);
            }
        },

        /**
         * A file dropped beside a drop zone would open in the tab and lose the page.
         */
        ignoreStrayDrops() {
            ['dragover', 'drop'].forEach((type) => {
                window.addEventListener(type, (event) => {
                    if (event.dataTransfer?.types?.includes('Files')) {
                        event.preventDefault();
                    }
                });
            });
        },
    };
}

/**
 * Registers the editor and its field widgets with Alpine. A new field widget is a
 * component in resources/js/editor/fields, registered here, and used by its Blade
 * component in resources/views/components/sections.
 */
export function registerEditor(Alpine) {
    Alpine.data('sectionEditor', sectionEditor);
    Alpine.data('sectionFields', sectionFields);
    Alpine.data('imagePicker', imagePicker);
    Alpine.data('imageLibrary', imageLibrary);
    Alpine.data('repeaterField', repeaterField);
    Alpine.data('urlField', urlField);
    Alpine.data('formFields', formFields);
}
