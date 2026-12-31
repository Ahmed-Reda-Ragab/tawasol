import { scrollBehavior } from './direction';

/**
 * Runs the callback on the next frame, the way Alpine's x-show schedules a reveal.
 */
const nextFrame = (callback) => (document.visibilityState === 'visible' ? requestAnimationFrame : setTimeout)(callback);

/**
 * The UTM parameters of the page's address, sent with the form so the lead keeps its source.
 */
const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

/**
 * How the visitor reached the page (S24, App\Modules\Sites\DTOs\VisitSource): the marker in its
 * address, else "link" when no page led here (a link in a message, a saved or typed address).
 */
const visitSource = () => new URLSearchParams(window.location.search).get('src') || (document.referrer ? '' : 'link');

/**
 * The form of a form section (<x-sites.form>).
 *
 * Sending (P1-11): on a public website the form is sent with fetch and Accept: application/json,
 * with the page's UTM parameters and referrer. The thank-you message (and the WhatsApp button)
 * then replaces the form; errors are shown under their inputs, and a message about the whole
 * form above it. A refused submit brings a fresh token, so the visitor can send again at once.
 * Without fetch, or in the draft preview, nothing changes: the browser posts the form itself.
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
 *
 * Appointment requests (P3-16): a day input with data-open-days refuses the weekdays the
 * owner is closed, with its data-closed-message, before the form is sent (the endpoint
 * refuses them too). An input with data-depends-on shows, and is sent, only while the
 * named choice has data-depends-value (the specific time after "a specific time").
 */
