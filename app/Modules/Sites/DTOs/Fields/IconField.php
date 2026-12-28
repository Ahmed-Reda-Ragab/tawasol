<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

use Illuminate\Validation\Rule;

/**
 * An icon picked from a curated set of <x-ui.icon> names, shared by every language.
 */
final readonly class IconField extends Field
{
    /**
     * The icons an owner can pick, in picker order. Every name exists in
     * resources/views/components/ui/icon.blade.php; interface-only icons
     * (menu, close, chevrons, arrows) are left out.
     *
     * @var list<string>
     */
    public const array ICONS = [
        'sparkles',
        'briefcase',
        'chart',
        'users',
        'user',
        'building',
        'home',
        'globe',
        'language',
        'phone',
        'inbox',
        'calendar',
        'bell',
        'search',
        'eye',
        'lock',
        'cog',
        'swatch',
        'check-circle',
        'info',
        'star',
        'bolt',
        'shield',
        'code',
        'heart',
        'chat',
        'clock',
        'light-bulb',
    ];

    public function type(): string
    {
        return 'icon';
    }

    public function translatable(): bool
    {
        return false;
    }

    /**
     * The icon names the editor offers.
     *
     * @return list<string>
     */
    public function icons(): array
    {
        return self::ICONS;
    }

    public function valueRules(): array
    {
        return ['string', Rule::in(self::ICONS)];
    }
}
