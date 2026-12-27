/**
 * Accessible tabs (WAI-ARIA tabs pattern) for <x-ui.tabs> and <x-form.locale-tabs>.
 *
 * Arrow keys move between tabs and follow the reading direction: in RTL,
 * ArrowLeft goes to the next tab. Home and End jump to the first and last.
 */
export default (initial) => ({
    active: initial,
    tabbed: true,

    isActive(key) {
        return this.active === key;
    },

    select(key) {
        this.active = key;
    },

    onKeydown(event) {
        const tabs = [...this.$refs.tablist.querySelectorAll('[role="tab"]')];
        const current = tabs.indexOf(document.activeElement);

        if (current === -1) {
            return;
        }

        const isRtl = getComputedStyle(this.$refs.tablist).direction === 'rtl';
        const nextKey = isRtl ? 'ArrowLeft' : 'ArrowRight';
        const previousKey = isRtl ? 'ArrowRight' : 'ArrowLeft';

        const target = {
            [nextKey]: (current + 1) % tabs.length,
            [previousKey]: (current - 1 + tabs.length) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key];

        if (target === undefined) {
            return;
        }

        event.preventDefault();
        tabs[target].focus();
        this.select(tabs[target].dataset.tab);
    },
});
