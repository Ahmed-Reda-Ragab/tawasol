/**
 * The ISO weekday (1 Monday … 7 Sunday) it is now in the time zone, or null when the
 * browser does not know the zone.
 */
const isoWeekday = (timezone) => {
    try {
        const name = new Intl.DateTimeFormat('en-US', { timeZone: timezone, weekday: 'short' }).format(new Date());

        return { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 }[name] ?? null;
    } catch {
        return null;
    }
};

/**
 * A location's working hours (sites/partials/opening-hours): marks the row of today, read in
 * the website's time zone, with data-today and aria-current="date". It runs in the visitor's
 * browser because public pages are cached: a mark drawn by the server could be a day out.
 */
export default (timezone) => ({
    init() {
        const today = isoWeekday(timezone);

        if (today === null) {
            return;
        }

        this.$el.querySelectorAll('[data-iso-days]').forEach((row) => {
            if (row.dataset.isoDays.split(',').includes(String(today))) {
                row.setAttribute('data-today', '');
                row.setAttribute('aria-current', 'date');
            }
        });
    },
});
