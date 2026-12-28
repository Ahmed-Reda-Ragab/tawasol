<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * The background tone of one section (plan §5.6, P1-31), stored in
 * page_sections.settings.tone. A tone only re-maps the theme's colour variables
 * on the section wrapper (resources/css/sites/_section.css), so every view works in every tone.
 */
enum SectionTone: string
{
    /** The theme's own colours. */
    case Default = 'default';

    /** Page and surface colours swapped. */
    case Alt = 'alt';

    /** The text colour as the background, the page colour as the text. */
    case Inverted = 'inverted';

    /** The primary colour as the background. */
    case Brand = 'brand';

    /**
     * The stored value as a tone. Anything else falls back to the default.
     */
    public static function fromSetting(mixed $value): self
    {
        return is_string($value) ? (self::tryFrom($value) ?? self::Default) : self::Default;
    }
}
