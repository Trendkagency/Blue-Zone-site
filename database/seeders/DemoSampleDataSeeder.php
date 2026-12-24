<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\Mr\Contact;
use App\Models\Mr\ContactAssignment;
use App\Models\Mr\ScheduledVisit;
use App\Models\Mr\Visit;
use App\Models\Mr\VisitCycle;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Demo\Demo;
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo sample data (skill trendk-demo).
 *
 * The project's own seeders leave the demo thin: a handful of products, a dozen orders and an
 * almost empty medical-rep side. This fills the screens a visitor actually opens, with data that
 * looks like a company that has been trading: a catalogue, months of orders, doctors with a
 * coverage cycle and visits, attendance and expenses.
 *
 * Everything here is demo-native: @demo.test addresses and neutral names. Client-branded text the
 * project's seeders wrote (product names, staff, customers, suppliers, bank accounts) is replaced
 * by DemoSeeder::neutraliseContent() after this runs, never before.
 */
class DemoSampleDataSeeder extends Seeder
{
    use DemoData;

    public function run(): void
    {
        mt_srand(713);

        $this->seedCatalogue();
        $this->seedOrders();
        $this->seedFieldForce();
        $this->seedAttendance();
        $this->seedExpenses();
    }

    // ----------------------------------------------------------------- catalogue

    private function seedCatalogue(): void
    {
        $categories = Category::query()->pluck('id')->all() ?: [null];

        $catalogue = [
            ['Joint & Cartilage Complex', 'مركب المفاصل والغضاريف', 1, 145.00, 96.00, 'Glucosamine, chondroitin and collagen peptides for joint comfort.'],
            ['Cognitive Focus Formula', 'تركيبة التركيز الذهني', 2, 178.00, 118.00, 'Bacopa, citicoline and B12 for memory and concentration.'],
            ['Nerve Support B-Complex', 'فيتامين ب المركب للأعصاب', 3, 132.00, 88.00, 'High-strength B1, B6 and B12 for nerve health.'],
            ['Immune Defence Zinc', 'الزنك لدعم المناعة', 4, 96.00, 62.00, 'Zinc bisglycinate with vitamin C for daily immune support.'],
            ['Cellular Energy NAD+', 'الطاقة الخلوية', 5, 320.00, 214.00, 'NAD+ precursor for cellular energy and healthy ageing.'],
            ['Night Rest Melatonin', 'الميلاتونين للنوم', 6, 88.00, 56.00, 'Prolonged-release melatonin for sleep onset.'],
            ['Cardio Omega-3', 'أوميغا 3 للقلب', 7, 165.00, 108.00, 'Pharmaceutical-grade omega-3 for cardiovascular health.'],
            ['Vitamin D3 + K2 Drops', 'فيتامين د٣ مع ك٢', 4, 118.00, 74.00, 'Drops with vitamin D3 and K2 for bone and immune health.'],
            ['Magnesium Glycinate 400', 'المغنيسيوم جلايسينات', 6, 104.00, 68.00, 'Gentle magnesium for muscle recovery and calm.']
        ];

        foreach ($catalogue as $index => [$nameEn, $nameAr, $categoryIndex, $price, $cost, $tagline]) {
            $categoryId = $categories[($categoryIndex - 1) % max(count($categories), 1)] ?? null;

            Product::query()->updateOrCreate(
                ['sku' => sprintf('NP-%04d', 1100 + $index)],
                [
                    'slug' => Str::slug($nameEn) . '-' . (1100 + $index),
                    'name_en' => $nameEn,
                    'name_ar' => $nameAr,
                    'tagline_en' => $tagline,
                    'tagline_ar' => $nameAr,
                    'category_id' => $categoryId,
                    'type' => 'product',
                    'brand' => Demo::brandName(),
                    'price' => $price,
                    'cost_price' => $cost,
                    'status' => 'active',
                    'is_active' => true,
                    'is_featured' => $index < 3,
                    'is_new' => $index > 5,
                    'is_best_seller' => $index % 3 === 0,
                    'rating' => 4.2 + ($index % 7) / 10,
                    'reviews_count' => 12 + ($index * 7) % 90,
                    'stock_online' => 40 + ($index * 13) % 160,
                    'stock_offline' => 30 + ($index * 11) % 120,
                ]
            );
        }
    }

    // -------------------------------------------------------------------- orders

