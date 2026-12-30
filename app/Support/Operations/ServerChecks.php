<?php

declare(strict_types=1);

namespace App\Support\Operations;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Throwable;

/**
 * What a server needs before Tawasol goes live on it (S2-21), for `php artisan app:check-server`:
 * PHP, its extensions, functions and limits, writable folders, the built files, the database,
 * and the production settings of docks-plan/ops/runbook.md §2. "fail" stops the site or makes
 * it unsafe; "warn" needs a look. It changes nothing and prints no secret.
 *
 * @phpstan-type Check array{name: string, status: 'ok'|'warn'|'fail', note: string}
 */
final class ServerChecks
{
    private const array EXTENSIONS = ['bcmath', 'ctype', 'curl', 'dom', 'exif', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'tokenizer', 'xml', 'zip'];

    public function __construct(
        private readonly Application $app,
        private readonly Config $config,
        private readonly DatabaseManager $database,
    ) {}

    /**
     * @return list<Check>
     */
    public function run(): array
    {
        return [...$this->php(), ...$this->files(), $this->database(), ...$this->settings()];
    }

    /**
     * @return list<Check>
     */
    private function php(): array
    {
        $missing = array_values(array_filter(self::EXTENSIONS, static fn (string $extension): bool => ! extension_loaded($extension)));

        return [
            // Composer refuses to start on an older PHP, so this only says which one runs.
            self::check('PHP version', true, PHP_VERSION, ''),
            self::check('PHP extensions', $missing === [], 'all loaded', 'missing: '.implode(', ', $missing)),
            self::check('proc_open', function_exists('proc_open'), 'allowed', 'disabled: the scheduler and the backups cannot start. Ask the host to allow it'),
            self::check('memory_limit', self::bytes((string) ini_get('memory_limit')) >= 256 * 1_048_576, (string) ini_get('memory_limit'), ini_get('memory_limit').'; large images need 256M (check the website\'s PHP too, it can differ)', 'warn'),
            self::check('Upload size', min(self::bytes((string) ini_get('upload_max_filesize')), self::bytes((string) ini_get('post_max_size'))) >= 12 * 1_048_576, ini_get('upload_max_filesize').' / '.ini_get('post_max_size'), 'upload_max_filesize and post_max_size should be 12M or more (now '.ini_get('upload_max_filesize').' and '.ini_get('post_max_size').')', 'warn'),
        ];
    }

    /**
     * @return list<Check>
     */
    private function files(): array
    {
        $folders = [$this->app->storagePath('framework'), $this->app->storagePath('logs'), $this->app->storagePath('app'), $this->app->bootstrapPath('cache')];
        $locked = array_filter($folders, static fn (string $folder): bool => ! is_dir($folder) || ! is_writable($folder));

        return [
            self::check('Writable folders', $locked === [], 'storage and bootstrap/cache', 'not writable: '.implode(', ', $locked)),
            self::check('Storage link', is_dir($this->app->publicPath('storage')), 'public/storage', 'missing: uploaded images will not show. Run php artisan storage:link'),
            self::check('Built files', is_file($this->app->publicPath('build/manifest.json')), 'public/build', 'missing: run npm run build before uploading'),
        ];
    }

    /**
     * @return Check
     */
    private function database(): array
    {
        try {
            $connection = $this->database->connection();
            $driver = $connection->getDriverName();

            if ($driver !== 'mysql') {
                $connection->select('select 1');

                return self::check('Database', false, '', $driver.' answers, but production is tested on MySQL 8', 'warn');
            }

            /** @var object{version: string} $row */
            $row = $connection->selectOne('select version() as version');
            $isMySql8 = ! str_contains(strtolower($row->version), 'mariadb') && version_compare($row->version, '8.0', '>=');

            return self::check('Database', $isMySql8, 'MySQL '.$row->version, $row->version.': Tawasol is tested on MySQL 8 only', 'warn');
        } catch (Throwable) {
            return self::check('Database', false, '', 'no answer: check the DB_* settings');
        }
    }

    /**
     * @return list<Check>
     */
    private function settings(): array
    {
        $url = (string) $this->config->get('app.url');
        $appHost = (string) parse_url($url, PHP_URL_HOST);
        $queue = (string) $this->config->get('queue.default');

        return [
            self::check('APP_KEY', filled($this->config->get('app.key')), 'set', 'empty: run php artisan key:generate once, before the first user'),
            self::check('APP_ENV', $this->config->get('app.env') === 'production', 'production', 'is '.$this->config->get('app.env').', not production'),
            self::check('APP_DEBUG', ! $this->config->get('app.debug'), 'off', 'on: visitors would see the code and settings on an error'),
            self::check('APP_URL', str_starts_with($url, 'https://'), $url, $url.' is not https'),
            ...$this->websiteAddresses($url, $appHost),
            self::check('SESSION_SECURE_COOKIE', (bool) $this->config->get('session.secure'), 'on', 'off: set it to true'),
            self::check('Queue', $queue !== 'sync', $queue.($this->config->get('queue.work_from_scheduler') ? ', worked by the scheduler' : ', needs a running worker'), 'sync: every form waits for its emails. Use database'),
            self::check('Mail', ! in_array($this->config->get('mail.default'), ['log', 'array'], true), (string) $this->config->get('mail.default'), $this->config->get('mail.default').': no email leaves the server'),
            self::check('SUPPORT_EMAIL', filled($this->config->get('platform.support_email')), 'set', 'empty: owners of suspended websites get no address to write to', 'warn'),
            self::check('HEALTH_TOKEN', filled($this->config->get('health.token')), 'set', 'empty: /health is off, so nothing can watch the site', 'warn'),
            self::check('BACKUP_PASSWORD', filled($this->config->get('backup.password')), 'set', 'empty: backups are not encrypted', 'warn'),
        ];
    }

    /**
     * Where published websites live (config sites.address).
     *
     * @return list<Check>
     */
    private function websiteAddresses(string $url, string $appHost): array
    {
        if ($this->config->get('sites.address') !== 'subdomain') {
            return [self::check('SITES_ADDRESS', true, rtrim($url, '/').'/'.$this->config->get('sites.path').'/{slug}', '')];
        }

        $sitesDomain = (string) $this->config->get('sites.domain');

        return [
            self::check('SITES_DOMAIN', $sitesDomain !== '' && $sitesDomain !== 'localhost', $sitesDomain, 'not set: published websites have no address'),
            self::check('Separate websites domain', $sitesDomain !== $appHost && ! str_ends_with($appHost, '.'.$sitesDomain), 'websites are apart from the app', 'the app is on the websites domain; ADR-004 asks for a separate one', 'warn'),
        ];
    }

    /**
     * @param  'warn'|'fail'  $otherwise
     * @return Check
     */
    private static function check(string $name, bool $passes, string $ok, string $problem, string $otherwise = 'fail'): array
    {
        return ['name' => $name, 'status' => $passes ? 'ok' : $otherwise, 'note' => $passes ? $ok : $problem];
    }

    /**
     * A php.ini size in bytes ("256M"); -1 and 0 mean no limit.
     */
    private static function bytes(string $size): int
    {
        $bytes = ini_parse_quantity($size);

        return $bytes <= 0 ? PHP_INT_MAX : $bytes;
    }
}