export default (config) => ({
    step: 0,
    enhanced: false,
    announcement: '',
    host: null,
    sending: false,
    sent: false,
    thanks: config.success ?? '',
    whatsapp: null,
    alert: config.alert ?? '',

    init() {
        this.host = this.$el;
        this.enhanced = config.steps > 1;

        const service = new URLSearchParams(window.location.search).get('service');

        if (service) {
            this.selectService(service, false);
        }

        this.watchOpenDays();
        this.watchDependentInputs();
        this.watchFiles();
    },

    /**
     * Each day input with data-open-days is invalid on another weekday, read from its value.
     */
    watchOpenDays() {
        this.host.querySelectorAll('input[data-open-days]').forEach((input) => {
            const open = input.dataset.openDays.split(',').map(Number);
            const check = () => {
                const day = input.value ? new Date(`${input.value}T12:00:00`).getDay() || 7 : null;
                input.setCustomValidity(day !== null && !open.includes(day) ? (input.dataset.closedMessage ?? '') : '');
            };

            input.addEventListener('input', check);
            input.addEventListener('change', () => {
                check();
                input.reportValidity();
            });
            check();
        });
    },

    /**
     * Each file input (S27) is invalid while it holds too many files, one that is too big or
     * one of another type, so the visitor knows before anything is uploaded.
     */
    watchFiles() {
        this.host.querySelectorAll('input[type="file"][data-max-files]').forEach((input) => {
            const { maxFiles, maxBytes, countMessage, sizeMessage, typeMessage } = input.dataset;
            const extensions = input.accept.split(',');

            input.addEventListener('change', () => {
                const files = [...input.files];
                let problem = '';

                if (files.length > Number(maxFiles)) {
                    problem = countMessage;
                } else if (files.some((file) => !extensions.some((extension) => file.name.toLowerCase().endsWith(extension)))) {
                    problem = typeMessage;
                } else if (files.some((file) => file.size > Number(maxBytes))) {
                    problem = sizeMessage;
                }

                input.setCustomValidity(problem);
                input.reportValidity();
            });
        });
    },

    /**
     * Whether every file of the form together is more than one request may carry.
     */
    filesTooBig(form) {
        const total = [...form.querySelectorAll('input[type="file"]:not(:disabled)')]
            .flatMap((input) => [...input.files])
            .reduce((sum, file) => sum + file.size, 0);

        // Room for the other answers and the multipart boundaries.
        return total > config.maxBytes - 65536;
    },

    /**
     * Each box with data-depends-on shows only while its choice has data-depends-value (one
     * of its answers, for a choice of several); a hidden box's inputs are disabled, so they
     * are neither required nor sent. With data-depends-optional (a service's add-ons, an
     * optional question) they are never required. The boxes are checked in the page's order,
     * so one that waits for a hidden question hides with it.
     */
    watchDependentInputs() {
        const boxes = [...this.host.querySelectorAll('[data-depends-on]')];
        const update = () => boxes.forEach((box) => {
            const { dependsOn, dependsValue } = box.dataset;
            const controls = [...(box.closest('form')?.elements ?? [])].filter((control) => control.name === dependsOn || control.name === `${dependsOn}[]`);
            const shown = controls.some((control) => !control.disabled && (control.tagName === 'SELECT' || control.checked) && control.value === dependsValue);
            box.hidden = !shown;
            box.querySelectorAll('input, select, textarea').forEach((control) => {
                control.disabled = !shown;
                control.required = shown && control.type !== 'checkbox' && !('dependsOptional' in box.dataset);
            });
        });

        if (boxes.length > 0) {
            this.host.addEventListener('change', update);
            update();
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
        const section = this.host.closest('section[id]');

        if (detail.target && section && section.id !== detail.target) {
            return;
        }

        if (!detail.handled && this.selectService(detail.id)) {
            detail.handled = true;
        }
    },

    async submit(event) {
        if (!config.open || typeof window.fetch !== 'function') {
            return;
        }

        event.preventDefault();

        if (this.sending) {
            return;
        }

        const form = event.target;
        this.clearErrors(form);

        if (this.filesTooBig(form)) {
            this.alert = config.messages.total;

            return;
        }

        this.sending = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: this.body(form),
                credentials: 'omit',
            });
            const data = await response.json().catch(() => ({}));

            if (response.ok && data.ok) {
                this.thanks = typeof data.message === 'string' && data.message !== '' ? data.message : this.thanks;
                this.whatsapp = typeof data.whatsapp === 'string' && data.whatsapp.startsWith('https://wa.me/') ? data.whatsapp : null;
                this.sent = true;
                this.$nextTick(() => this.$refs.thanks?.focus());

                return;
            }

            this.renew(form, data.token);
            this.showErrors(form, data.errors ?? {}, typeof data.message === 'string' && data.message !== '' ? data.message : config.messages.network);
        } catch {
            this.alert = config.messages.network;
        } finally {
            this.sending = false;
        }
    },

    /**
     * The form's fields (with its files, when it takes any), plus the page's UTM parameters and the page the visitor came from.
     */
    body(form) {
        const data = new FormData(form);
        const body = form.enctype === 'multipart/form-data' ? data : new URLSearchParams(data);
        const query = new URLSearchParams(window.location.search);

        UTM_KEYS.forEach((key) => {
            if (query.get(key) && !body.has(key)) {
                body.set(key, query.get(key));
            }
        });

        if (document.referrer && !body.has('referrer')) {
            body.set('referrer', document.referrer);
        }

        if (visitSource() && !body.has('src')) {
            body.set('src', visitSource());
        }

        return body;
    },

    /**
     * After a refused submit: the fresh token, and a new Turnstile challenge (each answer works once).
     */
    renew(form, token) {
        const input = form.querySelector('input[name="form_token"]');

        if (input && typeof token === 'string' && token !== '') {
            input.value = token;
        }

        const widget = form.querySelector('.cf-turnstile');

        if (widget && window.turnstile?.reset) {
            window.turnstile.reset(widget);
        }
    },

    clearErrors(form) {
        this.alert = '';
        form.querySelectorAll('[data-form-error]').forEach((note) => note.remove());
        form.querySelectorAll('[aria-invalid="true"]').forEach((control) => {
            control.removeAttribute('aria-invalid');

            if (control.dataset.hint) {
                control.setAttribute('aria-describedby', control.dataset.hint);
            } else {
                control.removeAttribute('aria-describedby');
            }
        });
        form.querySelectorAll('fieldset[data-form-input][aria-describedby]').forEach((group) => group.removeAttribute('aria-describedby'));
    },

    /**
     * Each error under its input, the way the server draws them; an error without an input
     * (the whole form) above the form. The first invalid input is focused, on its step.
     */
    showErrors(form, errors, message) {
        let first = null;
        let general = '';

        Object.entries(errors).forEach(([key, messages]) => {
            const text = Array.isArray(messages) ? String(messages[0] ?? '') : String(messages);
            const box = form.querySelector(`[data-form-input="${CSS.escape(key)}"]`);

            if (!box) {
                general ||= text;

                return;
            }

            const note = document.createElement('p');
            note.id = `${form.id}-${key}-error`;
            note.dataset.formError = '';
            note.className = form.dataset.errorClass ?? '';
            note.textContent = text;
            box.append(note);

            const controls = [...box.querySelectorAll('input, select, textarea')];
            controls.forEach((control) => {
                control.setAttribute('aria-invalid', 'true');
                control.setAttribute('aria-describedby', [note.id, control.dataset.hint].filter(Boolean).join(' '));
            });

            if (box.tagName === 'FIELDSET') {
                box.setAttribute('aria-describedby', note.id);
            }

            first ??= controls[0] ?? null;
        });

        if (general !== '' || first === null) {
            this.alert = general !== '' ? general : message;
        }

        if (first) {
            const step = first.closest('[data-form-step]');

            if (this.enhanced && step) {
                this.step = Number(step.dataset.formStep);
            }

            this.$nextTick(() => nextFrame(() => first.focus()));
        }
    },
});

/**
 * Turns every element with data-request-service="{id}" into a shortcut to the service
 * request form: the first form on the page that offers that service selects it (only the
 * form in the section the link points at, when its href ends in #anchor), and the click
 * does not follow the element's link. With no such form, the link works as usual.
 */
export function listenForServiceRequests() {
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-request-service]') : null;

        if (!trigger) {
            return;
        }

        const href = trigger.getAttribute('href') ?? '';
        const target = href.includes('#') ? href.slice(href.indexOf('#') + 1) : '';
        const detail = { id: trigger.dataset.requestService, target, handled: false };
        window.dispatchEvent(new CustomEvent('site-request-service', { detail }));

        if (detail.handled) {
            event.preventDefault();
        }
    });
}
