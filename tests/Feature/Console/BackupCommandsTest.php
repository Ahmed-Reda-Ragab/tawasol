<?php

declare(strict_types=1);

use App\Support\Operations\Backups;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->backupSource = storage_path('framework/testing/backup-source-'.Str::random(12).'.sqlite');
    File::ensureDirectoryExists(dirname($this->backupSource));

    $pdo = new PDO('sqlite:'.$this->backupSource);
    $pdo->exec('create table users (id integer primary key, name text not null)');
    $pdo->exec("insert into users (name) values ('Mona'), ('Omar')");
    $pdo = null;

    config([
        'database.connections.backup_source' => ['driver' => 'sqlite', 'database' => $this->backupSource, 'prefix' => '', 'foreign_key_constraints' => true],
        'backup.connection' => 'backup_source',
        'backup.disk' => 'backups',
        'backup.folder' => 'backups',
        'backup.file_disks' => ['local', 'public'],
        'backup.keep_days' => 30,
        'backup.password' => null,
    ]);

    Storage::fake('backups');
    Storage::fake('local');
    Storage::fake('public');
    $this->travelTo(CarbonImmutable::parse('2027-01-15 02:30:00', 'UTC'));
});

afterEach(function (): void {
    DB::purge('backup_source');
    File::delete([$this->backupSource, $this->backupSource.'.restoring']);
});

/**
 * The names of the entries of an archive on the faked backup disk.
 *
 * @return list<string>
 */
function backupEntries(string $path, string $disk = 'backups'): array
{
    $zip = new ZipArchive;
    $zip->open(Storage::disk($disk)->path($path));
    $entries = [];

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $entries[] = (string) $zip->getNameIndex($index);
    }

    $zip->close();
    sort($entries);

    return $entries;
}

function backupUserCount(): int
{
    DB::purge('backup_source');

    return DB::connection('backup_source')->table('users')->count();
}

it('writes a dated archive with the database, the uploaded files and a manifest', function (): void {
    Storage::disk('local')->put('workspaces/7/originals/photo.jpg', 'original');
    Storage::disk('local')->put('workspaces/7/exports/export.zip', 'a temporary export');
    Storage::disk('public')->put('media/12/photo.webp', 'web image');

    $this->artisan('backup:run')
        ->expectsOutputToContain('backups/tawasol-backup-2027-01-15-023000.zip')
        ->assertSuccessful();

    $path = 'backups/tawasol-backup-2027-01-15-023000.zip';
    $zip = new ZipArchive;
    $zip->open(Storage::disk('backups')->path($path));
    $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
    $zip->close();

    expect(backupEntries($path))->toBe([
        'database/database.sqlite',
        'files/local/workspaces/7/originals/photo.jpg',
        'files/public/media/12/photo.webp',
        'manifest.json',
    ])
        ->and($manifest)->toMatchArray(['format' => Backups::FORMAT, 'version' => Backups::VERSION, 'created_at' => '2027-01-15T02:30:00+00:00', 'encrypted' => false])
        ->and($manifest['database']['driver'])->toBe('sqlite')
        ->and($manifest['files'])->toEqual(['local' => ['count' => 1, 'bytes' => 8], 'public' => ['count' => 1, 'bytes' => 9]]);
});

it('backs up the database only when asked', function (): void {
    Storage::disk('public')->put('media/12/photo.webp', 'web image');

    $this->artisan('backup:run', ['--no-files' => true])->assertSuccessful();

    expect(backupEntries('backups/tawasol-backup-2027-01-15-023000.zip'))->toBe(['database/database.sqlite', 'manifest.json']);
});

it('leaves its own archives out when they are kept on a disk it backs up', function (): void {
    config(['backup.disk' => 'local']);
    Storage::disk('local')->put('backups/tawasol-backup-2027-01-14-023000.zip', 'yesterday');
    Storage::disk('local')->put('cvs/cv.pdf', 'cv');

    $this->artisan('backup:run')->assertSuccessful();

    expect(backupEntries('backups/tawasol-backup-2027-01-15-023000.zip', 'local'))->toBe([
        'database/database.sqlite',
        'files/local/cvs/cv.pdf',
        'manifest.json',
    ]);
});

