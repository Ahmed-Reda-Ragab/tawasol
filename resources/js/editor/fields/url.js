/**
 * A link field: warns while typing when the server would refuse the value.
 * Mirrors UrlField::isAllowed (app/Modules/Sites/DTOs/Fields/UrlField.php): http(s) URLs,
 * mailto:, tel: and #anchors only. It is a hint; the server decides.
 */
export function isAllowedUrl(value) {
    const url = String(value ?? '').trim();

    if (url === '') {
        return true;
    }

    if (/^#[A-Za-z0-9_-]+$/.test(url) || /^mailto:[^\s@]+@[^\s@]+$/i.test(url)) {
        return true;
    }

    if (/^tel:\+?[0-9 ().-]+$/i.test(url) && /[0-9]/.test(url)) {
        return true;
    }

    if (!/^https?:\/\/[^\s/?#]+[^\s]*$/i.test(url)) {
        return false;
    }

    try {
        const parsed = new URL(url);

        return ['http:', 'https:'].includes(parsed.protocol) && parsed.hostname !== '';
    } catch {
        return false;
    }
}

export default (initial = '') => ({
    url: initial,

    allowed() {
        return isAllowedUrl(this.url);
    },
});
