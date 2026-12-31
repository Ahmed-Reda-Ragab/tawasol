/**
 * A list field (<x-sections.repeater>): repeater items and gallery images as cards.
 *
 * Each item is { id, shared: {key: value}, translated: {lang: {key: value}}, thumbs }
 * plus its interface state. Items keep their id for good (ids.js), and it is posted in
 * every language, so the server matches each item's translations by id after a reorder.
 *
 * Shared parts post once, under the first language; translated parts post under their
 * language. Names follow the item's position: content[lang][key][index][part].
 */
import { ulid } from '../ids';
import { droppedFiles, imageProblem, uploadImage } from '../media';
import { notifyChange, translate } from '../support';
import { isAllowedUrl } from './url';

let lists = 0;

const withState = (item) => ({
    thumbs: {},
    ...item,
    open: true,
    busy: {},
    progress: {},
    errors: {},
});

export default (config) => ({
    items: config.items.map(withState),
    uploads: [],
    uploading: false,
    dragging: false,
    announcement: '',
    fileTarget: null,
    target: `list-${config.key}-${++lists}`,
    host: null,

    /**
     * Keeps the list element: $root is looked up from the element that ran the method,
     * which may be a row button the list has just removed.
     */
    init() {
        this.host = this.$el;
    },

    get full() {
        return this.items.length + this.uploads.filter((upload) => upload.status !== 'failed').length >= config.max;
    },

    name(lang, index, part) {
        return `${config.prefix}[${lang}][${config.key}][${index}][${part}]`;
    },

    fieldKey(lang, index, part) {
        return `${config.prefix}.${lang}.${config.key}.${index}.${part}`;
    },

    inputId(lang, index, part) {
        return `${config.prefix}-${lang}-${config.key}-${index}-${part}`;
    },

    bodyId(item) {
        return `${config.prefix}-${config.key}-${item.id}`;
    },

    translationKey(item, part) {
        return `${config.key}.${item.id}.${part}`;
    },

    urlAllowed(value) {
        return isAllowedUrl(value);
    },

    label(message, index) {
        return translate(config.messages[message], { position: index + 1 });
    },

    itemLabel(index) {
        return this.label('item', index);
    },

    countLabel() {
        return translate(config.messages.count, { count: this.items.length, max: config.max });
    },

    /**
     * A short reminder of the item in its header, from its first translated text in the first language.
     */
    summary(item) {
        return config.summaryKey ? String(item.translated?.[config.first]?.[config.summaryKey] ?? '') : '';
    },

    /**
     * The answers a custom question may wait for (S26): those of the choice and yes/no
     * questions before it, each as "{question id}:{option value}" with a sentence that names
     * both (`sentence`, with :question and :answer). `locked` (a plan without conditions)
     * leaves only the one already chosen.
     */
    conditionAnswers(index, yesNo, sentence, locked) {
        const chosen = this.items[index]?.shared.show_when;

        return this.items
            .slice(0, index)
            .flatMap((item, position) => {
                const texts = item.translated[config.first] ?? {};
                const lines = String(texts.options ?? '').split(/\r?\n/).map((line) => line.trim()).filter(Boolean);
                const options = {
                    choice: lines.map((label, line) => [line + 1, label]),
                    multi_choice: lines.map((label, line) => [line + 1, label]),
                    yes_no: Object.entries(yesNo),
                }[item.shared.type] ?? [];
                const question = String(texts.label ?? '').trim() || this.itemLabel(position);

                return options.map(([value, answer]) => ({ value: `${item.id}:${value}`, label: translate(sentence, { question, answer }) }));
            })
            .filter((answer) => !locked || answer.value === chosen);
    },

    itemImageAlt(item) {
        return String(item.translated?.[config.first]?.alt ?? '');
    },

    newItem(shared = {}, thumbs = {}) {
        return withState({
            id: ulid(),
            shared: { ...structuredClone(config.blank.shared), ...shared },
            translated: structuredClone(config.blank.translated),
            thumbs,
        });
    },

    add() {
        if (this.full) {
            this.announce(translate(config.messages.full, { max: config.max }));

            return;
        }

        const item = this.newItem();
        this.items.push(item);
        this.announce(this.label('added', this.items.length - 1));
        this.changed(() => this.focusItem(item.id));
    },

    /**
     * Whether a ready-made form (S28) fits in the list and is not in it already.
     */
    canAddReadyForm(key) {
        const questions = config.readyForms.find((form) => form.key === key)?.items ?? [];
        const labels = this.items.map((item) => item.translated[config.first]?.label);

        return this.items.length + questions.length <= config.max
            && !questions.every((question) => labels.includes(question.translated[config.first].label));
    },

    /**
     * Adds a ready-made form's questions to the end of the list, closed, and moves to the first one.
     */
    addReadyForm(key) {
        if (!this.canAddReadyForm(key)) {
            return;
        }

        const form = config.readyForms.find((candidate) => candidate.key === key);
        const added = form.items.map((question) => {
            const item = this.newItem(question.shared);

            Object.entries(question.translated).forEach(([lang, words]) => Object.assign(item.translated[lang], words));
            item.open = false;

            return item;
        });

        this.items.push(...added);
        this.announce(translate(config.messages.readyAdded, { count: added.length, name: form.label }));
        this.changed(() => this.focusAction(added[0].id, 'toggle'));
    },

    remove(index) {
        const [removed] = this.items.splice(index, 1);
        this.announce(this.label('removed', index));
        const next = this.items[Math.min(index, this.items.length - 1)];
        this.changed(() => {
            if (next) {
                this.focusAction(next.id, 'remove');
            } else {
                this.host.querySelector('[data-field-focus]')?.focus();
            }
        });

        return removed;
    },

    move(index, step) {
        const to = index + step;

        if (to < 0 || to >= this.items.length) {
            return;
        }

        const [item] = this.items.splice(index, 1);
        this.items.splice(to, 0, item);
        this.announce(translate(config.messages.moved, { position: to + 1, total: this.items.length }));
        this.changed(() => this.focusAction(item.id, step < 0 ? 'up' : 'down', step < 0 ? 'down' : 'up'));
    },

    /**
     * Focuses the row's button for `action`, else `fallback` (moving an item to an end
     * disables its button), else its first enabled one.
     */
    focusAction(id, action, fallback = null) {
        const row = this.row(id);
        const enabled = (name) => {
            const button = name ? row?.querySelector(`[data-item-action="${name}"]`) : null;

            return button && !button.disabled ? button : null;
        };

        (enabled(action) ?? enabled(fallback) ?? row?.querySelector('[data-item-action]:not([disabled])'))?.focus();
    },

    focusItem(id) {
        const control = [...(this.row(id)?.querySelectorAll('input:not([type="hidden"]):not(.sr-only), textarea, select') ?? [])]
            .find((element) => element.offsetParent !== null);
        control?.focus();
    },

    row(id) {
        return [...this.host.querySelectorAll('[data-item]')].find((row) => row.dataset.item === id) ?? null;
    },

    /**
     * Reports the change to the form once the list is drawn again, then runs `after`.
     */
    changed(after = () => {}) {
        this.$nextTick(() => {
            notifyChange(this.host);
            after();
        });
    },

    announce(message) {
        this.announcement = '';
        setTimeout(() => {
            this.announcement = message;
        }, 50);
    },

    openLibrary(context) {
        window.dispatchEvent(new CustomEvent('open-image-library', {
            detail: { target: this.target, context, multiple: context === null },
        }));
    },

    onPicked(detail) {
        if (detail.target !== this.target) {
            return;
        }

        if (detail.context === null) {
            detail.images.forEach((image) => this.appendImage(image));
            this.changed();

            return;
        }

        const item = this.items.find((candidate) => candidate.id === detail.context.item);
        const [image] = detail.images;

        if (item && image) {
            this.setItemImage(item, detail.context.field, image);
        }
    },

    onDeleted(detail) {
        this.items.forEach((item) => {
            config.imageKeys.forEach((part) => {
                if (item.shared[part] === detail.uuid) {
                    this.setItemImage(item, part, null);
                }
            });
        });
    },

    appendImage(image) {
        if (this.items.length >= config.max) {
            this.announce(translate(config.messages.full, { max: config.max }));

            return false;
        }

        const part = config.imageKeys[0];
        this.items.push(this.newItem({ [part]: image.uuid }, { [part]: image.thumb_url }));

        return true;
    },

    setItemImage(item, part, image) {
        item.shared[part] = image?.uuid ?? null;
        item.thumbs[part] = image?.thumb_url ?? null;
        item.errors[part] = '';
        this.changed();
    },

    clearItemImage(item, part) {
        this.setItemImage(item, part, null);
    },

    chooseItemFile(item, part) {
        this.fileTarget = { id: item.id, part };
        this.$refs.itemFile?.click();
    },

    async pickItemFile(event) {
        const [file] = event.target.files ?? [];
        event.target.value = '';
        const item = this.items.find((candidate) => candidate.id === this.fileTarget?.id);
        const part = this.fileTarget?.part;

        if (!file || !item || !part) {
            return;
        }

        item.errors[part] = imageProblem(file, config.media) ?? '';

        if (item.errors[part]) {
            this.announce(item.errors[part]);

            return;
        }

        item.busy[part] = true;
        item.progress[part] = 0;

        try {
            const image = await uploadImage(config.media, file, (progress) => {
                item.progress[part] = progress;
            });
            this.setItemImage(item, part, image);
            this.announce(translate(config.media.messages.uploaded, { name: image.name }));
        } catch (problem) {
            item.errors[part] = problem.message;
            this.announce(problem.message);
        } finally {
            item.busy[part] = false;
        }
    },

    pickFiles(event) {
        const files = [...(event.target.files ?? [])];
        event.target.value = '';
        this.queueUploads(files);
    },

    drop(event) {
        this.dragging = false;
        this.queueUploads(droppedFiles(event));
    },

    /**
     * Bulk upload: every file gets a row with its status; they go one after another.
     */
    queueUploads(files) {
        files.forEach((file) => {
            const problem = this.full ? translate(config.messages.full, { max: config.max }) : imageProblem(file, config.media);

            this.uploads.push({
                uid: ulid(),
                file,
                name: file.name,
                status: problem ? 'failed' : 'queued',
                progress: 0,
                error: problem ?? '',
            });
        });

        this.runUploads();
    },

    async runUploads() {
        if (this.uploading) {
            return;
        }

        this.uploading = true;

        try {
            let upload = this.uploads.find((candidate) => candidate.status === 'queued');

            while (upload) {
                upload.status = 'uploading';

                try {
                    const image = await uploadImage(config.media, upload.file, (progress) => {
                        upload.progress = progress;
                    });
                    this.uploads.splice(this.uploads.indexOf(upload), 1);
                    this.appendImage(image);
                    this.announce(translate(config.media.messages.uploaded, { name: image.name }));
                    this.changed();
                } catch (problem) {
                    upload.status = 'failed';
                    upload.error = problem.message;
                    this.announce(problem.message);
                }

                upload = this.uploads.find((candidate) => candidate.status === 'queued');
            }
        } finally {
            this.uploading = false;
        }
    },

    uploadLabel(upload) {
        if (upload.status === 'queued') {
            return translate(config.messages.queued, { name: upload.name });
        }

        if (upload.status === 'uploading') {
            return translate(config.messages.uploading, { name: upload.name, progress: upload.progress });
        }

        return upload.name;
    },

    dismissUpload(upload) {
        this.uploads.splice(this.uploads.indexOf(upload), 1);
    },
});
