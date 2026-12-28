/**
 * Counts the clicks on WhatsApp links (<x-sites.whatsapp-link>, P1-44). The link opens wa.me as
 * usual; the click is reported on the side with navigator.sendBeacon, which survives the page
 * losing focus, or a keepalive fetch where there is none. Only the section and the page
 * language are sent. Links without data-click-url (the draft preview) are not counted.
 */
export function listenForWhatsAppClicks() {
    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[data-whatsapp-click][data-click-url]') : null;

        if (!link) {
            return;
        }

        const body = new URLSearchParams({
            section_id: link.dataset.whatsappClick,
            locale: document.documentElement.lang,
        });

        try {
            if (navigator.sendBeacon?.(link.dataset.clickUrl, body)) {
                return;
            }
        } catch {
            // Fall through to fetch.
        }

        fetch(link.dataset.clickUrl, { method: 'POST', body, keepalive: true, credentials: 'omit' }).catch(() => {});
    });
}
