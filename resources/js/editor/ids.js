/**
 * Item ids for repeater and gallery items, made in the browser when an item is added,
 * so the item keeps the same id in every language and across saves. Same shape as the
 * ids the server makes (SectionForm::newItemId): a lowercase ULID, 26 letters and digits.
 */
const ALPHABET = '0123456789abcdefghjkmnpqrstvwxyz';

export function ulid(now = Date.now()) {
    let time = '';
    let rest = now;

    for (let position = 0; position < 10; position++) {
        time = ALPHABET[rest % 32] + time;
        rest = Math.floor(rest / 32);
    }

    const random = crypto.getRandomValues(new Uint8Array(16));

    return time + [...random].map((byte) => ALPHABET[byte % 32]).join('');
}
