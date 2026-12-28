import { scrollBehavior } from './direction';

/**
 * Runs the callback on the next frame, the way Alpine's x-show schedules a reveal.
 */
const nextFrame = (callback) => (document.visibilityState === 'visible' ? requestAnimationFrame : setTimeout)(callback);

/**
 * The form of a form section (<x-sites.form>).
 *
 * Steps (the service request's "steps" layout): one step shows at a time. Next checks the
 * step's inputs with the browser's own validation (required, email…) before it moves on,
 * Back returns, and each move is announced in a live region and focuses the step's first
 * input. Without JavaScript every step shows, so the form is one long form.
 *
 * A service chosen in advance: ?service={id} on the page (the server selects it too, this
 * covers cached pages), or a click on any element with data-request-service="{id}"
 * (listenForServiceRequests), which selects it in the first form that offers it and
 * scrolls there instead of following the link.
 */
export default (config) => ({
    step: 0,
    enhanced: false,
    announcement: '',
    host: null,

    init() {
        this.host = this.$el;
        this.enhanced = config.steps > 1;

        const service = new URLSearchParams(window.location.search).get('service');

        if (service) {
            this.selectService(service, false);
        }
    },

    isStep(index) {
        return !this.enhanced || this.step === index;
    },

    isLast() {
        return !this.enhanced || this.step >= config.steps - 1;
    },

    progress() {
        return Object.entries({
            current: this.step + 1,
            total: config.steps,
            title: config.titles[this.step] ?? '',
        }).reduce((text, [key, value]) => text.replaceAll(`:${key}`, String(value)), config.progress ?? '');
    },

    stepElement(index) {
        return this.host.querySelector(`[data-form-step="${index}"]`);
    },

    next() {
        if (this.stepIsValid()) {
            this.go(this.step + 1);
        }
    },

    back() {
        this.go(this.step - 1);
    },

    go(index) {
        this.step = Math.min(Math.max(index, 0), config.steps - 1);
        this.announcement = this.progress();

        // x-show reveals an element on the next frame, so the focus waits one frame more.
        this.$nextTick(() => {
            nextFrame(() => {
                this.stepElement(this.step)?.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
            });
        });
    },

    /**
     * The first input of the current step the browser finds invalid is reported and focused.
     */
    stepIsValid() {
        const step = this.stepElement(this.step);
        const invalid = [...(step?.querySelectorAll('input, select, textarea') ?? [])].find((input) => !input.checkValidity());

        if (invalid) {
            invalid.reportValidity();
            invalid.focus();

            return false;
        }

        return true;
    },

    /**
     * Selects the service in this form when it offers it, opening its step.
     */
    selectService(id, scroll = true) {
        const select = this.host.querySelector('select[name="service"]');
        const option = select ? [...select.options].find((candidate) => candidate.value === String(id)) : null;

        if (!option) {
            return false;
        }

        select.value = option.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));

        const step = select.closest('[data-form-step]');

        if (this.enhanced && step) {
            this.step = Number(step.dataset.formStep);
        }

        if (scroll) {
            (this.host.closest('[data-tone]') ?? this.host).scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
        }

        return true;
    },

    onRequestService(event) {
        const detail = event.detail ?? {};

        if (!detail.handled && this.selectService(detail.id)) {
            detail.handled = true;
        }
    },
});

/**
 * Turns every element with data-request-service="{id}" into a shortcut to the service
 * request form: the first form on the page that offers that service selects it, and the
 * click does not follow the element's link. With no such form, the link works as usual.
 */
export function listenForServiceRequests() {
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-request-service]') : null;

        if (!trigger) {
            return;
        }

        const detail = { id: trigger.dataset.requestService, handled: false };
        window.dispatchEvent(new CustomEvent('site-request-service', { detail }));

        if (detail.handled) {
            event.preventDefault();
        }
    });
}
