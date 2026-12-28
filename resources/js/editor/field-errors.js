/**
 * Per-field validation errors for the section editor (S5-19).
 *
 * A 422 answer is keyed like Laravel's validator: "content.en.title",
 * "content.ar.gallery.0.image", "settings.tone". Every field of the form sits in a
 * wrapper whose data-field holds that key (<x-sections.field>, <x-sections.item-field>,
 * the Look tab). The message goes into the wrapper's [data-field-error], its control
 * gets aria-invalid and aria-describedby, and every tab holding the field counts it.
 * A key with no wrapper of its own falls back to the nearest one above it
 * (content.ar.gallery.5 → content.ar.gallery); one with none at all is returned, for
 * the summary at the top of the form.
 */
import { setTabBadge, tabsOf } from './support';

const inputName = (key) => {
    const [head, ...rest] = key.split('.');

    return head + rest.map((part) => `[${part}]`).join('');
};

function wrapperFor(wrappers, key) {
    for (let path = key; path; path = path.includes('.') ? path.slice(0, path.lastIndexOf('.')) : '') {
        if (wrappers.has(path)) {
            return wrappers.get(path);
        }
    }

    return null;
}

/**
 * The controls to mark and focus: the inputs posting this key, else the widget's own
 * focus target (an upload button, the first radio), else its first control.
 */
function controlsFor(wrapper, key) {
    const own = (element) => element.closest('[data-field]') === wrapper;
    const name = inputName(key);
    const inputs = [...wrapper.querySelectorAll('input, textarea, select')].filter((control) => control.name === name && control.type !== 'hidden');

    if (inputs.length > 0) {
        return inputs;
    }

    const target = [...wrapper.querySelectorAll('[data-field-focus]')].find(own)
        ?? [...wrapper.querySelectorAll('input:not([type="hidden"]), textarea, select, button')].find(own);

    return target ? [target] : [];
}

function errorSlot(wrapper) {
    let slot = wrapper.querySelector(':scope > [data-field-error]');

    if (!slot) {
        slot = document.createElement('p');
        slot.dataset.fieldError = '';
        slot.className = 'text-sm text-red-600';
        wrapper.append(slot);
    }

    slot.id ||= `field-error-${Math.random().toString(36).slice(2)}`;

    return slot;
}

/**
 * The tabs that hold an element: every tab panel around it, and, for a translated part of
 * a list (which sits below the language panels), the tab of its language.
 */
function owningTabs(element) {
    const tabs = [];

    for (let panel = element.closest('[role="tabpanel"]'); panel; panel = panel.parentElement?.closest('[role="tabpanel"]')) {
        const tab = document.getElementById(panel.getAttribute('aria-labelledby') ?? '');

        if (tab) {
            tabs.push(tab);
        }
    }

    const language = element.closest('[data-locale]')?.dataset.locale;
    const languageTab = language ? tabsOf(element.closest('[data-locale-tabs]')).find((tab) => tab.dataset.tab === language) : null;

    if (languageTab && !tabs.includes(languageTab)) {
        tabs.push(languageTab);
    }

    return tabs;
}

export const fieldErrorsPart = () => ({
    fieldErrorCount: 0,

    clearFieldErrors(form) {
        form.querySelectorAll('[data-field-error]').forEach((slot) => {
            slot.hidden = true;
            slot.textContent = '';
        });

        form.querySelectorAll('[data-live-invalid]').forEach((control) => {
            const described = (control.getAttribute('aria-describedby') ?? '').split(' ').filter((id) => id && id !== control.dataset.liveInvalid);
            control.removeAttribute('aria-invalid');
            control.removeAttribute('data-live-invalid');

            if (described.length > 0) {
                control.setAttribute('aria-describedby', described.join(' '));
            } else {
                control.removeAttribute('aria-describedby');
            }
        });

        form.querySelectorAll('[role="tab"]').forEach((tab) => setTabBadge(tab, 'errors', 0));
        this.fieldErrorCount = 0;
    },

    /**
     * @param {Record<string, string[]>} errors
     * @returns {{ unplaced: string[], first: { wrapper: Element, control: Element|null }|null }}
     */
    showFieldErrors(form, errors) {
        const wrappers = new Map([...form.querySelectorAll('[data-field]')].map((wrapper) => [wrapper.dataset.field, wrapper]));
        const placed = [];
        const unplaced = [];

        Object.entries(errors).forEach(([key, messages]) => {
            const message = [messages].flat()[0] ?? '';
            const wrapper = wrapperFor(wrappers, key);

            if (!wrapper) {
                unplaced.push(message);

                return;
            }

            if (placed.some((entry) => entry.wrapper === wrapper)) {
                return;
            }

            const slot = errorSlot(wrapper);
            const controls = controlsFor(wrapper, key);
            slot.textContent = message;
            slot.hidden = false;

            controls.forEach((control) => {
                const described = (control.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean);
                control.setAttribute('aria-invalid', 'true');
                control.setAttribute('data-live-invalid', slot.id);
                control.setAttribute('aria-describedby', [...new Set([...described, slot.id])].join(' '));
            });

            placed.push({ wrapper, control: controls[0] ?? null });
        });

        const counts = new Map();

        placed.forEach(({ wrapper }) => {
            owningTabs(wrapper).forEach((tab) => counts.set(tab, (counts.get(tab) ?? 0) + 1));
        });

        counts.forEach((count, tab) => setTabBadge(tab, 'errors', count));
        this.fieldErrorCount = placed.length;
        placed.sort((a, b) => (a.wrapper.compareDocumentPosition(b.wrapper) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));

        return { unplaced, first: placed[0] ?? null };
    },

    /**
     * Opens whatever hides the field (its tab, its language, a collapsed item), then focuses it.
     */
    async focusFieldError({ wrapper, control }) {
        const target = control ?? wrapper;
        target.dispatchEvent(new CustomEvent('editor-reveal', { bubbles: true }));
        await this.$nextTick();

        requestAnimationFrame(() => {
            target.scrollIntoView({ block: 'center', behavior: 'smooth' });
            target.focus({ preventScroll: true });
        });
    },
});
