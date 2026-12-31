<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\File;

/**
 * Builds a list of demo accounts. While it runs, queued work (image sizes, alerts) runs at once
 * and mail goes to the log, so the demo never emails anyone and its pictures are ready without
 * a queue worker; the image optimizers are skipped, as the pictures are drawn here.
 */
final class DemoRun
{
    /** @var list<string> the PHP extensions the demo needs */
    private const array EXTENSIONS = ['gd', 'intl'];

    /**
     * @return list<string>
     */
    public static function missingExtensions(): array
    {
        return array_values(array_filter(self::EXTENSIONS, static fn (string $extension): bool => ! extension_loaded($extension)));
    }

    /**
     * @param  list<array<string, mixed>>  $personas
     * @param  Closure(User): void  $built  called with each owner when their account is ready
     */
    public static function build(array $personas, User $staff, float $imageSize, Closure $built): void
    {
        config([
            'queue.default' => 'sync',
            'media-library.queue_connection_name' => 'sync',
            'mail.default' => 'log',
            'billing.gateway' => 'manual',
            'media-library.image_optimizers' => [],
        ]);

        $today = CarbonImmutable::now();
        // One folder per run, so two at once (parallel tests) do not delete each other's pictures.
        $directory = storage_path('framework/demo-images-'.bin2hex(random_bytes(4)));
        DemoRandom::seed(2027);

        try {
            $builder = new DemoAccountBuilder(new DemoImages($directory, $imageSize), new DemoCv($directory), $staff, $today);

            foreach ($personas as $persona) {
                $built($builder->build($persona));
            }
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
            File::deleteDirectory($directory);
        }
    }
}