    private function seedOrders(): void
    {
        $products = Product::query()->where('is_active', true)->get();
        $customers = Customer::query()->limit(40)->get();

        if ($products->isEmpty()) {
            return;
        }

        $statuses = ['delivered', 'delivered', 'delivered', 'delivered', 'shipped', 'processing', 'processing', 'cancelled'];
        $channels = ['online', 'online', 'online', 'quotation', 'pos'];

        for ($i = 0; $i < 54; $i++) {
            $placedAt = Carbon::now()->subDays(mt_rand(1, 78))->setTime(mt_rand(9, 20), mt_rand(0, 59));
            $number = 'NP-' . (20500 + $i);
            $status = $statuses[array_rand($statuses)];

            $lines = [];
            $subtotal = 0.0;

            foreach ($products->random(mt_rand(1, 3)) as $product) {
                $quantity = mt_rand(1, 4);
                $lineTotal = round(((float) $product->price) * $quantity, 2);
                $subtotal += $lineTotal;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => (float) $product->price,
                    'total' => $lineTotal,
                ];
            }

            $customer = $customers->isNotEmpty() ? $customers->random() : null;
            $shipping = mt_rand(0, 1) ? 25.0 : 0.0;
            // the demo's numbers follow the app's own tax setting, not a number of my own
            $tax = round($subtotal * (\App\Services\TaxService::getTaxRate() / 100), 2);

            $order = Order::query()->create([
                'order_number' => $number,
                'channel' => $channels[array_rand($channels)],
                'customer_name' => $customer->name ?? 'Walk-in customer',
                'customer_email' => $customer->email ?? 'customer@demo.test',
                'customer_phone' => $customer->phone ?? $this->phone(),
                'customer_id' => $customer?->id,
                'date' => $placedAt->toDateString(),
                'status' => $status,
                'payment_method' => 'card',
                'payment_status' => $status === 'cancelled' ? 'Refunded' : 'Paid',
                'subtotal' => round($subtotal, 2),
                'discount' => 0,
                'shipping' => $shipping,
                'tax' => $tax,
                'total' => round($subtotal + $shipping + $tax, 2),
                'shipping_address' => ['address' => $this->address()],
                'created_at' => $placedAt,
                'updated_at' => $placedAt,
            ]);

            foreach ($lines as $line) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'item_type' => 'product',
                    'product_id' => $line['product']->id,
                    'product_name_en' => $line['product']->name_en,
                    'product_name_ar' => $line['product']->name_ar,
                    'product_name' => $line['product']->name_en,
                    'sku' => $line['product']->sku,
                    'unit_price' => $line['unit_price'],
                    'price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'total' => $line['total'],
                ]);
            }
        }
    }

    // -------------------------------------------------------------- field force

    private function seedFieldForce(): void
    {
        $reps = $this->seedReps();
        $contacts = $this->seedContacts();

        if ($reps === [] || $contacts === []) {
            return;
        }

        // the screens pick the first active cycle, so the demo works inside the project's own
        // current cycle rather than beside it
        $cycle = VisitCycle::query()->where('status', 'active')->orderBy('start_date')->first();

        if (! $cycle) {
            $cycle = VisitCycle::query()->create([
                'code' => 'CYC-' . Carbon::now()->format('Ym'),
                'name' => 'Coverage cycle ' . Carbon::now()->format('F Y'),
                'start_date' => Carbon::now()->startOfMonth()->toDateString(),
                'end_date' => Carbon::now()->endOfMonth()->toDateString(),
                'status' => 'active',
            ]);
        }

        foreach ($reps as $index => $rep) {
            $portfolio = collect($contacts)->shuffle()->take(8);

            foreach ($portfolio as $contact) {
                $assignment = ContactAssignment::query()->updateOrCreate(
                    ['cycle_id' => $cycle->id, 'mr_id' => $rep->id, 'contact_id' => $contact->id],
                    [
                        'target_visits' => 2,
                        'visits_done' => 0,
                        'target_points' => 6,
                        'achieved_points' => 0,
                        'is_active' => true,
                    ]
                );

                $done = 0;

                // one completed visit in the past, one scheduled ahead
                $visitedAt = Carbon::now()->subDays(mt_rand(2, 26))->setTime(mt_rand(9, 16), [0, 15, 30, 45][array_rand([0, 15, 30, 45])]);

                $scheduled = ScheduledVisit::query()->create([
                    'assignment_id' => $assignment->id,
                    'mr_id' => $rep->id,
                    'contact_id' => $contact->id,
                    'cycle_id' => $cycle->id,
                    'scheduled_at' => $visitedAt,
                    'status' => 'completed',
                    'notes' => 'Scheduled call on ' . $contact->hospital_clinic_name,
                ]);

                $outcome = ['positive', 'positive', 'positive', 'neutral', 'follow_up'][array_rand(['positive', 'positive', 'positive', 'neutral', 'follow_up'])];

                Visit::query()->create([
                    'scheduled_visit_id' => $scheduled->id,
                    'assignment_id' => $assignment->id,
                    'mr_id' => $rep->id,
                    'contact_id' => $contact->id,
                    'cycle_id' => $cycle->id,
                    'checkin_at' => $visitedAt,
                    'checkin_lat' => $contact->latitude,
                    'checkin_lng' => $contact->longitude,
                    'checkout_at' => $visitedAt->copy()->addMinutes(25),
                    'duration_minutes' => 25,
                    'gps_verified' => true,
                    'outcome' => $outcome,
                    'notes' => 'Discussed current stock, samples left and next order timing.',
                ]);

                $done++;

                ScheduledVisit::query()->create([
                    'assignment_id' => $assignment->id,
                    'mr_id' => $rep->id,
                    'contact_id' => $contact->id,
                    'cycle_id' => $cycle->id,
                    'scheduled_at' => Carbon::now()->addDays(mt_rand(1, 12))->setTime(mt_rand(9, 16), 0),
                    'status' => 'planned',
                    'notes' => 'Follow-up call',
                ]);

                $assignment->forceFill(['visits_done' => $done, 'achieved_points' => $done * 3])->save();
            }

            // today's agenda: a demo that opens on an empty day looks like a product nobody uses
            foreach (collect($contacts)->shuffle()->take(3) as $position => $contact) {
                $assignment = ContactAssignment::query()
                    ->where('cycle_id', $cycle->id)
                    ->where('mr_id', $rep->id)
                    ->where('contact_id', $contact->id)
                    ->first();

                $when = $position < 2
                    ? Carbon::now()->startOfDay()->addHours(9 + $position * 2)->addMinutes(15)
                    : Carbon::now()->startOfDay()->addHours(15);

                $doneToday = $position < 2;

                $scheduledToday = ScheduledVisit::query()->create([
                    'assignment_id' => $assignment?->id,
                    'mr_id' => $rep->id,
                    'contact_id' => $contact->id,
                    'cycle_id' => $cycle->id,
                    'scheduled_at' => $when,
                    'status' => $doneToday ? 'completed' : 'planned',
                    'notes' => $doneToday ? 'Morning call' : 'Afternoon call',
                ]);

                if ($doneToday) {
                    Visit::query()->create([
                        'scheduled_visit_id' => $scheduledToday->id,
                        'assignment_id' => $assignment?->id,
                        'mr_id' => $rep->id,
                        'contact_id' => $contact->id,
                        'cycle_id' => $cycle->id,
                        'checkin_at' => $when,
                        'checkin_lat' => $contact->latitude,
                        'checkin_lng' => $contact->longitude,
                        'checkout_at' => $when->copy()->addMinutes(30),
                        'duration_minutes' => 30,
                        'gps_verified' => true,
                        'outcome' => 'positive',
                        'notes' => 'Stock check and a new order for the clinic.',
                    ]);
                }
            }
        }
    }

    /** @return array<int, User> */
    private function seedReps(): array
    {
        $roleId = Role::query()->where('name', 'mr')->value('id')
            ?? Role::query()->where('name', 'like', 'Medical Representative%')->value('id');

        $reps = [];

        $people = [
            ['Mostafa Adel', 'rep.mostafa@demo.test'],
            ['Rana Fouad', 'rep.rana@demo.test'],
            ['Hazem Salah', 'rep.hazem@demo.test'],
        ];

        foreach ($people as [$name, $email]) {
            $reps[] = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make(Str::random(40)),
                    'email_verified_at' => now(),
                    'status' => 'active',
                    'role_id' => $roleId,
                ]
            );
        }

        return $reps;
    }

    /** @return array<int, Contact> */
    private function seedContacts(): array
    {
        $specialtyIds = \App\Models\Mr\ContactSpecialty::query()->pluck('id')->all();
        $classificationIds = \App\Models\Mr\ContactClassification::query()->pluck('id')->all();
        $cities = \App\Models\City::query()->limit(6)->get();

        $first = ['Ahmed', 'Mona', 'Khaled', 'Sara', 'Tarek', 'Nour', 'Hisham', 'Dina', 'Omar', 'Yasmin', 'Karim', 'Laila'];
        $last = ['El Sayed', 'Abdel Rahman', 'Fahmy', 'Ibrahim', 'Hassan', 'Kamel', 'Mostafa', 'Adel', 'Salem', 'Zaki', 'Farouk', 'Nabil'];
        $clinics = ['Nile Medical Centre', 'Al Shifa Clinic', 'Cleopatra Hospital', 'El Salam Specialised', 'Andalusia Clinics', 'Dar Al Fouad', 'Misr International'];

        $contacts = [];

        for ($i = 0; $i < 26; $i++) {
            $city = $cities->isNotEmpty() ? $cities[$i % $cities->count()] : null;
            $name = 'Dr. ' . $first[$i % count($first)] . ' ' . $last[($i * 5) % count($last)];

            $contacts[] = Contact::query()->updateOrCreate(
                ['code' => sprintf('DOC-%04d', 2100 + $i)],
                [
                    'name' => $name,
                    'specialty_id' => $specialtyIds === [] ? null : $specialtyIds[$i % count($specialtyIds)],
                    'classification_id' => $classificationIds === [] ? null : $classificationIds[$i % count($classificationIds)],
                    'country_id' => $city?->country_id,
                    'city_id' => $city?->id,
                    'region' => $city?->name_en,
                    'address' => $this->address(),
                    'latitude' => 24.6 + (mt_rand(0, 900) / 1000),
                    'longitude' => 46.5 + (mt_rand(0, 900) / 1000),
                    'phone' => $this->phone(),
                    'email' => 'doctor' . ($i + 1) . '@demo.test',
                    'hospital_clinic_name' => $clinics[$i % count($clinics)],
                    'notes' => 'Prescriber in ' . ($city?->name_en ?? 'the region') . '.',
                    'is_active' => true,
                ]
            );
        }

        return $contacts;
    }

    // ---------------------------------------------------------------- attendance

    private function seedAttendance(): void
    {
        $employees = Employee::query()->pluck('id')->all();

        if ($employees === []) {
            return;
        }

        for ($daysAgo = 1; $daysAgo <= 21; $daysAgo++) {
            $day = Carbon::now()->subDays($daysAgo);

            if ($day->isFriday() || $day->isSaturday()) {
                continue;
            }

            foreach ($employees as $employeeId) {
                $late = mt_rand(0, 5) === 0 ? mt_rand(5, 35) : 0;
                $checkIn = $day->copy()->setTime(9, 0)->addMinutes($late);
                $checkOut = $day->copy()->setTime(17, mt_rand(0, 40));

                $record = AttendanceRecord::query()
                    ->where('employee_id', $employeeId)
                    ->whereDate('attendance_date', $day->toDateString())
                    ->first() ?? new AttendanceRecord(['employee_id' => $employeeId]);

                $record->forceFill([
                    'attendance_date' => $day->toDateString(),
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'worked_minutes' => (int) $checkIn->diffInMinutes($checkOut),
                    'late_minutes' => $late,
                    'status' => $late > 15 ? 'late' : 'present',
                    'source' => 'biometric',
                ])->save();

            }
        }
    }

    // ------------------------------------------------------------------ expenses

    private function seedExpenses(): void
    {
        $categories = \App\Models\ExpenseCategory::query()->pluck('id')->all();
        $accounts = FinancialAccount::query()->pluck('id')->all();

        if ($categories === [] || $accounts === []) {
            return;
        }

        $titles = [
            ['Cold-chain courier settlement', 'تسوية شحن مبرد'],
            ['Clinic sampling programme', 'برنامج العينات للعيادات'],
            ['Regional sales meeting', 'اجتماع المبيعات الإقليمي'],
            ['Packaging restock', 'إعادة تعبئة المخزون'],
            ['Regulatory filing fee', 'رسوم التسجيل التنظيمي'],
            ['Field team fuel', 'وقود فريق الميدان'],
            ['Digital campaign', 'حملة رقمية'],
            ['Warehouse maintenance', 'صيانة المستودع'],
        ];

        for ($i = 0; $i < 14; $i++) {
            [$titleEn, $titleAr] = $titles[$i % count($titles)];
            $amount = mt_rand(1800, 42000) / 1.0;

            Expense::query()->updateOrCreate(
                ['expense_number' => sprintf('EXP-%s-%04d', Carbon::now()->format('Y'), 200 + $i)],
                [
                    'expense_category_id' => $categories[$i % count($categories)],
                    'financial_account_id' => $accounts[$i % count($accounts)],
                    'title_en' => $titleEn,
                    'title_ar' => $titleAr,
                    'amount' => $amount,
                    'tax_amount' => round($amount * (\App\Services\TaxService::getTaxRate() / 100), 2),
                    'total_amount' => round($amount * (1 + \App\Services\TaxService::getTaxRate() / 100), 2),
                    'expense_date' => Carbon::now()->subDays(mt_rand(3, 70))->toDateString(),
                    'payment_method' => 'bank_transfer',
                    'beneficiary_name' => 'Demo vendor ' . ($i + 1),
                    'status' => ['approved', 'approved', 'pending'][array_rand(['approved', 'approved', 'pending'])],
                ]
            );
        }
    }
}
