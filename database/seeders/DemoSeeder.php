<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Demo\Demo;
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data (skill trendk-demo), run by `php artisan demo:reset`.
 *
 * 1. the project's own DatabaseSeeder: roles, permissions, settings, supply chain, finance,
 *    CRM, HR, MR and notifications — the whole enterprise dataset
 * 2. the demo identity: the brand chosen on the settings screen (kept outside the database,
 *    so it is re-applied here after the wipe), and the client's identity removed
 * 3. the demo accounts from config('demo.users')
 * 4. the staff the project's seeders leave behind, renamed and moved to @demo.test so no
 *    client address or real name is reachable on the demo
 */
class DemoSeeder extends Seeder
{
    use DemoData;

    public function run(): void
    {
        mt_srand(313); // the same demo after every reset

        $this->call(DatabaseSeeder::class);

        $this->seedIdentity();
        $this->seedDemoUsers();
        $this->neutraliseStaff();
    }

    /** The demo identity, in the settings rows the screens read. */
    private function seedIdentity(): void
    {
        Demo::applyToSettings();

        Setting::set('order_prefix', 'NP-', 'system');
        Setting::set('invoice_prefix', 'INV-', 'system');
        Setting::set('contact_email', Demo::brand()['email'] ?? 'info@demo.test', 'general');
        Setting::set('support_email', Demo::brand()['email'] ?? 'info@demo.test', 'general');
        Setting::set('tax_number', '000-000-000', 'general');
    }

    /** One account per configured demo user, with its role and a password nobody knows. */
    private function seedDemoUsers(): void
    {
        foreach ((array) config('demo.users', []) as $email => $data) {
            $user = User::query()->firstOrNew(['email' => mb_strtolower((string) $email)]);

            if (! $user->exists) {
                $user->forceFill([
                    'name' => __($data['name']),
                    'password' => Hash::make(Str::random(40)),
                    'email_verified_at' => now(),
                    'status' => 'active',
                    'role_id' => Role::query()->where('name', $data['role'] ?? '')->value('id'),
                ])->save();
            }

            if (filled($data['role'] ?? null)) {
                $roleId = Role::query()->where('name', $data['role'])->value('id');
                if ($roleId) {
                    $user->forceFill(['role_id' => $roleId, 'status' => 'active'])->saveQuietly();
                }
            }
        }
    }

    /**
     * The project's seeders create staff with the client's domain and real-looking names.
     * On the demo every one of them becomes a demo person with a random password, so no
     * client address is visible and no account has a known password.
     */
    private function neutraliseStaff(): void
    {
        $demoEmails = array_map('mb_strtolower', array_keys(Demo::users()));
        $names = [
            'Ahmed Mostafa', 'Mona Abdel Rahman', 'Karim El Sayed',
            'Nour Hassan', 'Youssef Ibrahim', 'Salma Adel',
            'Hoda Kamal', 'Tarek Fahmy',
        ];

        $index = 0;

        User::query()
            ->whereNotIn('email', $demoEmails)
            ->orderBy('id')
            ->each(function (User $user) use (&$index, $names): void {
                $user->forceFill([
                    'name' => $names[$index % count($names)],
                    'email' => 'staff'.($index + 1).'@demo.test',
                    'password' => Hash::make(Str::random(40)),
                ])->saveQuietly();

                $index++;
            });
    }
}
