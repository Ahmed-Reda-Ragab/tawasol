import { isRtl, scrollBehavior } from './direction';

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * The hero slider (sites/partials/hero-slider.blade.php). Its root carries data-mode
 * ("fade": the slides lie on top of each other and the view toggles them; "slide": a
 * scroll-snap strip, scrolled here and swiped by visitors), data-autoplay and data-interval
 * (seconds). The slides are the children of x-ref="track".
 *
 * Previous and next wrap around. The arrow keys follow the reading direction: in RTL,
 * ArrowLeft shows the next slide. Home and End jump to the first and last. In the strip,
 * scrollLeft runs from 0 to negative values in RTL, so a step toward the end is negative,
 * and the slide shown after a swipe is read once scrolling settles. When the strip changes
 * size (a turned phone, or a vCard tab shown again after display: none reset its scroll),
 * it is put back on the current slide at once.
 *
 * Autoplay runs only when the owner turned it on and the visitor has not asked for reduced
 * motion. It waits while the pointer or the focus is inside, while the tab is hidden, and
 * after the visitor pressed pause; pressing play starts it at once. The live region stays
 * quiet while it plays.
 */
export default () => ({
    index: 0,
    count: 0,
    mode: 'fade',
    interval: 6000,
    autoplay: false,
    playing: false,
    hovering: false,
    focused: false,
    timer: null,
    settle: null,
    resizes: null,

    init() {
        const root = this.$root;

        this.mode = root.dataset.mode === 'slide' ? 'slide' : 'fade';
        this.count = this.$refs.track.children.length;
        this.interval = (Number.parseInt(root.dataset.interval, 10) || 6) * 1000;
        this.autoplay = root.dataset.autoplay === 'true' && this.count > 1 && !reducedMotion();
        this.playing = this.autoplay;
        this.onVisibility = () => this.schedule();
        document.addEventListener('visibilitychange', this.onVisibility);

        if (this.mode === 'slide' && 'ResizeObserver' in window) {
            this.resizes = new ResizeObserver(() => this.align('instant'));
            this.resizes.observe(this.$refs.track);
        }

        this.schedule();
    },

    destroy() {
        clearTimeout(this.timer);
        clearTimeout(this.settle);
        document.removeEventListener('visibilitychange', this.onVisibility);
        this.resizes?.disconnect();
    },

    get held() {
        return this.hovering || this.focused;
    },

    get live() {
        return this.playing && !this.held ? 'off' : 'polite';
    },

    isCurrent(position) {
        return this.index === position;
    },

    schedule() {
        clearTimeout(this.timer);

        if (this.playing && !this.held && !document.hidden) {
            this.timer = setTimeout(() => this.go(this.index + 1), this.interval);
        }
    },

    go(position) {
        if (this.count === 0) {
            return;
        }

        this.index = (position + this.count) % this.count;

        if (this.mode === 'slide') {
            this.align(scrollBehavior());
        }

        this.schedule();
    },

    align(behavior) {
        const track = this.$refs.track;

        track.scrollTo({ left: (isRtl(track) ? -1 : 1) * this.index * track.clientWidth, behavior });
    },

    next() {
        this.go(this.index + 1);
    },

    previous() {
        this.go(this.index - 1);
    },

    key(event) {
        const rtl = isRtl(this.$root);
        const targets = {
            ArrowRight: this.index + (rtl ? -1 : 1),
            ArrowLeft: this.index + (rtl ? 1 : -1),
            Home: 0,
            End: this.count - 1,
        };

        if (!(event.key in targets) || event.altKey || event.ctrlKey || event.metaKey) {
            return;
        }

        event.preventDefault();
        this.go(targets[event.key]);
    },

    scrolled() {
        clearTimeout(this.settle);

        this.settle = setTimeout(() => {
            const track = this.$refs.track;

            if (track.clientWidth === 0) {
                return;
            }

            const shown = Math.min(this.count - 1, Math.round(Math.abs(track.scrollLeft) / track.clientWidth));

            if (shown !== this.index) {
                this.index = shown;
                this.schedule();
            }
        }, 120);
    },

    hover(inside) {
        this.hovering = inside;
        this.schedule();
    },

    focusIn() {
        this.focused = true;
        this.schedule();
    },

    focusOut(event) {
        if (event.relatedTarget && this.$root.contains(event.relatedTarget)) {
            return;
        }

        this.focused = false;
        this.schedule();
    },

    toggle() {
        this.playing = !this.playing;

        if (this.playing) {
            this.hovering = false;
            this.focused = false;
        }

        this.schedule();
    },
});
