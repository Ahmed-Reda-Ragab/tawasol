<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Writes database/schema/sqlite-schema.sql from the migrations, for the test suite.
 *
 * The suite runs on an in-memory SQLite database that RefreshDatabase migrates again for
 * every test. With this file there, `migrate` loads the whole schema in one statement batch
 * and runs only the migrations written after it, which roughly halves the suite's time.
 * Laravel's own `schema:dump` needs the sqlite3 program, so this builds the same file
 * through PDO instead. MySQL never reads it: it has no file under its connection name.
 *
 * Run it again whenever a sprint adds migrations, and commit the file.
 */
#[Signature('schema:sqlite')]
#[Description('Write the SQLite schema the test suite loads instead of running every migration')]
class DumpSqliteSchemaCommand extends Command
{
    public function handle(): int
    {
        $database = storage_path('framework/schema-dump.sqlite');
        File::put($database, '');

        config(['database.connections.schema_dump' => [
            'driver' => 'sqlite',
            'database' => $database,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            Artisan::call('migrate', ['--database' => 'schema_dump', '--force' => true]);
            $statements = $this->statements();
        } finally {
            DB::purge('schema_dump');
            File::delete($database);
        }

        $path = database_path('schema/sqlite-schema.sql');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, implode("\n", $statements)."\n");

        $this->info('Wrote '.count($statements).' statements to database/schema/sqlite-schema.sql.');

        return self::SUCCESS;
    }

    /**
     * The tables first, then their indexes and triggers, then a row per migration so that
     * `migrate` knows which ones the file already holds.
     *
     * @return list<string>
     */
    private function statements(): array
    {
        $connection = DB::connection('schema_dump');

        $schema = $connection->select(
            "select sql from sqlite_master where sql is not null and name not like 'sqlite_%'
             order by case type when 'table' then 0 when 'index' then 1 else 2 end, rowid"
        );

        $statements = array_map(static fn (object $row): string => $row->sql.';', $schema);

        foreach ($connection->table('migrations')->orderBy('id')->get(['id', 'migration']) as $row) {
            $statements[] = sprintf(
                'insert into "migrations" ("id", "migration", "batch") values (%d, %s, 1);',
                $row->id,
                $connection->getPdo()->quote($row->migration),
            );
        }

        return $statements;
    }
}
