<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Demo\Demo;
use App\Support\Demo\DemoTranslator;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\Translator;
use Illuminate\Validation\ValidationException;

/**
 * Demo environment wiring (skill trendk-demo). Registered in bootstrap/providers.php on the
 * demo branch; every piece checks Demo::enabled() when it runs, so the product is untouched.
 */
class DemoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // the client's name in translated texts becomes the demo name (config demo.brand.replace)
        $this->app->extend('translator', fn (Translator $translator): Translator => DemoTranslator::wrap($translator));
    }

    public function boot(): void
    {
        // the scheduler checks once a day; the command resets only when DEMO_RESET_DAYS have passed
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('demo:reset --if-due')
                ->dailyAt((string) config('demo.reset_time', '03:00'))
                ->when(fn (): bool => Demo::enabled())
                ->withoutOverlapping()
                ->onOneServer();
        });

        // demo accounts keep their email and password: the login cards and the links depend on them
        User::updating(function (User $user): void {
            if (Demo::protectsUsers() && Demo::isDemoEmail($user->getOriginal('email')) && $user->isDirty(['email', 'password'])) {
                throw ValidationException::withMessages([
                    'email' => __('Demo accounts cannot change their email or password.'),
                ]);
            }
        });

        User::deleting(function (User $user): ?bool {
            return Demo::protectsUsers() && Demo::isDemoEmail($user->getOriginal('email')) ? false : null;
        });
    }
}
