<?php

declare(strict_types=1);

namespace App\Support\Media;

/**
 * The name a stranger's file arrived with, made safe to store, show and offer as a download
 * name: no folders, control or text-direction characters, and at most MAX_LENGTH characters
 * with its extension kept.
 */
final class UploadName
{
    public const int MAX_LENGTH = 120;

    public static function clean(string $name): string
    {
        $name = (string) preg_replace('/[\p{C}\x{2028}\x{2029}]+/u', '', mb_scrub($name, 'UTF-8'));
        $name = trim((string) preg_replace('/[\\\\\/:*?"<>|]+/u', '-', $name), ' .-');

        if ($name === '') {
            return 'file';
        }

        if (mb_strlen($name) <= self::MAX_LENGTH) {
            return $name;
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $extension = $extension !== '' && mb_strlen($extension) <= 10 ? '.'.$extension : '';

        return mb_substr($name, 0, self::MAX_LENGTH - mb_strlen($extension)).$extension;
    }
}
