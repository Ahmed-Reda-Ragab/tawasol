import { isRtl, scrollBehavior } from './direction';

/**
 * A strip of items on CSS scroll-snap (<x-sites.carousel>), with previous and next
 * buttons. Without JS it is a plain strip that scrolls by touch, trackpad or keyboard,
 * and the buttons stay hidden.
 *
 * "Next" follows the reading direction. In RTL the strip starts at the right and
 * scrollLeft runs from 0 to negative values, so distances are measured with Math.abs
 * and a step toward the end is a negative scroll. A step is as many whole items as fit.
 * There is no autoplay; smooth scrolling is off under prefers-reduced-motion.
 */
export default () => ({
    scrollable: false,
    atStart: true,
    atEnd: true,

    init() {
        this.update();
        this.observer = new ResizeObserver(() => this.update());
        this.observer.observe(this.$refs.track);
    },

    destroy() {
        this.observer?.disconnect();
    },

    update() {
        const track = this.$refs.track;
        const room = track.scrollWidth - track.clientWidth;
        const travelled = Math.abs(track.scrollLeft);

        this.scrollable = room > 1;
        this.atStart = travelled <= 1;
        this.atEnd = travelled >= room - 1;
    },

    step() {
        const track = this.$refs.track;
        const item = track.firstElementChild;

        if (!item) {
            return track.clientWidth;
        }

        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
        const itemWidth = item.getBoundingClientRect().width + gap;

        return Math.max(1, Math.floor((track.clientWidth + gap) / itemWidth)) * itemWidth;
    },

    go(towardEnd) {
        const forward = isRtl(this.$refs.track) ? -1 : 1;

        this.$refs.track.scrollBy({
            left: (towardEnd ? forward : -forward) * this.step(),
            behavior: scrollBehavior(),
        });
    },

    goNext() {
        if (!this.atEnd) {
            this.go(true);
        }
    },

    goPrevious() {
        if (!this.atStart) {
            this.go(false);
        }
    },
});
