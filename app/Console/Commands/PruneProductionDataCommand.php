<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\Process\Process;
use Throwable;

class PruneProductionDataCommand extends Command
{
    protected $signature = 'bz:prune-production
        {--force : Really delete. Without this flag the command only prints the plan.}
        {--keep=* : Extra tables to keep, on top of the default keep list.}
        {--truncate-also=* : Tables the default keep list protects that should be truncated anyway (for example settings).}
        {--backup-path= : Folder for the backup file (default: storage/app/backups).}
        {--purge-upload-dirs=* : Folders on the public disk to delete outright (for example hero-slides).}';

    protected $description = 'Wipe all business data on production, keeping only users, roles, the product catalogue and app settings. Prints the plan and deletes nothing unless --force is passed.';

    /**
     * Tables that survive the wipe, grouped so the plan explains why each one is kept.
     * Every name here is checked against the live schema: if one is missing the command
     * refuses to run instead of wiping a partial database.
     */
    protected const KEEP_GROUPS = [
        'access' => ['users', 'roles'],
        'catalogue' => ['products', 'categories', 'media'],
        'system' => ['migrations', 'settings'],
    ];

    /** Tables that must never be truncated, whatever the options say. */
    protected const MANDATORY_KEEP = ['migrations'];

    /** Morph types whose media library rows (and files) survive. */
    protected const MEDIA_KEEP_MORPHS = [Product::class];

    public function handle(): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            $this->components->error("Unsupported database driver [{$driver}]. This command handles mysql, mariadb and sqlite.");

