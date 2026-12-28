/**
 * The section editor (P1-07): websites/editor.blade.php.
 *
 * Every button in the page is a plain form that works without JavaScript. This
 * component enhances the cheap ones with fetch, so the page does not reload:
 *
 *   - Saving the selected section (save): Save button today, autosave later.
 *   - Moving and hiding sections in the list (runListAction): the list is
 *     re-rendered by the server and swapped in, focus returns to the same
 *     button, and the change is announced through the aria-live region.
 *   - The preview iframe reloads after each change and scrolls to the section.
 *
 * Adding, duplicating and deleting sections still submit normally, because
 * they change which section is selected.
 *
 * The component is built from parts, one per concern; each part is a factory
 * that receives the config and the shared dom helper (find elements through
 * it, not this.$el). A later part (autosave, per-field errors, image and
 * gallery widgets) adds its own factory to the spread in sectionEditor() and
 * hooks in through:
 *
 *   - save(): returns a Promise<boolean>; autosave calls it after a pause.
 *   - markDirty() / dirty: set on any input or change inside the form.
 *   - the events section-saving, section-saved { section } and
 *     section-invalid { errors } dispatched on the form; per-field errors
 *     listen to section-invalid (errors keyed like "content.en.title").
 *   - field widgets are Blade components inside the form that write normal
 *     inputs (hidden ones too): save() posts the whole form as FormData.
 */

/**
 * The editor's root element, kept outside Alpine's reactive state. Inside a method,
 * this.$el is the element whose expression called it (a list form, a picker button),
 * not the component root, so lookups go through here instead.
 */
const createDom = () => ({
    root: document,

    find(selector) {
        return this.root.querySelector(selector);
    },

    findAll(selector) {
        return [...this.root.querySelectorAll(selector)];
    },
});

/**
 * POSTs a form (its _method field spoofs PUT or DELETE) and asks for JSON.
 */
function sendForm(form) {
    return fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
}

/**
 * Fills ":name" placeholders the way Laravel's __() does.
 */
function translate(line, replacements = {}) {
    return Object.entries(replacements).reduce(
        (text, [key, value]) => text.replaceAll(`:${key}`, String(value)),
        line ?? '',
    );
}

/**
 * Saving the selected section's form.
 */
const savingPart = (dom) => ({
    saving: false,
    saveState: 'idle',
    dirty: false,
    errors: [],

    sectionForm() {
        return dom.find('[data-editor-form]');
    },

    markDirty() {
        this.dirty = true;

        if (this.saveState === 'saved') {
            this.saveState = 'idle';
        }
    },

    saveMessage() {
        return {
            saving: this.messages.saving,
            saved: this.messages.saved,
            failed: this.messages.notSaved,
        }[this.saveState] ?? '';
    },

    async save() {
        const form = this.sectionForm();

        if (!form || this.saving) {
            return false;
        }

        this.saving = true;
        this.saveState = 'saving';
        this.errors = [];
        form.dispatchEvent(new CustomEvent('section-saving', { bubbles: true }));

        try {
            const response = await sendForm(form);

            if (response.status === 422) {
                this.onInvalid(form, (await response.json()).errors ?? {});

                return false;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            this.onSaved(form, (await response.json()).data);

            return true;
        } catch {
            this.saveState = 'failed';
            this.errors = [this.messages.failed];

            return false;
        } finally {
            this.saving = false;
        }
    },

    onSaved(form, section) {
        this.saveState = 'saved';
        this.dirty = false;
        form.dispatchEvent(new CustomEvent('section-saved', { bubbles: true, detail: { section } }));
        this.reloadPreview();
        this.refreshList().catch(() => {});
    },

    /**
     * A short summary for now; per-field messages listen to section-invalid.
     */
    onInvalid(form, errors) {
        this.saveState = 'failed';
        this.errors = Object.values(errors).flat().slice(0, 5);
        form.dispatchEvent(new CustomEvent('section-invalid', { bubbles: true, detail: { errors } }));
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

        await this.$nextTick();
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
 * The live preview: language, phone or desktop width, reload and scroll.
 */
const previewPart = (config, dom) => ({
    previewUrls: config.previewUrls,
    previewLanguage: config.language,
    device: 'mobile',
    box: { width: 0, height: 0 },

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
        };

        measure();
        this.device = this.box.width >= 768 ? 'desktop' : 'mobile';
        new ResizeObserver(measure).observe(box);

        if (frame.contentDocument?.readyState === 'complete' && frame.contentDocument.body?.childElementCount) {
            this.scrollPreviewToSection();
        }
    },

    /**
     * The page is drawn at phone (390 px) or desktop (1280 px) width and scaled down to fit the panel.
     */
    frameStyle() {
        if (!this.box.width || !this.box.height) {
            return 'width: 100%; height: 100%;';
        }

        const width = this.device === 'desktop' ? 1280 : 390;
        const scale = Math.min(1, this.box.width / width);

        return `width: ${width}px; height: ${this.box.height / scale}px; transform: scale(${scale});`;
    },

    setPreviewLanguage(code) {
        if (!(code in this.previewUrls) || code === this.previewLanguage) {
            return;
        }

        this.previewLanguage = code;
        this.previewFrame()?.setAttribute('src', this.previewUrls[code]);
    },

    /**
     * Follows the language tab open in the form, so the preview shows the language being edited.
     */
    followContentLanguage() {
        this.$nextTick(() => {
            const tab = this.sectionForm()?.querySelector('[role="tab"][aria-selected="true"][data-tab]');

            if (tab) {
                this.setPreviewLanguage(tab.dataset.tab);
            }
        });
    },

    reloadPreview() {
        const frame = this.previewFrame();

        try {
            frame?.contentWindow?.location.reload();
        } catch {
            frame?.setAttribute('src', this.previewUrls[this.previewLanguage]);
        }
    },

    onPreviewLoad() {
        this.scrollPreviewToSection();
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
     */
    scrollPreviewToSection() {
        const frame = this.previewFrame();
        const doc = frame?.contentDocument;
        const win = frame?.contentWindow;

        if (!doc || !win || !this.sectionId) {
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
 *   language: string,
 *   messages: Record<string, string>,
 * }} config
 */
export function sectionEditor(config) {
    const dom = createDom();

    return {
        sectionId: config.sectionId,
        messages: config.messages,

        ...savingPart(dom),
        ...listPart(config, dom),
        ...previewPart(config, dom),
        ...pickerPart(dom),

        init() {
            dom.root = this.$el;
            this.initPreview();
        },
    };
}
