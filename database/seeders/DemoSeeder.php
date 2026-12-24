<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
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
        $this->call(DemoSampleDataSeeder::class);

        $this->seedIdentity();
        $this->seedDemoUsers();

        // neutralisation is last, and it covers what every seeder above wrote: accounts, staff,
        // customers, suppliers and the client's words inside free-text fields
        $this->neutraliseStaff();
        $this->neutraliseContent();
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
        Setting::set('contact_address_en', (string) config('demo.brand.address_en', 'Demo House, 12 Corniche Road'));
        Setting::set('contact_address_ar', (string) config('demo.brand.address_ar', 'بيت الديمو، ١٢ طريق الكورنيش'));
        Setting::set('contact_phone', (string) config('demo.brand.phone', '+20200000000'));
        Setting::set('head_office_city_en', (string) config('demo.head_office.city_en', 'Riyadh'), 'general');
        Setting::set('head_office_city_ar', (string) config('demo.head_office.city_ar', 'الرياض'), 'general');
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

    /**
     * The client's words the project's own seeders wrote into the data itself: product names and
     * brands, staff and customer names, supplier names, and any free text that still carries the
     * client's name. Runs after every other seeder, so nothing it creates escapes this.
     */
    private function neutraliseContent(): void
    {
        $replacements = Demo::replacements();
        $brand = Demo::brandName();

        $clean = function (?string $value) use ($replacements): ?string {
            if ($value === null) {
                return null;
            }

            return str_replace(array_keys($replacements), array_values($replacements), $value);
        };

        // the client's own product names, replaced by a catalogue a demo can stand behind
        $catalogue = [
            'Blue Joint' => ['Joint & Cartilage Support', 'دعم المفاصل والغضاريف'],
            'Blue Mind' => ['Cognitive Support Formula', 'تركيبة دعم التركيز'],
            'Blue PEA B Complex' => ['PEA B-Complex', 'بي إي إيه وفيتامين ب المركب'],
            'Blue Shield' => ['Immune Shield Complex', 'مركب درع المناعة'],
        ];

        // the catalogue: the client's product names, and the client's name as the brand
        foreach (Product::query()->cursor() as $product) {
            $nameEn = trim(preg_replace('/^Blue\s+/i', '', (string) $product->name_en));
            $nameAr = trim(preg_replace('/^بلو\s+/u', '', (string) $product->name_ar));

            if (isset($catalogue[(string) $product->name_en])) {
                [$nameEn, $nameAr] = $catalogue[(string) $product->name_en];
            }

            $product->forceFill([
                'name_en' => $clean($nameEn),
                'name_ar' => $clean($nameAr),
                'tagline_en' => $clean($product->tagline_en),
                'tagline_ar' => $clean($product->tagline_ar),
                'brand' => $brand,
            ])->saveQuietly();
        }

        // staff records carry their own names, separate from the accounts
        $people = [
            ['Ahmed', 'Mostafa'], ['Mona', 'Abdel Rahman'], ['Karim', 'El Sayed'], ['Nour', 'Hassan'],
            ['Youssef', 'Ibrahim'], ['Salma', 'Adel'], ['Hoda', 'Kamal'], ['Tarek', 'Fahmy'],
            ['Mostafa', 'Adel'], ['Rana', 'Fouad'], ['Hazem', 'Salah'], ['Dina', 'Salem'],
        ];

        $index = 0;

        // a branch, not a job title: every staff record gets one of the demo's real locations,
        // a city and an address, so the location column never falls back to a placeholder
        $branchIds = \App\Models\Location::query()->pluck('id')->all();
        $cityIds = \App\Models\City::query()->orderBy('id')->pluck('id')->take(6)->all();

        foreach (Employee::query()->orderBy('id')->cursor() as $employee) {
            [$first, $last] = $people[$index % count($people)];

            $employee->forceFill([
                'first_name' => $first,
                'last_name' => $last,
                'email' => 'employee' . $employee->id . '@demo.test',
                'phone' => $this->phone(),
                'address' => $this->address(),
                'location_id' => $branchIds === [] ? null : $branchIds[$index % count($branchIds)],
                'city_id' => $cityIds === [] ? null : $cityIds[$index % count($cityIds)],
            ])->saveQuietly();

            $index++;
        }

        $buyers = [
            'Dr. Sherif Kamal', 'Nada Farid', 'Dr. Amr Soliman', 'Heba Mansour', 'Dr. Wael Naguib',
            'Rania Shoukry', 'Dr. Tamer Hosny', 'Mai Abdel Aziz', 'Dr. Ashraf Helmy', 'Yara Selim',
            'Dr. Ibrahim Rashad', 'Nourhan Adel',
        ];

        $buyerIndex = 0;

        foreach (Customer::query()->orderBy('id')->cursor() as $customer) {
            $customer->forceFill([
                'name' => $buyers[$buyerIndex % count($buyers)],
                'email' => 'customer' . $customer->id . '@demo.test',
                'address' => $this->address(),
            ])->saveQuietly();

            $buyerIndex++;
        }

        $distributors = [
            ['Nile Pharma Distribution', 'توزيع النيل للأدوية'],
            ['Delta Medical Supplies', 'دلتا للمستلزمات الطبية'],
            ['Cairo Bio Laboratories', 'مختبرات القاهرة الحيوية'],
            ['Alexandria Health Trading', 'الإسكندرية للتجارة الصحية'],
        ];

        $supplierIndex = 0;

        foreach (Supplier::query()->orderBy('id')->cursor() as $supplier) {
            [$nameEn, $nameAr] = $distributors[$supplierIndex % count($distributors)];
            $person = $this->personName();

            $supplier->forceFill([
                'name_en' => $clean($nameEn),
                'name_ar' => $clean($nameAr),
                'contact_name' => $buyers[$supplierIndex % count($buyers)],
                'email' => 'supplier' . $supplier->id . '@demo.test',
            ])->saveQuietly();

            $supplierIndex++;
        }

        // any remaining free text that names the client
        foreach (Expense::query()->cursor() as $expense) {
            $expense->forceFill([
                'title_en' => $clean($expense->title_en),
                'title_ar' => $clean($expense->title_ar),
            ])->saveQuietly();
        }

        // orders keep their own copy of who bought: name and address are cleaned above, and the
        // address is rebuilt from a demo one so no client local-part survives in the email
        foreach (Order::query()->orderBy('id')->cursor() as $order) {
            $order->forceFill([
                'customer_email' => 'customer' . $order->id . '@demo.test',
                'shipping_address' => ['address' => $this->address()],
            ])->saveQuietly();
        }

        $catalogueNames = [];

        foreach ($catalogue as $oldName => [$newEn]) {
            $catalogueNames[$oldName] = $newEn;
            $catalogueNames[mb_strtoupper($oldName)] = mb_strtoupper($newEn);
        }

        $this->sweepFreeText($replacements, $catalogueNames);
    }

    /**
     * The last pass: free text the project's seeders copied into rows of their own (orders keep
     * their customer's name and address, CRM keeps the client's leads, the storefront keeps the
     * client's slogans, settings keep the client's name). Those are the strings a visitor reads on
     * a screen, so they are replaced here rather than trusted to the model layer.
     *
     * @param  array<string, string>  $replacements
     * @param  array<string, string>  $catalogueNames
     */
    private function sweepFreeText(array $replacements, array $catalogueNames = []): void
    {
        $people = [
            'Al-Harbi' => 'Kamal', 'Al-Mansoor' => 'Farid', 'Al-Otaibi' => 'Soliman',
            'Al-Sudairy' => 'Mansour', 'Al-Ghamdi' => 'Naguib', 'Al-Dosari' => 'Rashad',
            'Al-Qahtani' => 'Helmy', 'Al-Shammari' => 'Zaki', 'Al-Mutairi' => 'Salem',
            'Zaid' => 'Sherif', 'Nora' => 'Nada', 'Tariq' => 'Amr', 'Sarah' => 'Heba',
            'Faisal' => 'Wael', 'Khalid' => 'Tarek', 'Mohamed' => 'Mostafa',
        ];

        $brand = Demo::brandName();

        $map = $replacements + $catalogueNames + $people + [
            // the client's name as the seeders wrote it in other cases and spellings
            'BLUE ZONE' => mb_strtoupper($brand),
            'BlueZone' => $brand,
            'bluezone' => 'demo',
            'example.com' => 'demo.test',
            'Riyadh' => (string) config('demo.head_office.city_en', 'Riyadh'),
            'الرياض' => (string) config('demo.head_office.city_ar', 'الرياض'),
        ];

        // every text column of every table, so a name in a page body, a CMS block, a JSON
        // payload or a column nobody thought of is covered too. Structure is untouched: only
        // values that contain a marker are rewritten.
        $skip = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

        foreach (\Illuminate\Support\Facades\Schema::getTables() as $table) {
            $name = $table['name'] ?? null;

            if (! is_string($name) || in_array($name, $skip, true)) {
                continue;
            }

            foreach (\Illuminate\Support\Facades\Schema::getColumns($name) as $column) {
                $type = mb_strtolower((string) ($column['type'] ?? ''));

                if (! preg_match('/char|text|json/', $type)) {
                    continue;
                }

                $columnName = $column['name'];

                foreach ($map as $from => $to) {
                    if ($from === '' || $from === $to) {
                        continue;
                    }

                    rescue(function () use ($name, $columnName, $from, $to): void {
                        \Illuminate\Support\Facades\DB::table($name)
                            ->where($columnName, 'like', '%' . $from . '%')
                            ->update([
                                $columnName => \Illuminate\Support\Facades\DB::raw(
                                    'replace(' . $columnName . ', ' . \Illuminate\Support\Facades\DB::getPdo()->quote($from) . ', ' . \Illuminate\Support\Facades\DB::getPdo()->quote($to) . ')'
                                ),
                            ]);
                    }, report: false);
                }
            }
        }
    }
}