            return self::FAILURE;
        }

        $database = $this->databaseName($driver);
        $tables = $this->discoverTables($driver);

        if ($tables === []) {
            $this->components->error('No tables found on the current connection. Nothing to do, nothing deleted.');

            return self::FAILURE;
        }

        [$keep, $missing] = $this->resolveKeepList($tables);

        if ($missing !== []) {
            $this->components->error('Refusing to run: these tables are on the keep list but do not exist in the live schema: '.implode(', ', $missing));
            $this->line('  A missing kept table means the keep list and the schema have drifted apart. Nothing was deleted.');

            return self::FAILURE;
        }

        if ($keep === []) {
            $this->components->error('Refusing to run: the keep list is empty, which would wipe every table including users and roles. Nothing was deleted.');

            return self::FAILURE;
        }

        $truncate = array_values(array_diff(array_keys($tables), array_keys($keep)));

        if ($truncate === []) {
            $this->components->error('Refusing to run: every table is on the keep list, so there is nothing to truncate. Nothing was deleted.');

            return self::FAILURE;
        }

        $counts = [];
        foreach (array_keys($tables) as $table) {
            $counts[$table] = $this->rowCount($driver, $table);
        }

        $mediaScope = $this->mediaScope($keep);
        $foreignKeys = $this->foreignKeysFromKeptToTruncated($driver, array_keys($keep), $truncate);

        $this->renderPlan($driver, $database, $keep, $truncate, $counts, $mediaScope, $foreignKeys);

        if (! $this->option('force')) {
            $this->newLine();
            $this->components->info('Dry run. Nothing was deleted.');
            $this->line('  Re-run the same command with --force to take the backup and apply the wipe.');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive()) {
            $answer = $this->ask("Type the database name ({$database}) to confirm deleting the data in ".count($truncate).' tables');
            if (trim((string) $answer) !== $database) {
                $this->components->error('Confirmation did not match the database name. Nothing was deleted.');

                return self::FAILURE;
            }
        } else {
            $this->components->warn('--no-interaction was passed, so the typed confirmation was skipped.');
        }

        $backup = $this->takeBackup($driver, $database);

        if ($backup === null) {
            $this->components->error('Backup failed. Nothing was deleted.');
            $this->line('  Fix the backup first: the wipe only runs behind a backup that completed.');

            return self::FAILURE;
        }

        $this->components->info("Backup written: {$backup}");

        $mediaFiles = $this->deleteNonKeptMediaFiles();

        $removed = $this->truncateTables($driver, $truncate, $counts);

        $leftovers = $this->verifyEmpty($driver, $truncate);

        $nulled = $this->nullDanglingForeignKeys($foreignKeys);

        $purgedDirs = $this->purgeUploadDirs();

        $this->renderSummary($keep, $truncate, $removed, $leftovers, $backup, $mediaScope, $mediaFiles, $nulled, $purgedDirs);

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- discovery

    /** @return array<string, true> */
    protected function discoverTables(string $driver): array
    {
        $names = [];

        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
            foreach ($rows as $row) {
                $names[(string) $row->name] = true;
            }
        } else {
            $rows = DB::select(
                "SELECT table_name AS name FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
            );
            foreach ($rows as $row) {
                $names[(string) $row->name] = true;
            }
        }

        ksort($names);

        return $names;
    }

    protected function connectionSummary(string $driver): string
    {
        $config = (array) config('database.connections.'.DB::getDefaultConnection(), []);

        if ($driver === 'sqlite') {
            return 'sqlite:'.(string) ($config['database'] ?? '');
        }

        $target = ! empty($config['unix_socket'])
            ? 'socket '.$config['unix_socket']
            : ($config['host'] ?? '127.0.0.1').':'.($config['port'] ?? '3306');

        return "{$driver} via {$target} as ".($config['username'] ?? '');
    }

    protected function databaseName(string $driver): string
    {
        $name = (string) DB::connection()->getDatabaseName();

        if ($driver === 'sqlite') {
            return $name === ':memory:' ? ':memory:' : basename($name);
        }

        return $name;
    }

    /**
     * @param  array<string, true>  $tables
     * @return array{0: array<string, string>, 1: array<int, string>}
     */
    protected function resolveKeepList(array $tables): array
    {
        $keep = [];
        $missing = [];

        foreach (self::KEEP_GROUPS as $group => $names) {
            foreach ($names as $name) {
                if (isset($tables[$name])) {
                    $keep[$name] = $group;
                } else {
                    $missing[] = $name;
                }
            }
        }

        foreach ($this->multiOption('keep') as $name) {
            if (! isset($tables[$name])) {
                $missing[] = $name;

                continue;
            }
            $keep[$name] ??= 'extra';
        }

        foreach ($this->multiOption('truncate-also') as $name) {
            if (! isset($tables[$name])) {
                $missing[] = $name;

                continue;
            }

            if (in_array($name, self::MANDATORY_KEEP, true)) {
                $this->components->warn("{$name} is never truncated, so --truncate-also={$name} is ignored.");

                continue;
            }

            unset($keep[$name]);
        }

        foreach (self::MANDATORY_KEEP as $name) {
            if (! isset($tables[$name])) {
                $missing[] = $name;

                continue;
            }
            $keep[$name] = 'system';
        }

        ksort($keep);

        return [$keep, array_values(array_unique($missing))];
    }

    protected function rowCount(string $driver, string $table): int
    {
        $sql = $driver === 'sqlite'
            ? 'SELECT COUNT(*) AS c FROM "'.str_replace('"', '""', $table).'"'
            : 'SELECT COUNT(*) AS c FROM `'.str_replace('`', '``', $table).'`';

        return (int) (DB::selectOne($sql)->c ?? 0);
    }

    /**
     * Media rows split into the ones that stay (product images) and the ones that go
     * (supplier documents, QC inspection files).
     *
     * @param  array<string, string>  $keep
     * @return array{kept: int, purge: int}|null
     */
    protected function mediaScope(array $keep): ?array
    {
        if (! isset($keep['media'])) {
            return null;
        }

        $morphs = array_map(static fn (string $class) => (new $class)->getMorphClass(), self::MEDIA_KEEP_MORPHS);

        return [
            'kept' => (int) Media::query()->whereIn('model_type', $morphs)->count(),
            'purge' => (int) Media::query()->whereNotIn('model_type', $morphs)->count(),
        ];
    }

    /**
     * Foreign keys that point from a kept table into a table being truncated. Those columns
     * are nulled after the wipe, otherwise kept rows keep ids of rows that no longer exist.
     *
     * @param  array<int, string>  $kept
     * @param  array<int, string>  $truncated
     * @return array<int, array{table: string, column: string, nullable: bool, references: string}>
     */
    protected function foreignKeysFromKeptToTruncated(string $driver, array $kept, array $truncated): array
    {
        if ($kept === [] || $truncated === []) {
            return [];
        }

        $found = [];

        if ($driver === 'sqlite') {
            foreach ($kept as $table) {
                $rows = DB::select('PRAGMA foreign_key_list("'.str_replace('"', '""', $table).'")');
                foreach ($rows as $row) {
                    if (! in_array((string) $row->table, $truncated, true)) {
                        continue;
                    }
                    $column = (string) $row->from;
                    $found[] = [
                        'table' => $table,
                        'column' => $column,
                        'nullable' => ! $this->sqliteColumnIsNotNull($table, $column),
                        'references' => (string) $row->table,
                    ];
                }
            }

            return $found;
        }

        $placeholders = implode(',', array_fill(0, count($kept), '?'));
        $rows = DB::select(
            "SELECT k.table_name AS kept_table, k.column_name AS kept_column, k.referenced_table_name AS ref_table, c.is_nullable
             FROM information_schema.key_column_usage k
             JOIN information_schema.columns c
               ON c.table_schema = k.table_schema AND c.table_name = k.table_name AND c.column_name = k.column_name
             WHERE k.table_schema = DATABASE()
               AND k.referenced_table_schema = DATABASE()
               AND k.referenced_table_name IS NOT NULL
               AND k.table_name IN ({$placeholders})
             ORDER BY k.table_name, k.column_name",
            $kept
        );

        foreach ($rows as $row) {
            if (! in_array((string) $row->ref_table, $truncated, true)) {
                continue;
            }
            $found[] = [
                'table' => (string) $row->kept_table,
                'column' => (string) $row->kept_column,
                'nullable' => strtoupper((string) $row->is_nullable) === 'YES',
                'references' => (string) $row->ref_table,
            ];
        }

        return $found;
    }

    protected function sqliteColumnIsNotNull(string $table, string $column): bool
    {
        foreach (DB::select('PRAGMA table_info("'.str_replace('"', '""', $table).'")') as $info) {
            if ((string) $info->name === $column) {
                return (int) $info->notnull === 1;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------ output

    /**
     * @param  array<string, string>  $keep
     * @param  array<int, string>  $truncate
     * @param  array<string, int>  $counts
     * @param  array{kept: int, purge: int}|null  $mediaScope
     * @param  array<int, array{table: string, column: string, nullable: bool, references: string}>  $foreignKeys
     */
    protected function renderPlan(string $driver, string $database, array $keep, array $truncate, array $counts, ?array $mediaScope, array $foreignKeys): void
    {
        $this->components->info('bz:prune-production plan');
        $this->components->twoColumnDetail('Connection', $this->connectionSummary($driver));
        $this->components->twoColumnDetail('Database', $database);
        $this->components->twoColumnDetail('Environment', (string) app()->environment());
        $this->components->twoColumnDetail('Tables in schema', (string) count($counts));
        $this->components->twoColumnDetail('Tables kept', (string) count($keep));
        $this->components->twoColumnDetail('Tables truncated', (string) count($truncate));
        $this->newLine();

        $rows = [];
        foreach ($counts as $table => $count) {
            $rows[] = [
                $table,
                isset($keep[$table]) ? 'KEEP' : 'TRUNCATE',
                isset($keep[$table]) ? $keep[$table] : '-',
                number_format($count),
            ];
        }

        $this->table(['Table', 'Action', 'Why kept', 'Rows'], $rows);

        if ($mediaScope !== null) {
            $this->line("  media is kept only for product images: {$mediaScope['kept']} row(s) stay, {$mediaScope['purge']} row(s) for other models are deleted with their files.");
        }

        $this->newLine();
        $this->line('  Permissions are stored as JSON columns on users and roles, so there is no permissions table to keep.');

        if ($foreignKeys !== []) {
            $this->newLine();
            $this->line('  Foreign keys from kept rows into truncated tables (nulled after the wipe):');
            foreach ($foreignKeys as $fk) {
                $state = $fk['nullable'] ? 'will be set to NULL' : 'NOT NULL, left as is (dangling ids remain)';
                $this->line("    - {$fk['table']}.{$fk['column']} -> {$fk['references']}: {$state}");
            }
        }

        $rowsRemoved = 0;
        foreach ($truncate as $table) {
            $rowsRemoved += $counts[$table] ?? 0;
        }

        $this->newLine();
        $this->components->twoColumnDetail('Rows that would be removed', number_format($rowsRemoved));
        $this->components->twoColumnDetail('Sessions', 'truncated, so every signed-in user is logged out');

        $this->newLine();
        $this->line('  Stock: products keep their stock_online / stock_offline values, while inventory_items,');
        $this->line('  inventory_movements and product_batches are wiped. After the wipe either zero those columns');
        $this->line('  or run php artisan bz:reconcile-batches --backfill so batch stock matches the products.');
    }

    /**
     * @param  array<string, string>  $keep
     * @param  array<int, string>  $truncate
     * @param  array<string, int>  $removed
     * @param  array<string, int>  $before
     * @param  array{kept: int, purge: int}|null  $mediaScope
     * @param  array<int, array{table: string, column: string}>  $nulled
     * @param  array<int, string>  $purgedDirs
     * @param  array<string, int>  $leftovers
     */
    protected function renderSummary(array $keep, array $truncate, array $removed, array $leftovers, string $backup, ?array $mediaScope, int $mediaFiles, array $nulled, array $purgedDirs): void
    {
        $this->newLine();
        $this->components->info('Wipe complete');

        $totalRemoved = array_sum($removed);
        $this->components->twoColumnDetail('Tables truncated', (string) count($truncate));
        $this->components->twoColumnDetail('Rows removed', number_format($totalRemoved));
        $this->components->twoColumnDetail('Backup', $backup.' ('.number_format((int) @filesize($backup)).' bytes)');

        if ($leftovers === []) {
            $this->components->twoColumnDetail('Verified', 'every truncated table now has 0 rows');
        } else {
            foreach ($leftovers as $table => $count) {
                $this->components->error("{$table} still has ".number_format($count).' row(s) after truncation');
            }
        }

        if ($mediaScope !== null) {
            $this->components->twoColumnDetail('Media rows kept (products)', number_format($mediaScope['kept']));
            $this->components->twoColumnDetail('Media files deleted', number_format($mediaFiles));
        }

        if ($nulled !== []) {
            foreach ($nulled as $fk) {
                $this->components->twoColumnDetail("Nulled {$fk['table']}.{$fk['column']}", number_format($fk['count']).' row(s)');
            }
        }

        if ($purgedDirs !== []) {
            foreach ($purgedDirs as $dir) {
                $this->components->twoColumnDetail("Deleted upload folder {$dir}", 'public disk');
            }
        }

        $this->newLine();
        $this->line('  Tables kept:');
        foreach ($keep as $table => $group) {
            $this->line('    - '.str_pad($table, 18).' '.(string) ($this->rowCountForSummary($table)).' row(s)');
        }

        $this->newLine();
        $this->line('  Upload folders on the public disk (not touched, check whether any belong to deleted records):');
        foreach ($this->publicDiskDirectories() as $dir => $files) {
            $this->line("    - {$dir} ({$files} file(s))");
        }

        if (isset($keep['settings'])) {
            $this->newLine();
            $this->line('  settings was kept because it is app configuration (company details, tax, shipping, payment).');
            $this->line('  Add --truncate-also=settings to wipe it as well.');
        }

        $this->newLine();
        $this->line('  Reference data was wiped with everything else. Restore the lookups the app needs with:');
        $this->line('    php artisan db:seed --class=WorldCountriesSeeder');
        $this->line('    php artisan db:seed --class=ContactClassificationSeeder');
        $this->line('    php artisan db:seed --class=ContactSpecialtySeeder');
        $this->line('  Do not run DatabaseSeeder: it also seeds dummy business records.');
    }

    protected function rowCountForSummary(string $table): int
    {
        try {
            return $this->rowCount(DB::connection()->getDriverName(), $table);
        } catch (Throwable) {
            return 0;
        }
    }

    // ------------------------------------------------------------------ backup

    protected function takeBackup(string $driver, string $database): ?string
    {
        $folder = (string) ($this->option('backup-path') ?: storage_path('app/backups'));

        try {
            File::ensureDirectoryExists($folder);
        } catch (Throwable $e) {
            $this->components->error("Cannot create the backup folder {$folder}: {$e->getMessage()}");

            return null;
        }

        $stamp = date('Ymd-His');
        $safeName = preg_replace('/[^A-Za-z0-9_.-]/', '_', $database) ?: 'database';

        if ($driver === 'sqlite') {
            $source = (string) config('database.connections.'.DB::getDefaultConnection().'.database');
            $target = "{$folder}/{$safeName}-{$stamp}.sqlite";

            if ($source === '' || $source === ':memory:' || ! is_file($source)) {
                $this->components->error("Cannot back up the SQLite database: file [{$source}] is missing.");

                return null;
            }

            if (! @copy($source, $target) || filesize($target) === 0) {
                $this->components->error("Copying the SQLite database to {$target} failed.");

                return null;
            }

            return $target;
        }

        $target = "{$folder}/{$safeName}-{$stamp}.sql";
        $binary = $this->findDumpBinary();

        if ($binary === null) {
            $this->components->error('No mysqldump or mariadb-dump binary found on this server, so the backup cannot be taken.');

            return null;
        }

        $config = (array) config('database.connections.'.DB::getDefaultConnection(), []);
        $args = [
            $binary,
            '--host='.(string) ($config['host'] ?? '127.0.0.1'),
            '--port='.(string) ($config['port'] ?? '3306'),
            '--user='.(string) ($config['username'] ?? ''),
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            "--result-file={$target}",
            $database,
        ];

        if (! empty($config['unix_socket'])) {
            $args[] = '--socket='.(string) $config['unix_socket'];
        }

        $process = new Process($args, base_path(), ['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
        $process->setTimeout(3600);

        try {
            $process->run();
        } catch (Throwable $e) {
            $this->components->error('The dump process could not start: '.$e->getMessage());

            return null;
        }

        if (! $process->isSuccessful()) {
            $this->components->error('Dump failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));

            return null;
        }

        if (! is_file($target) || filesize($target) < 1024) {
            $this->components->error("Dump reported success but {$target} is empty or missing.");

            return null;
        }

        $tail = (string) @file_get_contents($target, false, null, max(0, filesize($target) - 512));
        if (! str_contains($tail, 'Dump completed')) {
            $this->components->error("Dump file {$target} does not end with a completion marker, so it is incomplete.");

            return null;
        }

        if ($this->gzip($target)) {
            return "{$target}.gz";
        }

        return $target;
    }

    protected function findDumpBinary(): ?string
    {
        $configured = (string) config('database.connections.'.DB::getDefaultConnection().'.dump.dump_binary_path', '');

        $candidates = [];
        if ($configured !== '') {
            $candidates[] = rtrim($configured, '/').'/mysqldump';
            $candidates[] = rtrim($configured, '/').'/mariadb-dump';
        }
        $candidates[] = 'mysqldump';
        $candidates[] = 'mariadb-dump';

        foreach ($candidates as $candidate) {
            try {
                $probe = new Process([$candidate, '--version']);
                $probe->setTimeout(20);
                $probe->run();
                if ($probe->isSuccessful()) {
                    return $candidate;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    protected function gzip(string $path): bool
    {
        try {
            $process = new Process(['gzip', '-f', $path]);
            $process->setTimeout(1800);
            $process->run();

            return $process->isSuccessful() && is_file("{$path}.gz");
        } catch (Throwable) {
            return false;
        }
    }

    // ------------------------------------------------------------------- wipe

    protected function deleteNonKeptMediaFiles(): int
    {
        if (! $this->hasTable('media')) {
            return 0;
        }

        $morphs = array_map(static fn (string $class) => (new $class)->getMorphClass(), self::MEDIA_KEEP_MORPHS);
        $deleted = 0;

        Media::query()
            ->whereNotIn('model_type', $morphs)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$deleted): void {
                foreach ($rows as $media) {
                    try {
                        Storage::disk($media->disk)->deleteDirectory((string) $media->id);
                        $deleted++;
                    } catch (Throwable $e) {
                        $this->components->warn("Could not delete files for media {$media->id}: {$e->getMessage()}");
                    }
                }

                Media::query()->whereIn('id', $rows->pluck('id'))->delete();
            });

        return $deleted;
    }

    /**
     * @param  array<int, string>  $truncate
     * @param  array<string, int>  $before
     * @return array<string, int>
     */
    protected function truncateTables(string $driver, array $truncate, array $before): array
    {
        $removed = [];

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        }

        try {
            foreach ($truncate as $table) {
                try {
                    if ($driver === 'sqlite') {
                        DB::statement('DELETE FROM "'.str_replace('"', '""', $table).'"');
                        if ($this->hasSqliteSequence()) {
                            DB::table('sqlite_sequence')->where('name', $table)->delete();
                        }
                    } else {
                        DB::statement('TRUNCATE TABLE `'.str_replace('`', '``', $table).'`');
                    }

                    $removed[$table] = $before[$table] ?? 0;
                } catch (Throwable $e) {
                    $this->components->error("Truncating {$table} failed: {$e->getMessage()}");
                    throw $e;
                }
            }
        } finally {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }
        }

        return $removed;
    }

    /**
     * Re-counts every table that was supposed to be emptied.
     *
     * @param  array<int, string>  $tables
     * @return array<string, int> tables that still hold rows
     */
    protected function verifyEmpty(string $driver, array $tables): array
    {
        $leftovers = [];

        foreach ($tables as $table) {
            try {
                $count = $this->rowCount($driver, $table);
                if ($count > 0) {
                    $leftovers[$table] = $count;
                }
            } catch (Throwable $e) {
                $leftovers[$table] = -1;
            }
        }

        return $leftovers;
    }

    protected function hasSqliteSequence(): bool
    {
        return DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'sqlite_sequence'") !== [];
    }

    /**
     * @param  array<int, array{table: string, column: string, nullable: bool, references: string}>  $foreignKeys
     * @return array<int, array{table: string, column: string, count: int}>
     */
    protected function nullDanglingForeignKeys(array $foreignKeys): array
    {
        $result = [];

        foreach ($foreignKeys as $fk) {
            if (! $fk['nullable']) {
                $this->components->warn("{$fk['table']}.{$fk['column']} points at {$fk['references']} but is NOT NULL, so its ids are now dangling.");

                continue;
            }

            try {
                $count = DB::table($fk['table'])->whereNotNull($fk['column'])->update([$fk['column'] => null]);
                $result[] = ['table' => $fk['table'], 'column' => $fk['column'], 'count' => (int) $count];
            } catch (Throwable $e) {
                $this->components->warn("Could not null {$fk['table']}.{$fk['column']}: {$e->getMessage()}");
            }
        }

        return $result;
    }

    /**
     * @return array<int, string>
     */
    protected function purgeUploadDirs(): array
    {
        $purged = [];

        foreach ($this->multiOption('purge-upload-dirs') as $dir) {
            $dir = trim($dir, '/');
            if ($dir === '') {
                continue;
            }

            try {
                Storage::disk('public')->deleteDirectory($dir);
                $purged[] = $dir;
            } catch (Throwable $e) {
                $this->components->warn("Could not delete upload folder {$dir}: {$e->getMessage()}");
            }
        }

        return $purged;
    }

    /**
     * @return array<string, int>
     */
    protected function publicDiskDirectories(): array
    {
        $result = [];

        try {
            foreach (Storage::disk('public')->directories() as $dir) {
                $result[$dir] = count(Storage::disk('public')->allFiles($dir));
            }
        } catch (Throwable) {
            return [];
        }

        ksort($result);

        return $result;
    }

    protected function hasTable(string $table): bool
    {
        try {
            return DB::connection()->getSchemaBuilder()->hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array<int, string>
     */
    protected function multiOption(string $name): array
    {
        $values = (array) $this->option($name);
        $flat = [];

        foreach ($values as $value) {
            foreach (explode(',', (string) $value) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $flat[] = $part;
                }
            }
        }

        return array_values(array_unique($flat));
    }
}
