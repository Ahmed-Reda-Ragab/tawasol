<?php

declare(strict_types=1);

/*
 * Where uploaded files live (ADR-008, P2-03). Collections read their disks from here
 * (Website::registerMediaCollections, ProfessionalProfile::registerMediaCollections),
 * so moving files to object storage later is a matter of configuration:
 *
 * - originals: private. The upload as it came (EXIF included); never served to visitors.
 * - conversions: public. The re-encoded webp sizes the websites show.
 *
 * Every media row stores the disk names it was saved with, so files uploaded before a
 * change stay where they are until they are copied and their rows updated.
 *
 * The queue the conversions run on is media-library.queue_name (MEDIA_QUEUE, "media").
 */

return [

    'disks' => [
        'originals' => env('MEDIA_ORIGINALS_DISK', 'local'),
        'conversions' => env('MEDIA_CONVERSIONS_DISK', 'public'),
    ],

    /*
     * media:regenerate-missing only picks up uploads older than this many minutes,
     * so it does not queue the same work again while the first job still waits.
     */
    'regenerate_after_minutes' => (int) env('MEDIA_REGENERATE_AFTER_MINUTES', 10),

    /*
     * The largest CV a profile takes (P2-18), in kilobytes: one PDF per language, kept on
     * the originals disk and only streamed by the CV download routes.
     */
    'cv_max_kilobytes' => (int) env('MEDIA_CV_MAX_KB', 5120),

];
