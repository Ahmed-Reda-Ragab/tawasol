<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\ShareKit;
use App\Modules\Sites\DTOs\ShareMessage;
use App\Modules\Sites\DTOs\VisitSource;
use App\Modules\Sites\Models\Website;

/**
 * Builds the share kit of a published website (P2-13). The QR code holds the address of the
 * default language. There is a message in each supported language, the website's default
 * first; each links to the page in that language when the website has it, else to the
 * default one. The code's and the messages' addresses carry their VisitSource marker, so a
 * lead says which one brought it; the address shown to copy stays plain.
 */
final class ShareKits
{
    public const string WHATSAPP = 'https://wa.me/';

    public const string TELEGRAM = 'https://t.me/share/url';

    public function __construct(private readonly QrCodes $codes) {}

    /**
     * The kit, or null while the website is not online.
     */
    public function for(Website $website): ?ShareKit
    {
        if (! $website->isLive()) {
            return null;
        }

        $url = SiteAddress::url($website->slug);
        $languages = $website->languages();
        $locales = [...$languages, ...array_values(array_filter(Locale::cases(), static fn (Locale $locale): bool => ! in_array($locale, $languages, true)))];

        return new ShareKit(
            websiteId: $website->id,
            url: $url,
            host: SiteAddress::display($website->slug),
            qrSvg: $this->codes->inlineSvg(VisitSource::mark($url, VisitSource::QR)),
            messages: array_map(fn (Locale $locale): ShareMessage => $this->message(
                $locale,
                in_array($locale, $languages, true) ? SiteAddress::url($website->slug, $locale, $website->default_locale) : $url,
            ), $locales),
        );
    }

    private function message(Locale $locale, string $url): ShareMessage
    {
        $url = VisitSource::mark($url, VisitSource::LINK);
        $intro = (string) __('share.message', [], $locale->value);
        $text = $intro.' '.$url;

        return new ShareMessage(
            locale: $locale,
            url: $url,
            text: $text,
            whatsappUrl: self::WHATSAPP.'?'.http_build_query(['text' => $text], '', '&', PHP_QUERY_RFC3986),
            telegramUrl: self::TELEGRAM.'?'.http_build_query(['url' => $url, 'text' => $intro], '', '&', PHP_QUERY_RFC3986),
        );
    }
}
