<?php

namespace App\Providers;

require_once __DIR__.'/../Helpers/helpers.php';

use App\Models\Area;
use App\Models\AreaBreak;
use App\Models\Employee;
use App\Models\EmployeeAssetAssignment;
use App\Models\EmployeeContract;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\LeaveRequest;
use App\Models\Mr\Visit;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductRecipeItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\QcInspection;
use App\Models\RawMaterial;
use App\Models\RawMaterialBatch;
use App\Models\User;
use App\Models\WorkOrder;
use App\Observers\AreaBreakObserver;
use App\Observers\AreaObserver;
use App\Observers\EmployeeAssetAssignmentObserver;
use App\Observers\EmployeeContractObserver;
use App\Observers\EmployeeObserver;
use App\Observers\InventoryItemObserver;
use App\Observers\InventoryMovementObserver;
use App\Observers\LeaveRequestObserver;
use App\Observers\OrderObserver;
use App\Observers\ProductObserver;
use App\Observers\ProductRecipeItemObserver;
use App\Observers\PurchaseOrderObserver;
use App\Observers\PurchaseReturnObserver;
use App\Observers\QcInspectionObserver;
use App\Observers\RawMaterialBatchObserver;
use App\Observers\RawMaterialObserver;
use App\Observers\UserObserver;
use App\Observers\VisitObserver;
use App\Observers\WorkOrderObserver;
use App\Services\AccountsReceivableStatementService;
use App\Services\CogsProfitabilityReportService;
use App\Services\CollectionService;
use App\Services\FcmService;
use App\Services\InventoryReportService;
use App\Services\Mr\AreaTerritoryService;
use App\Services\Mr\GpsValidationService;
use App\Services\PaymentService;
use App\Services\Product\ProductPersistenceService;
use App\Services\Product\ProductSectionSettingsService;
use App\Services\RawMaterial\RawMaterialManager;
use App\Services\RawMaterial\VendorEvaluationEngine;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Singleton pattern: FcmService
        $this->app->singleton(FcmService::class, function () {
            return FcmService::getInstance();
        });

        // Singleton pattern: GpsValidationService for Medical Representative visit tracking
        $this->app->singleton(GpsValidationService::class, function () {
            return GpsValidationService::getInstance();
        });

        // Singleton pattern: AreaTerritoryService for MR territory management
        $this->app->singleton(AreaTerritoryService::class, function () {
            return AreaTerritoryService::getInstance();
        });

        // Singleton pattern: RawMaterialManager for atomic FEFO & batch reservations
        $this->app->singleton(RawMaterialManager::class, function () {
            return RawMaterialManager::getInstance();
        });

        // Singleton pattern: VendorEvaluationEngine
        $this->app->singleton(VendorEvaluationEngine::class, function () {
            return VendorEvaluationEngine::getInstance();
        });

        // Singleton pattern: PaymentService for financial disbursements
        $this->app->singleton(PaymentService::class, function () {
            return new PaymentService;
        });

        // Singleton pattern: CollectionService for financial revenue collections
        $this->app->singleton(CollectionService::class, function () {
            return new CollectionService;
        });

        // Singleton pattern: CogsProfitabilityReportService
        $this->app->singleton(CogsProfitabilityReportService::class, function () {
            return new CogsProfitabilityReportService;
        });

        // Singleton pattern: InventoryReportService
        $this->app->singleton(InventoryReportService::class, function () {
            return new InventoryReportService;
        });

        // Singleton pattern: AccountsReceivableStatementService
        $this->app->singleton(AccountsReceivableStatementService::class, function () {
            return new AccountsReceivableStatementService;
        });

        // Singleton pattern: Product Section Settings & Transactional Persistence Engines
        $this->app->singleton(ProductSectionSettingsService::class, function () {
            return ProductSectionSettingsService::getInstance();
        });
        $this->app->singleton(ProductPersistenceService::class, function () {
            return ProductPersistenceService::getInstance();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        // Prevent Vite Hot Module Reloading (HMR) on remote domains or production environments
        // A stray public/hot file deployed to a remote server causes ERR_CONNECTION_REFUSED
        if (! $this->app->runningInConsole()) {
            $host = request()->getHost();
            $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1', 'blue-zone.test', 'blue-zone.tld', 'blue_zone_site.test'])
                || str_ends_with($host, '.local')
                || str_ends_with($host, '.test');

            if (! app()->environment('local', 'testing') || ! $isLocalHost) {
                if (file_exists(public_path('hot'))) {
                    @unlink(public_path('hot'));
                }
                Vite::useHotFile(storage_path('framework/disabled_vite.hot'));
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
            $expr = $expression ? "({$expression})" : '()';

            return "<?php echo \App\Services\CurrencyService::symbol{$expr}; ?>";
        });
        Blade::directive('currencyCode', function () {
            return "<?php echo \App\Services\CurrencyService::code(); ?>";
        });

        // Observer pattern: Orders, Products, Inventory items, movements, MR visits, and Areas observers
        Product::observe(ProductObserver::class);
        Order::observe(OrderObserver::class);
        InventoryItem::observe(InventoryItemObserver::class);
        InventoryMovement::observe(InventoryMovementObserver::class);
        Visit::observe(VisitObserver::class);
        Area::observe(AreaObserver::class);
        AreaBreak::observe(AreaBreakObserver::class);
        Employee::observe(EmployeeObserver::class);
        LeaveRequest::observe(LeaveRequestObserver::class);
        EmployeeContract::observe(EmployeeContractObserver::class);
        EmployeeAssetAssignment::observe(EmployeeAssetAssignmentObserver::class);
        User::observe(UserObserver::class);

        // Supply Chain Observers
        RawMaterialBatch::observe(RawMaterialBatchObserver::class);
        RawMaterial::observe(RawMaterialObserver::class);
        ProductRecipeItem::observe(ProductRecipeItemObserver::class);
        QcInspection::observe(QcInspectionObserver::class);
        PurchaseOrder::observe(PurchaseOrderObserver::class);
        PurchaseReturn::observe(PurchaseReturnObserver::class);
        WorkOrder::observe(WorkOrderObserver::class);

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
            || (! app()->runningInConsole() && ! in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1', 'blue-zone.test', 'blue-zone.tld', 'blue_zone_site.test']) && ! str_ends_with(request()->getHost(), '.test') && ! str_ends_with(request()->getHost(), '.local'))
        ) {
            URL::forceScheme('https');
            if (! app()->runningInConsole()) {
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
            $identifier = Str::transliterate(Str::lower($request->input('email', $request->input('username', ''))).'|'.$request->ip());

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
            $identifier = Str::transliterate(Str::lower($request->input('email', '')).'|'.$request->ip());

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
