<?php

namespace App\Console\Commands;

use App\Support\Demo\Demo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * php artisan demo:reset            → reset now (asks to confirm)
 * php artisan demo:reset --if-due   → reset only when DEMO_RESET_DAYS have passed (the scheduler)
 * Refuses unless DEMO_MODE=true. Wipes the database and the uploaded demo files, then seeds
 * DemoSeeder. The demo brand lives outside the database, so it survives.
 */
class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset {--if-due : Only when the reset period has passed} {--force : No confirmation}';

    protected $description = 'Return the demo to its original data (DEMO_MODE only)';

    public function handle(): int
    {
        if (! Demo::enabled()) {
            $this->error('DEMO_MODE is off: this command only runs on the demo environment.');

            return self::FAILURE;
        }

        if ($this->option('if-due') && ! Demo::isResetDue()) {
            $this->line('Not due yet. Next reset: '.(Demo::nextResetAt()?->toDayDateTimeString() ?? 'never'));

            return self::SUCCESS;
        }

        if (! $this->option('if-due') && ! $this->option('force') && ! $this->confirm('Wipe ALL demo data and seed it again?')) {
            return self::SUCCESS;
        }

        // file lock: the database (and a database cache store) is about to be dropped
        $lock = Cache::store('file')->lock('demo:reset', 600);

        if (! $lock->get()) {
            $this->warn('A reset is already running.');

            return self::SUCCESS;
        }

        try {
            $this->call('down', ['--retry' => 30]);

            foreach ((array) config('demo.wipe_directories', []) as $directory) {
                $this->wipe(storage_path($directory));
            }

            foreach ((array) config('demo.wipe_public_directories', []) as $directory) {
                $this->wipe(public_path($directory));
            }

            $this->call('migrate:fresh', [
                '--force' => true,
                '--seed' => true,
                '--seeder' => 'Database\\Seeders\\DemoSeeder',
            ]);

            $this->call('optimize:clear');

            if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
                app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            }

            Demo::markReset();
            $this->info('Demo reset. Next reset: '.(Demo::nextResetAt()?->toDayDateTimeString() ?? 'never (DEMO_RESET_DAYS=0)'));

            return self::SUCCESS;
        } finally {
            $this->call('up');
            $lock->release();
        }
    }

    /** Delete a folder's contents but keep the folder and its .gitignore. */
    private function wipe(string $path): void
    {
        if (! File::isDirectory($path)) {
            return;
        }

        foreach (File::directories($path) as $directory) {
            File::deleteDirectory($directory);
        }

        foreach (File::files($path, hidden: true) as $file) {
            if ($file->getFilename() !== '.gitignore') {
                File::delete($file->getPathname());
            }
        }

        // leave the folder itself in place: the app writes into it again straight away
        File::ensureDirectoryExists($path);
    }
}
