<?php

declare(strict_types=1);

namespace App\Modules\Platform\Enums;

/**
 * What a feedback message is about (P2-16), chosen by the owner in the feedback dialog.
 */
enum FeedbackCategory: string
{
    case Bug = 'bug';
    case Idea = 'idea';
    case Other = 'other';

    public function label(): string
    {
        return __('beta.feedback.categories.'.$this->value);
    }

    /**
     * Badge color in the admin area.
     */
    public function color(): string
    {
        return match ($this) {
            self::Bug => 'red',
            self::Idea => 'blue',
            self::Other => 'stone',
        };
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $category) {
            $options[$category->value] = $category->label();
        }

        return $options;
    }
}
