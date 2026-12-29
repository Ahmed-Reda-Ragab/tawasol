<?php

declare(strict_types=1);

/*
 * Backups (P4-13): php artisan backup:run writes one dated zip with the database and the
 * uploaded files; backup:restore checks one (--dry-run) or restores it. The scheduler runs
 * backup:run every day at daily_at. The restore drill is in docks-plan/ops/runbook.md.
 *
 * - disk, folder: where the archives go. Keep at least one copy off the server: point
 *   BACKUP_DISK at an S3-compatible disk (config/filesystems.php), or copy the folder away.
 * - keep_days: archives older than this are deleted after each run (the newest is always
 *   kept). The privacy policy quotes it ({backup_retention_days}).
 * - connection: the database connection to dump; empty means the default one. SQLite is
 *   copied with VACUUM INTO, MySQL and MariaDB dumped with mysqldump (--single-transaction).
 * - file_disks: the disks whose files go into the archive: "local" holds the private
 *   originals, CVs and exports, "public" the images visitors see.
 * - exclude: files left out, as shell patterns on the path within the disk (the workspace
 *   exports are temporary copies of data the archive already has).
 * - password: when set, every entry is encrypted with AES-256. Keep it somewhere other than
 *   the server: without it an archive cannot be restored.
 * - mysqldump, mysql: the client programs, when they are not on the PATH.
 */

return [

    'disk' => env('BACKUP_DISK', 'local'),

    'folder' => env('BACKUP_FOLDER', 'backups'),

    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),

    'daily_at' => env('BACKUP_DAILY_AT', '02:30'),

    'connection' => env('BACKUP_DB_CONNECTION'),

    'file_disks' => array_values(array_filter(array_map('trim', explode(',', (string) env('BACKUP_FILE_DISKS', 'local,public'))))),

    'exclude' => [
        'workspaces/*/exports/*',
        '.gitignore',
    ],

    'password' => env('BACKUP_PASSWORD'),

    'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),

    'mysql' => env('BACKUP_MYSQL', 'mysql'),

];
