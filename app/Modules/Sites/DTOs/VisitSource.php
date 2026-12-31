<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * The marker that tells how a visitor reached a published website (S24): ?src=qr in the QR
 * code, ?src=link in the ready messages, ?src=directory in the directory's links. The page
 * sends it with its forms, so the lead says where it came from. It names a kind of link,
 * never a person, and pages ignore it otherwise.
 */
final readonly class VisitSource
{
    public const string INPUT = 'src';

    public const string QR = 'qr';

    public const string LINK = 'link';

    public const string DIRECTORY = 'directory';

    /** @var array<string, string> marker => the CRM's lead source */
    private const array LEAD_SOURCES = [
        self::QR => 'qr',
        self::LINK => 'direct',
        self::DIRECTORY => 'directory',
    ];

    public static function mark(string $url, string $marker): string
    {
        return $url.(str_contains($url, '?') ? '&' : '?').self::INPUT.'='.$marker;
    }

    /**
     * The CRM's source for a marker, or null for anything else a request may carry.
     */
    public static function leadSource(mixed $marker): ?string
    {
        return is_string($marker) ? (self::LEAD_SOURCES[$marker] ?? null) : null;
    }
}