it('deletes the archives older than the retention period', function (): void {
    foreach (['2026-12-01-023000', '2026-12-15-023000', '2027-01-05-023000', 'notes'] as $name) {
        Storage::disk('backups')->put('backups/tawasol-backup-'.$name.'.zip', 'old');
    }

    $this->artisan('backup:run')
        ->expectsOutputToContain('Deleted the expired backups/tawasol-backup-2026-12-01-023000.zip.')
        ->assertSuccessful();

    expect(Storage::disk('backups')->files('backups'))->toEqualCanonicalizing([
        'backups/tawasol-backup-2027-01-05-023000.zip',
        'backups/tawasol-backup-2027-01-15-023000.zip',
        'backups/tawasol-backup-notes.zip',
    ]);
});

it('never deletes the newest archive, however old', function (): void {
    Storage::disk('backups')->put('backups/tawasol-backup-2026-06-01-023000.zip', 'old');

    expect(app(Backups::class)->prune(CarbonImmutable::now()))->toBe([])
        ->and(Storage::disk('backups')->exists('backups/tawasol-backup-2026-06-01-023000.zip'))->toBeTrue();
});

it('checks the newest archive in a dry run without changing anything', function (): void {
    Storage::disk('public')->put('media/12/photo.webp', 'web image');
    $this->artisan('backup:run')->assertSuccessful();
    DB::connection('backup_source')->table('users')->where('name', 'Omar')->delete();

    $this->artisan('backup:restore', ['--dry-run' => true])
        ->expectsOutputToContain('backups/tawasol-backup-2027-01-15-023000.zip')
        ->expectsOutputToContain('Dry run: the archive can be restored. Nothing was changed.')
        ->assertSuccessful();

    expect(backupUserCount())->toBe(1);
});

it('restores the database and the files', function (): void {
    Storage::disk('public')->put('media/12/photo.webp', 'web image');
    $this->artisan('backup:run')->assertSuccessful();
    DB::connection('backup_source')->table('users')->where('name', 'Omar')->delete();
    Storage::disk('public')->delete('media/12/photo.webp');
    Storage::disk('public')->put('media/13/new.webp', 'uploaded after the backup');

    $this->artisan('backup:restore', ['archive' => 'tawasol-backup-2027-01-15-023000.zip', '--force' => true])
        ->expectsOutputToContain('Wrote 1 files back to the "public" disk.')
        ->assertSuccessful();

    expect(backupUserCount())->toBe(2)
        ->and(Storage::disk('public')->get('media/12/photo.webp'))->toBe('web image')
        ->and(Storage::disk('public')->exists('media/13/new.webp'))->toBeTrue();
});

it('asks before restoring, and restores nothing when the answer is no', function (): void {
    $this->artisan('backup:run')->assertSuccessful();
    DB::connection('backup_source')->table('users')->where('name', 'Omar')->delete();

    $this->artisan('backup:restore')
        ->expectsConfirmation('This replaces the whole "backup_source" database and writes the archive\'s files back to their disks. Continue?', 'no')
        ->expectsOutputToContain('Nothing was restored.')
        ->assertFailed();

    expect(backupUserCount())->toBe(1);
});

it('refuses a damaged archive', function (): void {
    $this->artisan('backup:run')->assertSuccessful();
    $zip = new ZipArchive;
    $zip->open(Storage::disk('backups')->path('backups/tawasol-backup-2027-01-15-023000.zip'));
    $zip->addFromString('database/database.sqlite', 'not the database');
    $zip->close();
    DB::connection('backup_source')->table('users')->where('name', 'Omar')->delete();

    $this->artisan('backup:restore', ['--force' => true])
        ->expectsOutputToContain('The archive did not pass its checks; nothing was restored.')
        ->assertFailed();

    expect(backupUserCount())->toBe(1);
});

