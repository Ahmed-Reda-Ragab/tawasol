<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * What the owner needs to spread a published website (P2-13): its address, its QR code as
 * inline SVG (the PNG and SVG files are downloaded from websites.qr-code.show), and a ready
 * message in Arabic and in English.
 */
final readonly class ShareKit
{
    /**
     * @param  string  $qrSvg  generated markup, safe to print as HTML
     * @param  list<ShareMessage>  $messages  the website's default language first
     */
    public function __construct(
        public string $websiteId,
        public string $url,
        public string $host,
        public string $qrSvg,
        public array $messages,
    ) {}
}
