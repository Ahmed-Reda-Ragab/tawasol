/**
 * Category chips for the portfolio cards: a chip shows only the items of its
 * category, "All" (an empty category) shows every item. The chips stay hidden
 * without JS, so every item shows.
 */
export default () => ({
    active: '',

    choose(category) {
        this.active = category;
    },

    isActive(category) {
        return this.active === category;
    },

    shows(category) {
        return this.active === '' || this.active === category;
    },
});
