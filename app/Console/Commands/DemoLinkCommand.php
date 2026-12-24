<?php

namespace App\Console\Commands;

use App\Support\Demo\Demo;
use Illuminate\Console\Command;

/**
 * php artisan demo:link                        → a link for every demo user
 * php artisan demo:link sales@demo.test        → one user
 * php artisan demo:link --to=/admin/products --days=7
 */
class DemoLinkCommand extends Command
{
    protected $signature = 'demo:link {email? : A demo user (default: all)} {--to= : Relative path to land on} {--days= : Link lifetime}';

    protected $description = 'Print signed SSO links that log in as demo users';

    public function handle(): int
    {
        if (! Demo::enabled()) {
            $this->error('DEMO_MODE is off.');

            return self::FAILURE;
        }

        $emails = $this->argument('email') ? [$this->argument('email')] : array_keys(Demo::users());
        $days = $this->option('days') !== null ? (int) $this->option('days') : null;
        $rows = [];

        foreach ($emails as $email) {
            if (! Demo::isDemoEmail($email)) {
                $this->error("Not a demo user: {$email}");

                return self::FAILURE;
            }

            $rows[] = [$email, Demo::link($email, Demo::safePath($this->option('to')), $days)];
        }

        $this->table(['User', 'Link'], $rows);
        $this->line('Valid for '.($days ?? config('demo.link_days')).' days. Links keep working after a reset (they use the email, not the id).');

        return self::SUCCESS;
    }
}