it('fails for an archive that is not there, or when there is none', function (): void {
    $this->artisan('backup:restore', ['--dry-run' => true])
        ->expectsOutputToContain('There is no backup archive')
        ->assertFailed();

    $this->artisan('backup:restore', ['archive' => 'tawasol-backup-2020-01-01-000000.zip', '--dry-run' => true])
        ->expectsOutputToContain('is not on the "backups" disk')
        ->assertFailed();
});

it('encrypts every entry but the manifest with the backup password, which a restore needs', function (): void {
    config(['backup.password' => 'correct horse battery staple']);
    Storage::disk('public')->put('media/12/photo.webp', 'web image');
    $this->artisan('backup:run')->expectsOutputToContain('encrypted')->assertSuccessful();

    $zip = new ZipArchive;
    $zip->open(Storage::disk('backups')->path('backups/tawasol-backup-2027-01-15-023000.zip'));
    $methods = [];

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $methods[(string) $zip->getNameIndex($index)] = $zip->statIndex($index)['encryption_method'];
    }

    $zip->close();

    expect($methods)->toEqual([
        'database/database.sqlite' => ZipArchive::EM_AES_256,
        'files/public/media/12/photo.webp' => ZipArchive::EM_AES_256,
        'manifest.json' => ZipArchive::EM_NONE,
    ]);

    config(['backup.password' => null]);
    $this->artisan('backup:restore', ['--dry-run' => true])->expectsOutputToContain('set BACKUP_PASSWORD')->assertFailed();

    config(['backup.password' => 'wrong password']);
    $this->artisan('backup:restore', ['--dry-run' => true])->assertFailed();

    config(['backup.password' => 'correct horse battery staple']);
    $this->artisan('backup:restore', ['--dry-run' => true])->assertSuccessful();
});

it('dumps MySQL with mysqldump in one transaction, keeping the password off the command line', function (): void {
    config(['database.connections.backup_source' => [
        'driver' => 'mysql', 'host' => 'db.internal', 'port' => '3306', 'database' => 'tawasol',
        'username' => 'tawasol', 'password' => 'secret-db-password', 'unix_socket' => '',
    ]]);

    Process::fake(function (PendingProcess $process) {
        $command = (array) $process->command;
        $resultFile = collect($command)->first(static fn (string $argument): bool => str_starts_with($argument, '--result-file='));

        if (is_string($resultFile)) {
            file_put_contents(substr($resultFile, strlen('--result-file=')), "-- MySQL dump 10.13\nCREATE TABLE `users` (`id` int);\n-- Dump completed on 2027-01-15\n");
        }

        return Process::result();
    });

    $this->artisan('backup:run', ['--no-files' => true])->assertSuccessful();
    $this->artisan('backup:restore', ['--force' => true, '--no-files' => true])->assertSuccessful();

    Process::assertRan(static fn (PendingProcess $process): bool => ($process->command[0] ?? null) === 'mysqldump'
        && in_array('--single-transaction', (array) $process->command, true)
        && in_array('--host=db.internal', (array) $process->command, true)
        && ! str_contains(implode(' ', (array) $process->command), 'secret-db-password')
        && ($process->environment['MYSQL_PWD'] ?? null) === 'secret-db-password');

    Process::assertRan(static fn (PendingProcess $process): bool => ($process->command[0] ?? null) === 'mysql'
        && end($process->command) === 'tawasol'
        && ($process->environment['MYSQL_PWD'] ?? null) === 'secret-db-password');
});

it('explains that an in-memory database cannot be backed up', function (): void {
    config([
        'database.connections.backup-memory' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'backup.connection' => 'backup-memory',
    ]);

    $this->artisan('backup:run')
        ->expectsOutputToContain('The SQLite database is not a file, so it cannot be backed up.')
        ->assertFailed();
});

it('runs every day', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(static fn (Event $event): bool => str_contains((string) $event->command, 'backup:run'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('30 2 * * *');
});
