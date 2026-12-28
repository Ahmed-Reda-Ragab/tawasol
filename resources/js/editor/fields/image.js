/**
 * An image field (<x-sections.image-picker>): upload by drag and drop or the file
 * picker, choose from the library, replace and remove. The uuid lives in a hidden
 * input with the field's name; every change is announced and reported to the form.
 */
import { droppedFiles, imageProblem, uploadImage } from '../media';
import { notifyChange, translate } from '../support';

let pickers = 0;

export default (state, media) => ({
    uuid: state.uuid,
    thumb: state.thumb,
    name: state.name,
    busy: false,
    progress: 0,
    error: '',
    status: '',
    dragging: false,
    target: `image-picker-${++pickers}`,

    pick(event) {
        const [file] = event.target.files ?? [];
        event.target.value = '';

        if (file) {
            this.upload(file);
        }
    },

    drop(event) {
        this.dragging = false;
        const [file] = droppedFiles(event);

        if (file && !this.busy) {
            this.upload(file);
        }
    },

    async upload(file) {
        this.error = imageProblem(file, media) ?? '';

        if (this.error) {
            this.status = this.error;

            return;
        }

        this.busy = true;
        this.progress = 0;
        this.status = translate(media.messages.uploading, { name: file.name, progress: 0 });

        try {
            const image = await uploadImage(media, file, (progress) => {
                this.progress = progress;
            });
            this.set(image);
            this.status = translate(media.messages.uploaded, { name: image.name });
        } catch (problem) {
            this.error = problem.message;
            this.status = problem.message;
        } finally {
            this.busy = false;
        }
    },

    openLibrary() {
        window.dispatchEvent(new CustomEvent('open-image-library', { detail: { target: this.target, multiple: false } }));
    },

    onPicked(detail) {
        if (detail.target !== this.target || !detail.images?.length) {
            return;
        }

        const [image] = detail.images;
        this.error = '';
        this.set(image);
        this.status = translate(media.messages.chosen, { name: image.name });
    },

    /**
     * An image deleted from the library cannot stay chosen: saving would be refused.
     */
    onDeleted(detail) {
        if (detail.uuid === this.uuid) {
            this.set(null);
        }
    },

    remove() {
        this.set(null);
        this.error = '';
        this.status = media.messages.removed;
        this.$nextTick(() => this.$refs.upload?.focus());
    },

    set(image) {
        this.uuid = image?.uuid ?? null;
        this.thumb = image?.thumb_url ?? null;
        this.name = image?.name ?? null;
        this.$nextTick(() => notifyChange(this.$refs.input));
    },
});
