<?php

declare(strict_types=1);

namespace App\Support\Operations;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Filesystem\Filesystem as Disk;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PDO;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * The backup archives (P4-13, config/backup.php): one zip per run, named
 * tawasol-backup-{Y-m-d-His}.zip (UTC) in backup.folder on backup.disk, holding
 *
 * - manifest.json: what the archive is, when it was made, the database dump's checksum
 *   and how many files of each disk it holds (never encrypted; no personal data);
 * - database/database.sqlite (a VACUUM INTO copy) or database/database.sql (mysqldump);
 * - files/{disk}/{path}: every file of the backup.file_disks, but the backup folder itself
 *   and the backup.exclude patterns.
 *
 * With backup.password set, every entry but the manifest is encrypted with AES-256.
 * Archives are built in storage/framework/backups and then copied to the backup disk, so
 * the disk can be S3-compatible storage off the server.
 *
 * @phpstan-type Manifest array{format: string, version: int, created_at: string, app: string, environment: string, encrypted: bool, database: array{driver: string, entry: string, bytes: int, sha256: string}, files: array<string, array{count: int, bytes: int}>}
 * @phpstan-type Check array{check: string, ok: bool, detail: string}
 */
final class Backups
{
    public const string FORMAT = 'tawasol.backup';

    public const int VERSION = 1;

