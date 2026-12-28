/**
 * Talking to the website's image library (websites.media.*) for the image widgets.
 *
 * The media config comes from <x-sections.form>:
 * { index, store, destroy (with a zero uuid to replace), token, types, maxBytes, messages }.
 */
import { translate } from './support';

const PLACEHOLDER_UUID = '00000000-0000-0000-0000-000000000000';

/**
 * Why the file cannot be uploaded, checked before sending it; null when it may be.
 * The server checks again, by content.
 */
export function imageProblem(file, media) {
    if (file.type && !media.types.includes(file.type)) {
        return media.messages.wrongType;
    }

    if (file.size > media.maxBytes) {
        return media.messages.tooBig;
    }

    return null;
}

/**
 * Uploads one image with progress (fetch cannot report upload progress, so XHR).
 * Resolves with the library JSON {uuid, name, url, thumb_url, …}; rejects with an
 * Error whose message is ready to show.
 */
export function uploadImage(media, file, onProgress = () => {}) {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        const body = new FormData();
        body.append('file', file);

        request.open('POST', media.store);
        request.responseType = 'json';
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.setRequestHeader('X-CSRF-TOKEN', media.token);

        request.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) {
                onProgress(Math.round((event.loaded / event.total) * 100));
            }
        });

        request.addEventListener('load', () => {
            if (request.status === 201 && request.response?.data) {
                resolve(request.response.data);

                return;
            }

            reject(new Error(uploadError(request, media, file)));
        });

        request.addEventListener('error', () => reject(new Error(translate(media.messages.failed, { name: file.name }))));
        request.send(body);
    });
}

function uploadError(request, media, file) {
    if (request.status === 422) {
        return request.response?.errors?.file?.[0] ?? translate(media.messages.failed, { name: file.name });
    }

    if (request.status === 429) {
        return media.messages.throttled;
    }

    if (request.status === 413) {
        return media.messages.tooBig;
    }

    return translate(media.messages.failed, { name: file.name });
}

/**
 * The library, newest first.
 */
export async function fetchLibrary(media) {
    const response = await fetch(media.index, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return (await response.json()).data ?? [];
}

/**
 * Deletes a library image: { deleted: true }, or { deleted: false, message, usedIn }
 * when the website still shows it (409), or throws.
 */
export async function deleteImage(media, uuid) {
    const response = await fetch(media.destroy.replace(PLACEHOLDER_UUID, uuid), {
        method: 'DELETE',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': media.token },
        credentials: 'same-origin',
    });

    if (response.status === 204) {
        return { deleted: true };
    }

    if (response.status === 409) {
        const body = await response.json();

        return { deleted: false, message: body.message, usedIn: body.used_in ?? [] };
    }

    throw new Error(`HTTP ${response.status}`);
}

/**
 * The files dropped on a drop zone; each is checked when it is uploaded.
 */
export function droppedFiles(event) {
    return [...(event.dataTransfer?.files ?? [])];
}
