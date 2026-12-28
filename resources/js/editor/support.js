/**
 * Small helpers shared by the section editor's parts and field widgets.
 */

/**
 * The editor's root element, kept outside Alpine's reactive state. Inside a method,
 * this.$el is the element whose expression called it (a list form, a picker button),
 * not the component root, so lookups go through here instead.
 */
export const createDom = () => ({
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
export function sendForm(form) {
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
export function translate(line, replacements = {}) {
    return Object.entries(replacements).reduce(
        (text, [key, value]) => text.replaceAll(`:${key}`, String(value)),
        line ?? '',
    );
}

/**
 * Lets the form know a widget changed a value it holds in a hidden input, which
 * fires no input event of its own: the editor marks itself dirty, the tabs recount.
 */
export function notifyChange(element) {
    element?.dispatchEvent(new Event('change', { bubbles: true }));
}

/**
 * Sets one live counter of a tab (<x-ui.tabs badges>): its number, its spoken label
 * and whether it shows.
 */
export function setTabBadge(tab, kind, count) {
    const badge = tab?.querySelector(`[data-tab-badge="${kind}"]`);

    if (!badge) {
        return;
    }

    const label = badge.querySelector('[data-tab-badge-label]');
    badge.hidden = count < 1;
    badge.querySelector('[data-tab-badge-count]').textContent = String(count);

    if (label) {
        label.textContent = translate(label.dataset.template, { count });
    }
}

/**
 * The tab buttons of the tab list that belongs to a tabs container (not to tabs nested in it).
 */
export function tabsOf(container) {
    const tablist = container?.querySelector('[role="tablist"]');

    return tablist ? [...tablist.querySelectorAll('[role="tab"][data-tab]')] : [];
}
