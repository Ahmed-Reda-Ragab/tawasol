/**
 * The image library modal (<x-sections.image-library>), shared by the image widgets of
 * a form. A widget opens it with the window event
 *   open-image-library { target, context, multiple }
 * and receives
 *   image-library-picked { target, context, images }
 * One image is picked with a click; with `multiple` the images are toggled and added
 * together. Deleting asks for confirmation inline (never window.confirm); an image the
 * website still shows is refused and the sections that show it are listed.
 */
import { deleteImage, fetchLibrary } from '../media';
import { translate } from '../support';

export default (config) => ({
    images: [],
    loading: false,
    failed: false,
    target: null,
    context: null,
    multiple: false,
    chosen: [],
    confirming: null,
    problems: {},
    announcement: '',
    host: null,

    /**
     * Keeps the dialog body: $root is looked up from the element that ran the method,
     * which may be a grid button that has just been replaced.
     */
    init() {
        this.host = this.$el;
    },

    open(detail) {
        this.target = detail.target;
        this.context = detail.context ?? null;
        this.multiple = Boolean(detail.multiple);
        this.chosen = [];
        this.confirming = null;
        this.problems = {};
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'image-library' }));
        this.load();
    },

    close() {
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'image-library' }));
    },

    async load() {
        this.loading = true;
        this.failed = false;

        try {
            this.images = await fetchLibrary(config);
        } catch {
            this.failed = true;
        } finally {
            this.loading = false;
        }
    },

    isChosen(image) {
        return this.chosen.some((candidate) => candidate.uuid === image.uuid);
    },

    chooseLabel(image) {
        return translate(config.messages.choose, { name: image.name });
    },

    deleteLabel(image) {
        return translate(config.messages.delete, { name: image.name });
    },

    chosenLabel() {
        return translate(config.messages.chosenCount, { count: this.chosen.length });
    },

    choose(image) {
        if (!this.multiple) {
            this.pick([image]);

            return;
        }

        this.chosen = this.isChosen(image)
            ? this.chosen.filter((candidate) => candidate.uuid !== image.uuid)
            : [...this.chosen, image];
    },

    addChosen() {
        if (this.chosen.length > 0) {
            this.pick(this.chosen);
        }
    },

    pick(images) {
        window.dispatchEvent(new CustomEvent('image-library-picked', {
            detail: { target: this.target, context: this.context, images: images.map((image) => ({ ...image })) },
        }));
        this.close();
    },

    askDelete(image) {
        this.confirming = image.uuid;
        delete this.problems[image.uuid];
        this.$nextTick(() => {
            [...this.host.querySelectorAll('[data-confirm-delete]')].find((button) => button.offsetParent !== null)?.focus();
        });
    },

    async destroy(image) {
        this.confirming = null;

        try {
            const result = await deleteImage(config, image.uuid);

            if (result.deleted) {
                this.images = this.images.filter((candidate) => candidate.uuid !== image.uuid);
                this.chosen = this.chosen.filter((candidate) => candidate.uuid !== image.uuid);
                this.announcement = translate(config.messages.deleted, { name: image.name });
                window.dispatchEvent(new CustomEvent('image-library-deleted', { detail: { uuid: image.uuid } }));

                return;
            }

            this.problems[image.uuid] = { message: result.message, places: result.usedIn.map((place) => this.placeName(place)) };
            this.announcement = result.message;
        } catch {
            this.problems[image.uuid] = { message: config.messages.deleteFailed, places: [] };
            this.announcement = config.messages.deleteFailed;
        }
    },

    /**
     * A section that shows the image: its name in the editor's list when it is there, else its type.
     */
    placeName(place) {
        const row = [...document.querySelectorAll('[data-section-row]')].find((candidate) => candidate.dataset.sectionRow === place.section_id);

        return row?.dataset.name ?? config.typeNames[place.type] ?? place.type;
    },
});
