<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Modules\Workspace\Contracts\WorkspaceExportFiles;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use App\Support\Tenancy\WorkspaceContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * The zips of the workspace export (P3-13). Each holds workspace.json (what the
 * file is, when it was made and the workspace's settings) and one JSON file per
 * key of the tagged WorkspaceExportSection implementations, with the files of the tagged
 * WorkspaceExportFiles ones (S27). They are kept on the
 * private originals disk under workspaces/{id}/exports/, so deleting a workspace's
 * files removes them, are downloaded through a signed link that works for
 * LINK_HOURS, and are pruned after that.
 */
final class WorkspaceExports
{
    public const int LINK_HOURS = 72;

    public const string FORMAT = 'tawasol.workspace-export';

    public const int VERSION = 1;

    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    public function __construct(private readonly Container $container) {}

    /**
     * Builds the zip of the current workspace and returns its token (the file name
     * without .zip). Run it inside that workspace.
     *
     * @return array{token: string, files: int}
     */
    public function build(WorkspaceContext $workspace): array
    {
        $files = ['workspace' => [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => CarbonImmutable::now()->toIso8601ZuluString(),
            'workspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'default_locale' => $workspace->defaultLocale->value,
                'timezone' => $workspace->timezone,
                'country' => $workspace->country,
                'currency' => $workspace->currency,
            ],
        ]];

        /** @var iterable<WorkspaceExportSection> $sections */
        $sections = $this->container->tagged(WorkspaceExportSection::TAG);

        foreach ($sections as $section) {
            $files += $section->export();
        }

        $token = Str::lower((string) Str::ulid());
        $local = sys_get_temp_dir().DIRECTORY_SEPARATOR.'workspace-export-'.$token.'.zip';

        try {
            $zip = new ZipArchive;

            if ($zip->open($local, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Could not open the workspace export zip.');
            }

            foreach ($files as $name => $content) {
                $zip->addFromString($name.'.json', json_encode($content, self::JSON_FLAGS));
            }

            /** @var iterable<WorkspaceExportFiles> $sources */
            $sources = $this->container->tagged(WorkspaceExportFiles::TAG);

            foreach ($sources as $source) {
                foreach ($source->files() as $name => $path) {
                    if (is_file($path)) {
                        $zip->addFile($path, $name);
                    }
                }
            }

            if (! $zip->close()) {
                throw new RuntimeException('Could not write the workspace export zip.');
            }

            $stream = fopen($local, 'rb');

            if ($stream === false) {
                throw new RuntimeException('Could not read the workspace export zip.');
            }

            try {
                $this->disk()->writeStream($this->path($workspace->id, $token), $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        } finally {
            if (is_file($local)) {
                unlink($local);
            }
        }

        return ['token' => $token, 'files' => count($files)];
    }

    /**
     * The signed download link, which works for LINK_HOURS.
     */
    public function url(string $token): string
    {
        return URL::temporarySignedRoute('settings.data.export.show', $this->expiresAt(), ['export' => $token]);
    }

    public function expiresAt(): CarbonImmutable
    {
        return CarbonImmutable::now()->addHours(self::LINK_HOURS);
    }

    /**
     * Where the zip with this token lives for this workspace.
     */
    public function path(string $workspaceId, string $token): string
    {
        return $this->directory($workspaceId).'/'.$token.'.zip';
    }

    public function exists(string $workspaceId, string $token): bool
    {
        return $this->disk()->exists($this->path($workspaceId, $token));
    }

    /**
     * Deletes the zips older than LINK_HOURS, whose links no longer work, and
     * returns how many went.
     */
    public function prune(): int
    {
        $disk = $this->disk();
        $before = CarbonImmutable::now()->subHours(self::LINK_HOURS)->getTimestamp();
        $deleted = 0;

        foreach ($disk->directories('workspaces') as $workspaceDirectory) {
            foreach ($disk->files($workspaceDirectory.'/exports') as $file) {
                if (str_ends_with($file, '.zip') && $disk->lastModified($file) < $before) {
                    $disk->delete($file);
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    public function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk((string) config('media.disks.originals'));

        return $disk;
    }

    private function directory(string $workspaceId): string
    {
        return 'workspaces/'.$workspaceId.'/exports';
    }
}