    private const string NAME_PATTERN = '/\Atawasol-backup-(\d{4}-\d{2}-\d{2}-\d{6})\.zip\z/';

    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly FilesystemManager $storage,
        private readonly DatabaseManager $database,
        private readonly Filesystem $files,
        private readonly Config $config,
    ) {}

    /**
     * Writes a new archive to the backup disk.
     *
     * @return array{path: string, bytes: int, manifest: Manifest}
     */
    public function create(CarbonImmutable $now, bool $withFiles = true): array
    {
        return $this->inWorkDirectory(function (string $work) use ($now, $withFiles): array {
            $name = 'tawasol-backup-'.$now->utc()->format('Y-m-d-His').'.zip';
            $zipPath = $work.'/'.$name;
            $password = $this->password();

            $zip = new ZipArchive;

            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The archive could not be created.');
            }

            $dump = $this->dumpDatabase($work);
            $this->add($zip, $dump['file'], $dump['entry'], $password);

            $manifest = [
                'format' => self::FORMAT,
                'version' => self::VERSION,
                'created_at' => $now->utc()->toIso8601String(),
                'app' => (string) $this->config->get('app.name'),
                'environment' => (string) $this->config->get('app.env'),
                'encrypted' => $password !== null,
                'database' => [
                    'driver' => $dump['driver'],
                    'entry' => $dump['entry'],
                    'bytes' => (int) filesize($dump['file']),
                    'sha256' => (string) hash_file('sha256', $dump['file']),
                ],
                'files' => $withFiles ? $this->addFiles($zip, $work, $password) : [],
            ];

            $zip->addFromString('manifest.json', json_encode($manifest, self::JSON_FLAGS));

            if (! $zip->close()) {
                throw new RuntimeException('The archive could not be written.');
            }

            $path = $this->folder().'/'.$name;
            $stream = fopen($zipPath, 'rb');

            try {
                $stored = $stream !== false && $this->disk()->writeStream($path, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if (! $stored) {
                throw new RuntimeException('The archive could not be stored on the backup disk.');
            }

            return ['path' => $path, 'bytes' => (int) filesize($zipPath), 'manifest' => $manifest];
        });
    }

    /**
     * Deletes the archives older than backup.keep_days, but never the newest one.
     *
     * @return list<string> the paths deleted
     */
    public function prune(CarbonImmutable $now): array
    {
        $cutoff = $now->subDays(max(1, (int) $this->config->get('backup.keep_days', 30)));
        $deleted = [];

        foreach (array_slice($this->archives(), 1, preserve_keys: true) as $path => $createdAt) {
            if ($createdAt->lessThan($cutoff) && $this->disk()->delete($path)) {
                $deleted[] = $path;
            }
        }

        return $deleted;
    }

    /**
     * The archives on the backup disk, newest first.
     *
     * @return array<string, CarbonImmutable> path => when it was made
     */
    public function archives(): array
    {
        $found = [];

        foreach ($this->disk()->files($this->folder()) as $path) {
            $createdAt = $this->createdAt(basename($path));

            if ($createdAt !== null) {
                $found[$path] = $createdAt;
            }
        }

        uasort($found, static fn (CarbonImmutable $first, CarbonImmutable $second): int => $second <=> $first);

        return $found;
    }

    /**
     * The path on the backup disk of an archive given by its file name or path, or of the newest.
     */
    public function resolve(?string $archive): string
    {
        if ($archive === null || $archive === '') {
            $newest = array_key_first($this->archives());

            if ($newest === null) {
                throw new RuntimeException('There is no backup archive in "'.$this->folder().'" on the "'.$this->diskName().'" disk.');
            }

            return $newest;
        }

        foreach ([$archive, $this->folder().'/'.basename($archive)] as $path) {
            if ($this->disk()->exists($path)) {
                return $path;
            }
        }

        throw new RuntimeException('The archive "'.$archive.'" is not on the "'.$this->diskName().'" disk.');
    }

    /**
     * Checks an archive without changing anything: the manifest, the database dump's
     * checksum and contents, and the number of files of each disk.
     *
     * @return array{manifest: Manifest|null, checks: list<Check>, ok: bool}
     */
    public function inspect(string $path): array
    {
        return $this->withArchive($path, fn (ZipArchive $zip, ?array $manifest, array $checks): array => [
            'manifest' => $manifest,
            'checks' => $checks,
            'ok' => $this->passed($checks),
        ]);
    }

    /**
     * Restores an archive that passes inspect(): the database is replaced by the dump, and
     * every file in it is written back to its disk (files that are not in it stay).
     *
     * @return array{database: string, files: array<string, int>}
     */
    public function restore(string $path, bool $withFiles = true): array
    {
        return $this->withArchive($path, function (ZipArchive $zip, ?array $manifest, array $checks, string $work) use ($withFiles): array {
            if ($manifest === null || ! $this->passed($checks)) {
                throw new RuntimeException('The archive did not pass its checks; nothing was restored.');
            }

            $dump = $work.'/'.$manifest['database']['entry'];
            $restored = ['database' => $this->restoreDatabase($manifest['database']['driver'], $dump), 'files' => []];

            if ($withFiles) {
                foreach (array_keys($manifest['files']) as $diskName) {
                    $restored['files'][$diskName] = $this->restoreFiles($zip, $work, $diskName);
                }
            }

            return $restored;
        });
    }

    /**
     * @template TResult
     *
     * @param  Closure(ZipArchive, Manifest|null, list<Check>, string): TResult  $callback
     * @return TResult
     */
    private function withArchive(string $path, Closure $callback): mixed
    {
        return $this->inWorkDirectory(function (string $work) use ($path, $callback): mixed {
            $zip = new ZipArchive;

            if ($zip->open($this->localCopy($this->disk(), $path, $work), ZipArchive::RDONLY) !== true) {
                return $callback($zip, null, [['check' => 'archive', 'ok' => false, 'detail' => 'Not a readable zip file.']], $work);
            }

            try {
                $password = $this->password();

                if ($password !== null) {
                    $zip->setPassword($password);
                }

                [$manifest, $checks] = $this->verify($zip, $work);

                return $callback($zip, $manifest, $checks, $work);
            } finally {
                $zip->close();
            }
        });
    }

    /**
     * @return array{0: Manifest|null, 1: list<Check>}
     */
    private function verify(ZipArchive $zip, string $work): array
    {
        $manifest = $this->manifest($zip);

        if ($manifest === null) {
            return [null, [['check' => 'manifest', 'ok' => false, 'detail' => 'No valid manifest.json: not a Tawasol backup, or a newer format.']]];
        }

        $checks = [['check' => 'manifest', 'ok' => true, 'detail' => 'Made '.$manifest['created_at'].' by '.$manifest['app'].' ('.$manifest['environment'].')'.($manifest['encrypted'] ? ', encrypted' : '').'.']];

        if ($manifest['encrypted'] && $this->password() === null) {
            $checks[] = ['check' => 'password', 'ok' => false, 'detail' => 'The archive is encrypted: set BACKUP_PASSWORD to the password it was made with.'];

            return [$manifest, $checks];
        }

        $entry = $manifest['database']['entry'];

        if (! @$zip->extractTo($work, [$entry])) {
            $checks[] = ['check' => 'database', 'ok' => false, 'detail' => 'The dump could not be read'.($manifest['encrypted'] ? ' (wrong password?).' : '.')];

            return [$manifest, $checks];
        }

        $dump = $work.'/'.$entry;
        $matches = hash_equals($manifest['database']['sha256'], (string) hash_file('sha256', $dump));
        $checks[] = ['check' => 'checksum', 'ok' => $matches, 'detail' => $matches ? 'The dump matches its SHA-256.' : 'The dump does not match its SHA-256: the archive is damaged.'];

        if ($matches) {
            $checks[] = $manifest['database']['driver'] === 'sqlite' ? $this->checkSqlite($dump) : $this->checkSqlDump($dump);
        }

        foreach ($manifest['files'] as $diskName => $summary) {
            $count = $this->entryCount($zip, 'files/'.$diskName.'/');
            $checks[] = [
                'check' => 'files: '.$diskName,
                'ok' => $count === $summary['count'],
                'detail' => $count.' of '.$summary['count'].' files ('.$this->megabytes($summary['bytes']).').',
            ];
        }

        return [$manifest, $checks];
    }

    /**
     * @return Manifest|null
     */
    private function manifest(ZipArchive $zip): ?array
    {
        $json = $zip->getFromName('manifest.json');

        try {
            $manifest = is_string($json) ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : null;
        } catch (Throwable) {
            return null;
        }

        if (! is_array($manifest) || ($manifest['format'] ?? null) !== self::FORMAT || ($manifest['version'] ?? null) !== self::VERSION) {
            return null;
        }

        $database = $manifest['database'] ?? null;
        $entry = is_array($database) ? ($database['entry'] ?? null) : null;

        if (! is_array($database) || ! in_array($entry, ['database/database.sqlite', 'database/database.sql'], true) || ! is_string($database['sha256'] ?? null) || ! is_array($manifest['files'] ?? null)) {
            return null;
        }

        /** @var Manifest $manifest */
        return $manifest;
    }

    /**
     * @return Check
     */
    private function checkSqlite(string $file): array
    {
        try {
            $pdo = new PDO('sqlite:'.$file, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $integrity = implode(' ', $this->column($pdo, 'PRAGMA integrity_check'));
            $tables = $this->column($pdo, "select name from sqlite_master where type = 'table' and name not like 'sqlite_%'");
            $counts = [];

            foreach (array_intersect(['users', 'workspaces', 'websites', 'leads', 'subscriptions'], $tables) as $table) {
                $counts[] = $table.' '.implode('', $this->column($pdo, 'select count(*) from "'.$table.'"'));
            }

            $pdo = null;
        } catch (Throwable) {
            return ['check' => 'database', 'ok' => false, 'detail' => 'The SQLite copy cannot be opened.'];
        }

        return [
            'check' => 'database',
            'ok' => $integrity === 'ok' && $tables !== [],
            'detail' => 'SQLite integrity '.$integrity.', '.count($tables).' tables'.($counts !== [] ? ': '.implode(', ', $counts) : '').'.',
        ];
    }

    /**
     * The first column of every row of a query, as strings.
     *
     * @return list<string>
     */
    private function column(PDO $pdo, string $sql): array
    {
        $statement = $pdo->query($sql);

        if ($statement === false) {
            return [];
        }

        return array_values(array_map(static fn (mixed $value): string => is_scalar($value) ? (string) $value : '', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * @return Check
     */
    private function checkSqlDump(string $file): array
    {
        $size = (int) filesize($file);
        $handle = fopen($file, 'rb');
        $head = '';
        $tail = '';

        if ($handle !== false) {
            $head = (string) fread($handle, 512);
            fseek($handle, max(0, $size - 512));
            $tail = (string) fread($handle, 512);
            fclose($handle);
        }

        $complete = (str_contains($head, 'MySQL dump') || str_contains($head, 'MariaDB dump')) && str_contains($tail, 'Dump completed');

        return ['check' => 'database', 'ok' => $complete, 'detail' => $complete ? 'A complete mysqldump file ('.$this->megabytes($size).').' : 'Not a complete mysqldump file.'];
    }

    private function restoreDatabase(string $driver, string $dump): string
    {
        $name = $this->connectionName();
        /** @var array<string, mixed> $connection */
        $connection = (array) $this->config->get('database.connections.'.$name);
        $target = (string) ($connection['database'] ?? '');
        $mysqlFamily = ['mysql', 'mariadb'];
        $sameKind = ($connection['driver'] ?? null) === $driver
            || (in_array($driver, $mysqlFamily, true) && in_array($connection['driver'] ?? null, $mysqlFamily, true));

        if (! $sameKind) {
            throw new RuntimeException('The archive holds a '.$driver.' database, but the "'.$name.'" connection is not one.');
        }

        if ($driver === 'sqlite') {
            if ($target === '' || $target === ':memory:') {
                throw new RuntimeException('The "'.$name.'" connection is not an SQLite file.');
            }

            $this->database->purge($name);
            $this->files->delete([$target.'-wal', $target.'-shm']);
            $this->files->copy($dump, $target.'.restoring');
            $this->files->move($target.'.restoring', $target);

            return $target;
        }

        $input = fopen($dump, 'rb');

        try {
            $result = Process::env(['MYSQL_PWD' => (string) ($connection['password'] ?? '')])
                ->timeout(3600)
                ->input($input === false ? null : $input)
                ->run([(string) $this->config->get('backup.mysql', 'mysql'), ...$this->mysqlArguments($connection), $target]);
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
        }

        if ($result->failed()) {
            throw new RuntimeException('mysql could not load the dump: '.Str::limit(trim($result->errorOutput()), 300));
        }

        $this->database->purge($name);

        return $target;
    }

    private function restoreFiles(ZipArchive $zip, string $work, string $diskName): int
    {
        if (! is_array($this->config->get('filesystems.disks.'.$diskName))) {
            return 0;
        }

        $prefix = 'files/'.$diskName.'/';
        $entries = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = (string) $zip->getNameIndex($index);

            if (str_starts_with($entry, $prefix) && ! str_ends_with($entry, '/') && ! str_contains($entry, '..')) {
                $entries[] = $entry;
            }
        }

        $disk = $this->storage->disk($diskName);

        foreach (array_chunk($entries, 200) as $chunk) {
            if (! $zip->extractTo($work, $chunk)) {
                throw new RuntimeException('The files of the "'.$diskName.'" disk could not be read from the archive.');
            }

            foreach ($chunk as $entry) {
                $stream = fopen($work.'/'.$entry, 'rb');

                try {
                    if ($stream === false || ! $disk->writeStream(substr($entry, strlen($prefix)), $stream)) {
                        throw new RuntimeException('The file "'.$entry.'" could not be written back.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $this->files->delete($work.'/'.$entry);
            }
        }

        return count($entries);
    }

    /**
     * @return array{driver: string, file: string, entry: string}
     */
    private function dumpDatabase(string $work): array
    {
        $name = $this->connectionName();
        /** @var array<string, mixed> $connection */
        $connection = (array) $this->config->get('database.connections.'.$name);
        $driver = (string) ($connection['driver'] ?? '');

        return match ($driver) {
            'sqlite' => $this->copySqlite($connection, $work),
            'mysql', 'mariadb' => $this->dumpMysql($driver, $connection, $work),
            default => throw new RuntimeException('Backups support SQLite, MySQL and MariaDB, not "'.$driver.'".'),
        };
    }

    /**
     * A consistent copy of the database file while the app keeps writing to it.
     *
     * @param  array<string, mixed>  $connection
     * @return array{driver: string, file: string, entry: string}
     */
    private function copySqlite(array $connection, string $work): array
    {
        $source = (string) ($connection['database'] ?? '');

        if ($source === '' || $source === ':memory:' || ! is_file($source)) {
            throw new RuntimeException('The SQLite database is not a file, so it cannot be backed up.');
        }

        $target = $work.'/database.sqlite';
        $pdo = new PDO('sqlite:'.$source, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('VACUUM INTO '.$pdo->quote($target));
        $pdo = null;

        return ['driver' => 'sqlite', 'file' => $target, 'entry' => 'database/database.sqlite'];
    }

    /**
     * mysqldump in one transaction (no lock on InnoDB tables), with the password in the
     * environment rather than on the command line.
     *
     * @param  array<string, mixed>  $connection
     * @return array{driver: string, file: string, entry: string}
     */
    private function dumpMysql(string $driver, array $connection, string $work): array
    {
        $target = $work.'/database.sql';

        $result = Process::env(['MYSQL_PWD' => (string) ($connection['password'] ?? '')])
            ->timeout(3600)
            ->run([
                (string) $this->config->get('backup.mysqldump', 'mysqldump'),
                ...$this->mysqlArguments($connection),
                '--single-transaction',
                '--quick',
                '--no-tablespaces',
                '--hex-blob',
                '--default-character-set=utf8mb4',
                '--result-file='.$target,
                (string) ($connection['database'] ?? ''),
            ]);

        if ($result->failed() || ! is_file($target)) {
            throw new RuntimeException('mysqldump failed: '.Str::limit(trim($result->errorOutput()), 300));
        }

        return ['driver' => $driver, 'file' => $target, 'entry' => 'database/database.sql'];
    }

    /**
     * @param  array<string, mixed>  $connection
     * @return list<string>
     */
    private function mysqlArguments(array $connection): array
    {
        $socket = (string) ($connection['unix_socket'] ?? '');
        $host = (string) ($connection['host'] ?? '127.0.0.1');
        $port = (string) ($connection['port'] ?? '3306');

        return [
            ...($socket !== '' ? ['--socket='.$socket] : ['--host='.$host, '--port='.$port]),
            '--user='.(string) ($connection['username'] ?? ''),
        ];
    }

    /**
     * @return array<string, array{count: int, bytes: int}>
     */
    private function addFiles(ZipArchive $zip, string $work, ?string $password): array
    {
        $summary = [];
        /** @var list<string> $diskNames */
        $diskNames = (array) $this->config->get('backup.file_disks', []);

        foreach ($diskNames as $diskName) {
            $disk = $this->storage->disk($diskName);
            $count = 0;
            $bytes = 0;

            foreach ($disk->allFiles() as $path) {
                if ($this->excluded($diskName, $path)) {
                    continue;
                }

                $file = $this->localCopy($disk, $path, $work.'/downloads');
                $this->add($zip, $file, 'files/'.$diskName.'/'.$path, $password);
                $count++;
                $bytes += (int) filesize($file);
            }

            $summary[$diskName] = ['count' => $count, 'bytes' => $bytes];
        }

        return $summary;
    }

    private function excluded(string $diskName, string $path): bool
    {
        if ($diskName === $this->diskName() && str_starts_with($path, $this->folder().'/')) {
            return true;
        }

        /** @var list<string> $patterns */
        $patterns = (array) $this->config->get('backup.exclude', []);

        return Str::is($patterns, $path);
    }

    private function add(ZipArchive $zip, string $file, string $entry, ?string $password): void
    {
        if (! $zip->addFile($file, $entry)) {
            throw new RuntimeException('"'.$entry.'" could not be added to the archive.');
        }

        if ($password !== null && ! $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $password)) {
            throw new RuntimeException('"'.$entry.'" could not be encrypted.');
        }
    }

    /**
     * The file's path on this server: its own on a local disk, else a copy in $directory.
     */
    private function localCopy(Disk $disk, string $path, string $directory): string
    {
        if ($disk instanceof FilesystemAdapter && $disk->getAdapter() instanceof LocalFilesystemAdapter) {
            return $disk->path($path);
        }

        $copy = $directory.'/'.Str::uuid()->toString();
        $this->files->ensureDirectoryExists($directory);
        $source = $disk->readStream($path);
        $target = fopen($copy, 'wb');

        try {
            if (! is_resource($source) || $target === false || stream_copy_to_stream($source, $target) === false) {
                throw new RuntimeException('"'.$path.'" could not be copied from its disk.');
            }
        } finally {
            foreach ([$source, $target] as $handle) {
                if (is_resource($handle)) {
                    fclose($handle);
                }
            }
        }

        return $copy;
    }

    private function entryCount(ZipArchive $zip, string $prefix): int
    {
        $count = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = (string) $zip->getNameIndex($index);

            if (str_starts_with($entry, $prefix) && ! str_ends_with($entry, '/')) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @template TResult
     *
     * @param  Closure(string): TResult  $callback
     * @return TResult
     */
    private function inWorkDirectory(Closure $callback): mixed
    {
        $work = storage_path('framework/backups/'.Str::random(20));
        $this->files->ensureDirectoryExists($work);

        try {
            return $callback($work);
        } finally {
            $this->files->deleteDirectory($work);
        }
    }

    /**
     * @param  list<Check>  $checks
     */
    private function passed(array $checks): bool
    {
        return $checks !== [] && array_filter($checks, static fn (array $check): bool => ! $check['ok']) === [];
    }

    private function createdAt(string $name): ?CarbonImmutable
    {
        if (preg_match(self::NAME_PATTERN, $name, $matches) !== 1) {
            return null;
        }

        $createdAt = CarbonImmutable::createFromFormat('Y-m-d-His', $matches[1], 'UTC');

        return $createdAt instanceof CarbonImmutable ? $createdAt : null;
    }

    private function megabytes(int $bytes): string
    {
        return number_format($bytes / 1_048_576, 1).' MB';
    }

    private function password(): ?string
    {
        $password = $this->config->get('backup.password');

        return is_string($password) && $password !== '' ? $password : null;
    }

    private function connectionName(): string
    {
        $name = $this->config->get('backup.connection');

        return is_string($name) && $name !== '' ? $name : (string) $this->config->get('database.default');
    }

    private function disk(): Disk
    {
        return $this->storage->disk($this->diskName());
    }

    private function diskName(): string
    {
        return (string) $this->config->get('backup.disk', 'local');
    }

    private function folder(): string
    {
        return trim((string) $this->config->get('backup.folder', 'backups'), '/');
    }
}
