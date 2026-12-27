<?php

declare(strict_types=1);

namespace App\Modules\Profile\Enums;

/**
 * Where an owner can link to from their profile. Each platform accepts links on
 * its own domains only, so a mistyped link is caught before it is published.
 */
enum SocialPlatform: string
{
    case LinkedIn = 'linkedin';
    case X = 'x';
    case Facebook = 'facebook';
    case Instagram = 'instagram';
    case YouTube = 'youtube';
    case TikTok = 'tiktok';
    case GitHub = 'github';
    case Behance = 'behance';
    case Dribbble = 'dribbble';
    case Website = 'website';

    /**
     * The platform's name as shown to people; brand names are not translated.
     * Pass the page language when it may differ from the app's (public websites).
     */
    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::LinkedIn => 'LinkedIn',
            self::X => 'X',
            self::Facebook => 'Facebook',
            self::Instagram => 'Instagram',
            self::YouTube => 'YouTube',
            self::TikTok => 'TikTok',
            self::GitHub => 'GitHub',
            self::Behance => 'Behance',
            self::Dribbble => 'Dribbble',
            self::Website => __('profile.social.website', [], $locale),
        };
    }

    /**
     * Domains a link must be on (subdomains such as www. included). Empty for any domain.
     *
     * @return list<string>
     */
    public function domains(): array
    {
        return match ($this) {
            self::LinkedIn => ['linkedin.com'],
            self::X => ['x.com', 'twitter.com'],
            self::Facebook => ['facebook.com', 'fb.com'],
            self::Instagram => ['instagram.com'],
            self::YouTube => ['youtube.com', 'youtu.be'],
            self::TikTok => ['tiktok.com'],
            self::GitHub => ['github.com'],
            self::Behance => ['behance.net'],
            self::Dribbble => ['dribbble.com'],
            self::Website => [],
        };
    }

    public function accepts(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($this->domains() === []) {
            return $host !== '';
        }

        foreach ($this->domains() as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
