/**
 * The language switcher in a theme's header (sites/partials/language-links, P2-09). A link
 * leads to the same page in another language; anchors are the same in every language, so
 * the visitor's place (#services) is carried over when there is one.
 */
export function keepPlaceOnLanguageSwitch() {
    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[data-language-link]') : null;

        if (!link || window.location.hash.length < 2) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        url.hash = window.location.hash;
        link.href = url.toString();
    });
}
