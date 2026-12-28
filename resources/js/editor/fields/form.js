/**
 * The generated section form (<x-sections.form>): counts, per language, the translated
 * values still missing and shows the count on that language's tab, live.
 *
 * A translated input carries data-translation (the same key in every language, e.g.
 * "title" or "faqs.{item id}.question"), lang and, when the field is required,
 * data-translation-required. A value counts as missing in a language where it is empty
 * while it is required, or while another language has it (SectionForm::missingTranslations).
 */
import { setTabBadge, tabsOf } from '../support';

function filled(value) {
    return String(value ?? '').replace(/<[^>]*>/g, '').trim() !== '';
}

export default () => ({
    init() {
        this.$nextTick(() => this.recount());
    },

    recount() {
        const groups = new Map();

        this.$root.querySelectorAll('[data-translation][lang]').forEach((input) => {
            const group = groups.get(input.dataset.translation) ?? { required: false, values: {} };
            group.required ||= input.hasAttribute('data-translation-required');
            group.values[input.lang] = filled(input.value);
            groups.set(input.dataset.translation, group);
        });

        const missing = {};

        groups.forEach(({ required, values }) => {
            if (!required && !Object.values(values).some(Boolean)) {
                return;
            }

            Object.entries(values).forEach(([lang, isFilled]) => {
                if (!isFilled) {
                    missing[lang] = (missing[lang] ?? 0) + 1;
                }
            });
        });

        tabsOf(this.$root.querySelector('[data-locale-tabs]')).forEach((tab) => {
            setTabBadge(tab, 'missing', missing[tab.dataset.tab] ?? 0);
        });
    },
});
