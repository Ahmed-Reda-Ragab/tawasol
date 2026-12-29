/**
 * The pipeline board (P3-02). A lead card moves to another status column by native
 * drag and drop, or with its "Move to" form, which works from the keyboard and on
 * touch screens. Both send the same PATCH to the lead's update route and ask for JSON.
 *
 * Moving to Won or Lost first opens the outcome modal, which asks for the value or
 * the reason (both optional). The card moves at once; if the server refuses, it goes
 * back where it was and the error shows. A polite live region says what happened.
 * No drag-and-drop library: the founder declined new dependencies.
 */
const CLOSING = ['won', 'lost'];

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function fill(line, replacements) {
    return Object.entries(replacements).reduce(
        (text, [key, value]) => text.replaceAll(`:${key}`, String(value)),
        line ?? '',
    );
}

function sendMove(url, fields) {
    const body = new FormData();
    body.append('_method', 'PATCH');

    Object.entries(fields).forEach(([key, value]) => body.append(key, value));

    return fetch(url, {
        method: 'POST',
        body,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        },
        credentials: 'same-origin',
    });
}

/**
 * The first validation message of a 422 answer, else its message, else null.
 */
function errorFrom(body) {
    const errors = Object.values(body?.errors ?? {}).flat();

    return errors[0] ?? null;
}

export default ({ statuses, messages }) => {
    let root = null;
    let pending = null;

    const card = (id) => root.querySelector(`[data-lead-card][data-lead-id="${CSS.escape(id)}"]`);
    const column = (status) => root.querySelector(`[data-column="${CSS.escape(status)}"]`);

    const recount = (section, change) => {
        const counter = section?.querySelector('[data-column-count]');

        if (counter) {
            counter.textContent = String(Math.max(0, Number.parseInt(counter.textContent, 10) + change));
        }

        section?.querySelector('[data-column-empty]')?.toggleAttribute(
            'hidden',
            section.querySelectorAll('[data-lead-card]').length > 0,
        );
    };

    /**
     * Puts the card in the column of the status: at the top, or back in its old
     * place when an origin is given. Keeps the focus where it was inside the card.
     */
    const place = (leadCard, status, origin = null) => {
        const from = column(leadCard.dataset.status);
        const to = column(status);
        const list = to?.querySelector('[data-column-list]');

        if (!list) {
            return;
        }

        const focused = leadCard.contains(document.activeElement) ? document.activeElement : null;
        const before = origin?.next && origin.next.parentElement === list ? origin.next : null;

        if (origin) {
            list.insertBefore(leadCard, before);
        } else {
            list.prepend(leadCard);
        }

        leadCard.dataset.status = status;

        const select = leadCard.querySelector('select[name="status"]');

        if (select) {
            select.value = status;
        }

        recount(from, -1);
        recount(to, 1);

        focused?.focus({ preventScroll: true });
        leadCard.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    };

    const showValue = (leadCard, value) => {
        const line = leadCard.querySelector('[data-lead-value]');

        if (line) {
            line.textContent = value ?? '';
            line.hidden = !value;
        }
    };

    return {
        draggingId: null,
        overStatus: null,
        outcomeStatus: null,
        outcomeIntro: '',
        announcement: '',
        error: '',

        init() {
            root = this.$el;
        },

        dragStart(event) {
            const leadCard = event.target.closest?.('[data-lead-card]');

            if (!leadCard) {
                return;
            }

            this.draggingId = leadCard.dataset.leadId;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', leadCard.dataset.leadId);
        },

        dragEnd() {
            this.draggingId = null;
            this.overStatus = null;
        },

        dragOver(status) {
            if (this.draggingId !== null) {
                this.overStatus = status;
            }
        },

        dragLeave(event, status) {
            if (!event.currentTarget.contains(event.relatedTarget) && this.overStatus === status) {
                this.overStatus = null;
            }
        },

        drop(event, status) {
            const id = this.draggingId ?? event.dataTransfer.getData('text/plain');
            this.dragEnd();

            const leadCard = id ? card(id) : null;

            if (leadCard) {
                this.request(leadCard, status);
            }
        },

        submitMove(form) {
            this.request(form.closest('[data-lead-card]'), form.elements.status.value);
        },

        request(leadCard, status) {
            if (!leadCard || leadCard.dataset.status === status || !(status in statuses)) {
                return;
            }

            if (!CLOSING.includes(status)) {
                this.move(leadCard, status, {});

                return;
            }

            pending = { leadCard, status };
            this.outcomeStatus = status;
            this.outcomeIntro = fill(messages[status], { name: leadCard.dataset.name });
            root.querySelector('#lead-outcome-form')?.reset();
            this.$dispatch('open-modal', 'lead-outcome');
        },

        confirmOutcome(form) {
            const chosen = pending;
            const fields = Object.fromEntries(new FormData(form));
            pending = null;

            this.$dispatch('close-modal', 'lead-outcome');

            if (chosen) {
                this.move(chosen.leadCard, chosen.status, fields);
            }
        },

        cancelOutcome() {
            if (pending) {
                const select = pending.leadCard.querySelector('select[name="status"]');

                if (select) {
                    select.value = pending.leadCard.dataset.status;
                }
            }

            pending = null;
            this.outcomeStatus = null;
        },

        async move(leadCard, status, fields) {
            const origin = { next: leadCard.nextElementSibling, status: leadCard.dataset.status };
            this.error = '';
            place(leadCard, status);

            const rollBack = (message) => {
                place(leadCard, origin.status, origin);
                this.error = message;
                this.announcement = message;
            };

            let response;

            try {
                response = await sendMove(leadCard.dataset.updateUrl, { status, ...fields });
            } catch {
                rollBack(messages.failed);

                return;
            }

            const body = await response.json().catch(() => ({}));

            if (!response.ok) {
                rollBack(errorFrom(body) ?? messages.failed);

                return;
            }

            showValue(leadCard, body.lead?.value ?? null);
            this.announcement = body.message ?? '';
        },
    };
};
