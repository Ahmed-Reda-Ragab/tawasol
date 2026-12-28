import { isRtl } from './direction';

/**
 * The gallery lightbox (<x-sites.lightbox>): the links marked data-lightbox-item inside
 * its [data-lightbox] root open their full-size image in a modal <dialog> instead of
 * navigating. Without JS each link simply opens the image. The links are found from
 * the clicked one, so they may sit inside another component, such as a carousel.
 *
 * The native modal dialog keeps focus inside and makes the page behind it inert;
 * Escape closes it, and focus returns to the link that opened it. The previous and
 * next buttons, the arrow keys and a swipe follow the reading direction: in RTL,
 * ArrowLeft and a swipe to the right show the next image. Home and End jump to the
 * first and last.
 */
export default () => ({
    images: [],
    index: 0,
    opener: null,
    touchStartX: null,

    get current() {
        return this.images[this.index] ?? { src: '', alt: '', caption: '' };
    },

    get position() {
        return `${this.index + 1} / ${this.images.length}`;
    },

    openImage(link) {
        const links = [...link.closest('[data-lightbox]').querySelectorAll('[data-lightbox-item]')];

        this.images = links.map((item) => ({
            src: item.href,
            alt: item.querySelector('img')?.alt ?? '',
            caption: item.dataset.caption ?? '',
        }));
        this.index = Math.max(0, links.indexOf(link));
        this.opener = link;
        this.$refs.dialog.showModal();
    },

    closeImage() {
        this.$refs.dialog.close();
    },

    restoreFocus() {
        this.opener?.focus();
        this.opener = null;
    },

    show(index) {
        const count = this.images.length;

        if (count > 0) {
            this.index = (index + count) % count;
        }
    },

    showNext() {
        this.show(this.index + 1);
    },

    showPrevious() {
        this.show(this.index - 1);
    },

    onKeydown(event) {
        const rtl = isRtl(this.$refs.dialog);
        const targets = {
            ArrowRight: this.index + (rtl ? -1 : 1),
            ArrowLeft: this.index + (rtl ? 1 : -1),
            Home: 0,
            End: this.images.length - 1,
        };

        if (!(event.key in targets)) {
            return;
        }

        event.preventDefault();
        this.show(targets[event.key]);
    },

    onTouchStart(event) {
        this.touchStartX = event.changedTouches[0]?.clientX ?? null;
    },

    onTouchEnd(event) {
        const endX = event.changedTouches[0]?.clientX;

        if (this.touchStartX === null || endX === undefined) {
            return;
        }

        const distance = endX - this.touchStartX;
        this.touchStartX = null;

        if (Math.abs(distance) < 50) {
            return;
        }

        const towardStart = isRtl(this.$refs.dialog) ? distance < 0 : distance > 0;

        if (towardStart) {
            this.showPrevious();
        } else {
            this.showNext();
        }
    },
});
