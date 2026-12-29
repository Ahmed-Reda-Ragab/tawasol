<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use App\Modules\Sites\Enums\HeaderAction;

/**
 * The main button in a website's header (P1-45), for every theme layout: the owner's choice
 * (HeaderAction) if the page has such a section, else the contact section, else none.
 *
 * href is #anchor (the first rendered section of the type) or the wa.me link of the first
 * WhatsApp section with a number; sectionId is then that section, for the click counter.
 * inMenu says the same anchor is already in the site menu, so a layout may show the button
 * on small screens only.
 */
final readonly class HeaderButton
{
    public function __construct(
        public HeaderAction $action,
        public string $href,
        public string $label,
        public bool $inMenu = false,
        public ?string $sectionId = null,
    ) {}

    /**
     * The button for the owner's choice on a page of these rendered sections, or null.
     *
     * @param  list<RenderedSection>  $sections
     */
    public static function choose(HeaderAction $choice, array $sections, Locale $locale): ?self
    {
        foreach ($choice === HeaderAction::Contact ? [$choice] : [$choice, HeaderAction::Contact] as $action) {
            foreach ($sections as $section) {
                if ($section->type !== $action->sectionType()) {
                    continue;
                }

                if ($action === HeaderAction::WhatsApp) {
                    if ($section->link === null) {
                        continue;
                    }

                    return new self($action, $section->link, $action->buttonLabel($locale), sectionId: $section->sectionId);
                }

                return new self($action, '#'.$section->anchor, $action->buttonLabel($locale), $section->inMenu);
            }
        }

        return null;
    }

    public function opensWhatsApp(): bool
    {
        return $this->action === HeaderAction::WhatsApp;
    }
}
