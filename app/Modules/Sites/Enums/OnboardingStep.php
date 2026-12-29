<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * The steps of the onboarding wizard (P2-12), in order: the website languages, the preset,
 * the owner's name, headline and first services, the theme (which generates the website),
 * its preview, publishing, and the share kit.
 */
enum OnboardingStep: string
{
    case Language = 'language';
    case Preset = 'preset';
    case Profile = 'profile';
    case Theme = 'theme';
    case Preview = 'preview';
    case Publish = 'publish';
    case Share = 'share';

    public static function first(): self
    {
        return self::Language;
    }

    /**
     * Its position, from 1.
     */
    public function number(): int
    {
        return (int) array_search($this, self::cases(), true) + 1;
    }

    public function next(): ?self
    {
        return self::cases()[$this->number()] ?? null;
    }

    public function previous(): ?self
    {
        return self::cases()[$this->number() - 2] ?? null;
    }

    public function isAfter(self $step): bool
    {
        return $this->number() > $step->number();
    }

    /**
     * Whether the step only makes sense before the website exists: the website is built
     * from its answer, so changing it afterwards would mean starting a new website.
     */
    public function shapesTheWebsite(): bool
    {
        return in_array($this, [self::Language, self::Preset], true);
    }

    /**
     * Whether the step works on the generated website.
     */
    public function needsWebsite(): bool
    {
        return $this->isAfter(self::Theme);
    }

    public function label(): string
    {
        return __('onboarding.steps.'.$this->value.'.label');
    }
}
