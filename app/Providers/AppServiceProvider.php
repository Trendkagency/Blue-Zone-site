<?php

namespace App\Providers;

require_once __DIR__ . '/../Helpers/helpers.php';

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use App\Services\CurrencyService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Singleton pattern: FcmService
        $this->app->singleton(\App\Services\FcmService::class, function () {
            return \App\Services\FcmService::getInstance();
        });

        // Singleton pattern: GpsValidationService for Medical Representative visit tracking
        $this->app->singleton(\App\Services\Mr\GpsValidationService::class, function () {
            return \App\Services\Mr\GpsValidationService::getInstance();
        });

        // Singleton pattern: AreaTerritoryService for MR territory management
        $this->app->singleton(\App\Services\Mr\AreaTerritoryService::class, function () {
            return \App\Services\Mr\AreaTerritoryService::getInstance();
        });

        // Singleton pattern: RawMaterialManager for atomic FEFO & batch reservations
        $this->app->singleton(\App\Services\RawMaterial\RawMaterialManager::class, function () {
            return \App\Services\RawMaterial\RawMaterialManager::getInstance();
        });

        // Singleton pattern: VendorEvaluationEngine
        $this->app->singleton(\App\Services\RawMaterial\VendorEvaluationEngine::class, function () {
            return \App\Services\RawMaterial\VendorEvaluationEngine::getInstance();
        });

        // Singleton pattern: PaymentService for financial disbursements
        $this->app->singleton(\App\Services\PaymentService::class, function () {
            return new \App\Services\PaymentService();
        });

        // Singleton pattern: CollectionService for financial revenue collections
        $this->app->singleton(\App\Services\CollectionService::class, function () {
            return new \App\Services\CollectionService();
        });

        // Singleton pattern: CogsProfitabilityReportService
        $this->app->singleton(\App\Services\CogsProfitabilityReportService::class, function () {
            return new \App\Services\CogsProfitabilityReportService();
        });

        // Singleton pattern: InventoryReportService
        $this->app->singleton(\App\Services\InventoryReportService::class, function () {
            return new \App\Services\InventoryReportService();
        });

        // Singleton pattern: AccountsReceivableStatementService
        $this->app->singleton(\App\Services\AccountsReceivableStatementService::class, function () {
            return new \App\Services\AccountsReceivableStatementService();
        });

        // Singleton pattern: Product Section Settings & Transactional Persistence Engines
        $this->app->singleton(\App\Services\Product\ProductSectionSettingsService::class, function () {
            return \App\Services\Product\ProductSectionSettingsService::getInstance();
        });
        $this->app->singleton(\App\Services\Product\ProductPersistenceService::class, function () {
            return \App\Services\Product\ProductPersistenceService::getInstance();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // demo branch: a translated line is brand text, so it follows app.name like every other name
        $this->app->extend('translator', function ($translator, $app) {
            $brandTranslator = new \App\Support\BrandTranslator($translator->getLoader(), $translator->getLocale());
            $brandTranslator->setFallback($translator->getFallback());

            return $brandTranslator;
        });

        \Illuminate\Database\Eloquent\Model::preventLazyLoading(! app()->isProduction());

        // Prevent Vite Hot Module Reloading (HMR) on remote domains or production environments
        // A stray public/hot file deployed to a remote server causes ERR_CONNECTION_REFUSED
        if (!$this->app->runningInConsole()) {
            $host = request()->getHost();
            $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1', 'blue-zone.test', 'blue_zone_site.test'])
                || str_ends_with($host, '.local')
                || str_ends_with($host, '.test');

            if (!app()->environment('local', 'testing') || !$isLocalHost) {
                if (file_exists(public_path('hot'))) {
                    @unlink(public_path('hot'));
                }
                \Illuminate\Support\Facades\Vite::useHotFile(storage_path('framework/disabled_vite.hot'));
            }
        }

        //  Share Localization ISRtl or IsLtr
        Blade::if('isRtl', function () {
            return app()->getLocale() === 'ar';
        });
        Blade::if('isLtr', function () {
            return app()->getLocale() === 'en';
        });
        // Dynamic Currency Directives
        Blade::directive('currency', function ($expression) {
            return "<?php echo \App\Services\CurrencyService::format({$expression}); ?>";
        });
        Blade::directive('currencySymbol', function ($expression = '') {
            $expr = $expression ? "({$expression})" : "()";
            return "<?php echo \App\Services\CurrencyService::symbol{$expr}; ?>";
        });
        Blade::directive('currencyCode', function () {
            return "<?php echo \App\Services\CurrencyService::code(); ?>";
        });

        // Observer pattern: Orders, Products, Inventory items, movements, MR visits, and Areas observers
        \App\Models\Product::observe(\App\Observers\ProductObserver::class);
        \App\Models\Order::observe(\App\Observers\OrderObserver::class);
        \App\Models\InventoryItem::observe(\App\Observers\InventoryItemObserver::class);
        \App\Models\InventoryMovement::observe(\App\Observers\InventoryMovementObserver::class);
        \App\Models\Mr\Visit::observe(\App\Observers\VisitObserver::class);
        \App\Models\Area::observe(\App\Observers\AreaObserver::class);
        \App\Models\AreaBreak::observe(\App\Observers\AreaBreakObserver::class);
        \App\Models\Employee::observe(\App\Observers\EmployeeObserver::class);
        \App\Models\LeaveRequest::observe(\App\Observers\LeaveRequestObserver::class);
        \App\Models\EmployeeContract::observe(\App\Observers\EmployeeContractObserver::class);
        \App\Models\EmployeeAssetAssignment::observe(\App\Observers\EmployeeAssetAssignmentObserver::class);
        \App\Models\User::observe(\App\Observers\UserObserver::class);

        // Supply Chain Observers
        \App\Models\RawMaterialBatch::observe(\App\Observers\RawMaterialBatchObserver::class);
        \App\Models\RawMaterial::observe(\App\Observers\RawMaterialObserver::class);
        \App\Models\ProductRecipeItem::observe(\App\Observers\ProductRecipeItemObserver::class);
        \App\Models\QcInspection::observe(\App\Observers\QcInspectionObserver::class);
        \App\Models\PurchaseOrder::observe(\App\Observers\PurchaseOrderObserver::class);
        \App\Models\PurchaseReturn::observe(\App\Observers\PurchaseReturnObserver::class);
        \App\Models\WorkOrder::observe(\App\Observers\WorkOrderObserver::class);

        // Enforce HTTPS scheme on all URLs, assets, forms, and routes:
        // 1) In production or staging environments
        // 2) When APP_URL starts with https://
        // 3) When request is secure or forwarded from SSL reverse proxies / CDNs (Cloudflare, Hostinger, Nginx)
        // 4) When running on any live remote domain (e.g. blue-zone.trendksoftware.com)
        if (
            $this->app->environment('production', 'staging')
            || config('app.env') === 'production'
            || str_starts_with(config('app.url', ''), 'https://')
            || request()->isSecure()
            || request()->header('X-Forwarded-Proto') === 'https'
            || (!app()->runningInConsole() && !in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1', 'blue-zone.test', 'blue_zone_site.test']) && !str_ends_with(request()->getHost(), '.test') && !str_ends_with(request()->getHost(), '.local'))
        ) {
            URL::forceScheme('https');
            if (!app()->runningInConsole()) {
                request()->server->set('HTTPS', 'on');
            }
        }

        Gate::before(function ($user, string $ability) {
            if ($user instanceof User && $user->hasRole(['super_admin', 'Super Admin', 'admin'])) {
                return true;
            }
        });

        $permissions = [
            'manage_products',
            'manage_inventory',
            'manage_orders',
            'manage_customers',
            'manage_users',
            'manage_roles',
            'manage_cms',
            'view_reports',
            'manage_settings',

            // Supply Chain permissions
            'suppliers.view',
            'suppliers.create',
            'suppliers.edit',
            'suppliers.delete',
            'suppliers.approve',
            'raw_materials.view',
            'raw_materials.create',
            'raw_materials.edit',
            'raw_materials.delete',
            'purchase_orders.view',
            'purchase_orders.create',
            'purchase_orders.edit',
            'purchase_orders.delete',
            'purchase_orders.approve',
            'purchase_returns.view',
            'purchase_returns.create',
            'purchase_returns.edit',
            'purchase_returns.delete',
            'purchase_returns.approve',
            'goods_receipts.view',
            'goods_receipts.create',
            'batches.view',
            'batches.transfer',
            'batches.adjust',
            'qc.view',
            'qc.create',
            'qc.verify',
            'work_orders.view',
            'work_orders.create',
            'work_orders.dispense',
            'work_orders.complete',
            'supply_chain_reports.view',
        ];

        foreach ($permissions as $permission) {
            Gate::define($permission, function ($user) use ($permission) {
                return $user instanceof User && $user->hasPermission($permission);
            });
        }

        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // 1. Authentication: Login (Customer & Admin) - 5 attempts / minute per IP + email
        RateLimiter::for('login', function (Request $request) {
            $identifier = Str::transliterate(Str::lower($request->input('email', $request->input('username', ''))) . '|' . $request->ip());

            return Limit::perMinute(5)->by($identifier)->response(function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => app()->getLocale() === 'ar'
                            ? "تم تجاوز عدد محاولات تسجيل الدخول المسموح بها. يرجى الانتظار {$retryAfter} ثانية قبل المحاولة مرة أخرى."
                            : "Too many login attempts. Please try again in {$retryAfter} seconds.",
                        'retry_after' => (int) $retryAfter,
                    ], 429, $headers);
                }

                return back()->withInput($request->only('email', 'username', 'remember'))
                    ->withErrors([
                        'email' => app()->getLocale() === 'ar'
                            ? "تم تجاوز عدد محاولات الدخول المسموح بها. يرجى الانتظار {$retryAfter} ثانية."
                            : "Too many login attempts. Please try again in {$retryAfter} seconds.",
                    ])->withHeaders($headers);
            });
        });

        // 2. Authentication: Registration - 3 registrations / minute per IP
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip())->response(function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => app()->getLocale() === 'ar'
                            ? "تم تجاوز الحد المسموح به لإنشاء الحسابات. يرجى الانتظار {$retryAfter} ثانية."
                            : "Registration limit exceeded. Please wait {$retryAfter} seconds.",
                        'retry_after' => (int) $retryAfter,
                    ], 429, $headers);
                }

                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors([
                        'email' => app()->getLocale() === 'ar'
                            ? "تم تجاوز محاولات التسجيل. يرجى الانتظار {$retryAfter} ثانية."
                            : "Too many registration attempts. Please wait {$retryAfter} seconds.",
                    ])->withHeaders($headers);
            });
        });

        // 3. Authentication: Password Reset - 3 requests / minute per IP + email
        RateLimiter::for('password-reset', function (Request $request) {
            $identifier = Str::transliterate(Str::lower($request->input('email', '')) . '|' . $request->ip());

            return Limit::perMinute(3)->by($identifier)->response(function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => app()->getLocale() === 'ar'
                            ? "تم تجاوز الحد المسموح لطلبات الاستعادة. يرجى الانتظار {$retryAfter} ثانية."
                            : "Password reset limit exceeded. Please wait {$retryAfter} seconds.",
                        'retry_after' => (int) $retryAfter,
                    ], 429, $headers);
                }

                return back()->withInput($request->only('email'))
                    ->withErrors([
                        'email' => app()->getLocale() === 'ar'
                            ? "يرجى الانتظار {$retryAfter} ثانية قبل طلب رابط جديد."
                            : "Please wait {$retryAfter} seconds before requesting another link.",
                    ])->withHeaders($headers);
            });
        });

        // 4. Cart Operations (Add, Update, Remove, Clear) - 30 requests / minute
        RateLimiter::for('cart', function (Request $request) {
            $key = $request->user()?->id ?: ($request->hasSession() ? $request->session()->getId() : null) ?: $request->ip();

            return Limit::perMinute(30)->by($key)->response(function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                return response()->json([
                    'success' => false,
                    'message' => app()->getLocale() === 'ar'
                        ? "تم إرسال طلبات متتالية سريعة للسلة. يرجى الانتظار {$retryAfter} ثانية قبل المحاولة مجدداً."
                        : "Cart request rate limit exceeded. Please wait {$retryAfter} seconds.",
                    'retry_after' => (int) $retryAfter,
                ], 429, $headers);
            });
        });

        // 5. Coupon Verification - 5 attempts / minute (Anti-brute force)
        RateLimiter::for('coupon', function (Request $request) {
            $key = $request->user()?->id ?: ($request->hasSession() ? $request->session()->getId() : null) ?: $request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => app()->getLocale() === 'ar'
                            ? "تم تجاوز الحد المسموح لتجربة الكوبونات. يرجى الانتظار {$retryAfter} ثانية."
                            : "Too many coupon attempts. Please wait {$retryAfter} seconds.",
                        'retry_after' => (int) $retryAfter,
                    ], 429, $headers);
                }

                return back()->withInput()->with(
                    'error',
                    app()->getLocale() === 'ar'
                    ? "تم تجاوز الحد المسموح لتجربة الكوبونات. يرجى الانتظار {$retryAfter} ثانية."
                    : "Too many coupon attempts. Please wait {$retryAfter} seconds."
                )->withHeaders($headers);
            });
        });

        // 6. Checkout & Order Placement - 5 orders / minute
        RateLimiter::for('checkout', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $request, array $headers) {
                $retryAfter = $headers['Retry-After'] ?? 60;
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => app()->getLocale() === 'ar'
                            ? "تم إرسال عدة طلبات دفع في وقت قصير. يرجى الانتظار {$retryAfter} ثانية."
                            : "Too many checkout requests. Please wait {$retryAfter} seconds.",
                        'retry_after' => (int) $retryAfter,
                    ], 429, $headers);
                }

                return back()->with(
                    'error',
                    app()->getLocale() === 'ar'
                    ? "يرجى الانتظار {$retryAfter} ثانية قبل تأكيد الطلب مجدداً."
                    : "Please wait {$retryAfter} seconds before placing an order again."
                )->withHeaders($headers);
            });
        });

        // 7. Polling / Refresh / Heartbeat - 60 requests / minute
        RateLimiter::for('polling', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();

            return Limit::perMinute(60)->by($key)->response(function (Request $request, array $headers) {
                return response()->json([
                    'status' => 'throttled',
                    'message' => 'Polling frequency limit reached.',
                ], 429, $headers);
            });
        });
    }
}
