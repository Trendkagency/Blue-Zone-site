@php
    $isAr = app()->getLocale() === 'ar';
    $firstRole = $roles->first();
    $rolesJsPayload = $roles->map(function ($r) use ($matrixData) {
        $meta = $matrixData[$r->id] ?? [];
        return [
            'id' => $r->id,
            'name' => $r->name,
            'users_count' => (int) ($r->users_count ?? 0),
            'coverage_pct' => (int) ($meta['coverage_pct'] ?? 0),
            'is_wildcard' => !empty($meta['is_wildcard']),
            'is_super' => in_array(strtolower($r->name), ['super admin', 'admin'], true),
            'edit_url' => route('admin.roles.edit', $r->id),
        ];
    })->values()->all();
@endphp

<x-layouts.admin 
    :pageTitle="$isAr ? 'مصفوفة الصلاحيات المتقدمة للأدوار' : 'Granular Permission Matrix'" 
    :pageSubtitle="$isAr ? 'استعراض وإدارة الصلاحيات الدقيقة لكافة الأدوار على مستوى جميع أقسام ووظائف النظام (CRM، المبيعات، الموارد البشرية، المخزون، الإدارة)' : 'Cross-functional permission matrix mapping all system roles against every functional section and CRUD operation.'"
    :breadcrumbs="[
        (__('admin.menu.access_control') ?? 'Access Control') => route('admin.roles.index'),
        (__('admin.menu.roles') ?? 'Roles') => route('admin.roles.index'),
        ($isAr ? 'مصفوفة الصلاحيات' : 'Permission Matrix') => route('admin.roles.matrix')
    ]"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto">
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary font-bold text-xs sm:text-sm shadow-sm bg-[#0A4F78] hover:bg-[#062B49] text-white flex-1 sm:flex-none justify-center">
                <i class="fa-solid fa-plus mr-1.5 ml-1.5"></i>
                <span>{{ $isAr ? 'إنشاء دور جديد' : 'Create Custom Role' }}</span>
            </a>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary font-bold text-xs sm:text-sm flex-1 sm:flex-none justify-center">
                <i class="fa-solid fa-shield-halved mr-1.5 ml-1.5"></i>
                <span>{{ $isAr ? 'قائمة الأدوار' : 'Roles List' }}</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary font-bold text-xs sm:text-sm hidden sm:inline-flex justify-center">
                <i class="fa-solid fa-users mr-1.5 ml-1.5"></i>
                <span>{{ $isAr ? 'المستخدمون والموظفون' : 'Staff Users' }}</span>
            </a>
        </div>
    </x-slot>

    <style>
        .bz-thin-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: rgba(10, 79, 120, 0.45) rgba(148, 163, 184, 0.15);
        }
        .bz-thin-scrollbar::-webkit-scrollbar {
            height: 8px;
            width: 8px;
        }
        .bz-thin-scrollbar::-webkit-scrollbar-track {
            background: rgba(148, 163, 184, 0.14);
            border-radius: 9999px;
        }
        .bz-thin-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(10, 79, 120, 0.45);
            border-radius: 9999px;
        }
        html.dark .bz-thin-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(56, 189, 248, 0.45);
        }
        .bz-matrix-sticky-col {
            box-shadow: inset -1px 0 0 rgba(148, 163, 184, 0.28), 6px 0 12px -10px rgba(15, 23, 42, 0.18);
        }
        html[dir="rtl"] .bz-matrix-sticky-col {
            box-shadow: inset 1px 0 0 rgba(148, 163, 184, 0.28), -6px 0 12px -10px rgba(15, 23, 42, 0.18);
        }
        html.dark .bz-matrix-sticky-col {
            box-shadow: inset -1px 0 0 rgba(21, 69, 110, 0.9), 6px 0 14px -8px rgba(0, 0, 0, 0.45);
        }
        html.dark[dir="rtl"] .bz-matrix-sticky-col {
            box-shadow: inset 1px 0 0 rgba(21, 69, 110, 0.9), -6px 0 14px -8px rgba(0, 0, 0, 0.45);
        }
    </style>

    <div class="min-w-0 max-w-full">
    <!-- 1. Top Navigation Tabs (Always Wrapped & 100% Visible — Zero Clipping) -->
    <div class="mb-4 sm:mb-6">
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 border-b border-slate-200 dark:border-[#15456E] pb-3">
            <a href="{{ route('admin.roles.index') }}" 
               class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold transition-all text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#062B49] inline-flex items-center gap-1.5">
                <i class="fa-solid fa-shield-halved"></i>
                <span>{{ $isAr ? 'الأدوار النشطة' : 'Active Roles' }}</span>
                <span class="px-2 py-0.5 text-[11px] rounded-full bg-slate-200 dark:bg-[#031827] text-slate-700 dark:text-slate-300 font-mono">{{ $totalRolesCount }}</span>
            </a>

            <a href="{{ route('admin.roles.matrix') }}" 
               class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-xs sm:text-sm font-black transition-all bg-[#0A4F78] text-white shadow-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-table-cells"></i>
                <span>{{ $isAr ? 'مصفوفة الصلاحيات' : 'Permission Matrix' }}</span>
                <span class="px-2 py-0.5 text-[11px] rounded-full bg-white/20 text-white font-mono">{{ $totalModulesCount }}</span>
            </a>

            <a href="{{ route('admin.roles.index', ['status' => 'trashed']) }}" 
               class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-xs sm:text-sm font-bold transition-all text-slate-600 dark:text-slate-300 hover:bg-rose-50 dark:hover:bg-rose-950/20 inline-flex items-center gap-1.5">
                <i class="fa-solid fa-trash-can"></i>
                <span>{{ $isAr ? 'سلة المحذوفات' : 'Trash Archive' }}</span>
            </a>
        </div>
    </div>

    <!-- 2. Matrix Summary KPI Cards (Compact 2x2 on Mobile, 4-Col Executive Row on Desktop) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 mb-4 sm:mb-6">
        <div class="card p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#15456E] bg-white dark:bg-[#062B49] rounded-xl sm:rounded-2xl shadow-sm transition-colors flex flex-col justify-between text-center">
            <div class="flex items-center justify-center gap-1.5 mb-1">
                <span class="w-6 h-6 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-[#0A4F78] dark:text-sky-400 flex items-center justify-center text-[11px]">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
                <span class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 leading-tight">
                    {{ $isAr ? 'الأدوار المعرفة' : 'Configured Roles' }}
                </span>
            </div>
            <span class="text-xl sm:text-2xl font-black text-[#0A4F78] dark:text-sky-400 font-mono">{{ $totalRolesCount }}</span>
            <span class="text-[10px] text-slate-400 mt-0.5 truncate">{{ $isAr ? 'أدوار نشطة بالنظام' : 'Active system roles' }}</span>
        </div>

        <div class="card p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#15456E] bg-white dark:bg-[#062B49] rounded-xl sm:rounded-2xl shadow-sm transition-colors flex flex-col justify-between text-center">
            <div class="flex items-center justify-center gap-1.5 mb-1">
                <span class="w-6 h-6 rounded-lg bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 flex items-center justify-center text-[11px]">
                    <i class="fa-solid fa-layer-group"></i>
                </span>
                <span class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 leading-tight">
                    {{ $isAr ? 'أقسام ووظائف النظام' : 'Monitored Sections' }}
                </span>
            </div>
            <span class="text-xl sm:text-2xl font-black text-teal-600 dark:text-teal-400 font-mono">{{ $totalModulesCount }}</span>
            <span class="text-[10px] text-slate-400 mt-0.5 truncate">{{ count($categorizedModules) }} {{ $isAr ? 'مجالات وظيفية' : 'functional domains' }}</span>
        </div>

        <div class="card p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#15456E] bg-white dark:bg-[#062B49] rounded-xl sm:rounded-2xl shadow-sm transition-colors flex flex-col justify-between text-center">
            <div class="flex items-center justify-center gap-1.5 mb-1">
                <span class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center text-[11px]">
                    <i class="fa-solid fa-users"></i>
                </span>
                <span class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 leading-tight">
                    {{ $isAr ? 'إجمالي كادر الموظفين' : 'Assigned Staff' }}
                </span>
            </div>
            <span class="text-xl sm:text-2xl font-black text-sky-600 dark:text-sky-400 font-mono">{{ $totalStaffCount }}</span>
            <span class="text-[10px] text-slate-400 mt-0.5 truncate">{{ $isAr ? 'مستخدم مربوط بأدوار' : 'Users attached to roles' }}</span>
        </div>

        <div class="card p-3.5 sm:p-4 border border-slate-200/80 dark:border-[#15456E] bg-white dark:bg-[#062B49] rounded-xl sm:rounded-2xl shadow-sm transition-colors flex flex-col justify-between text-center">
            <div class="flex items-center justify-center gap-1.5 mb-1">
                <span class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-[11px]">
                    <i class="fa-solid fa-sliders"></i>
                </span>
                <span class="text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400 leading-tight">
                    {{ $isAr ? 'التحكم الإجرائي (CRUD)' : 'CRUD Levels' }}
                </span>
            </div>
            <span class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono">{{ count($actions) }}</span>
            <span class="text-[10px] text-slate-400 mt-0.5 truncate">View | Create | Edit | Delete</span>
        </div>
    </div>

    <!-- 3. Domain Filter Controls (Native Select on Mobile, Wrapped Pills on Tablet/Desktop — Zero Clipping) -->
    <div class="mb-4">
        <div class="block md:hidden">
            <label for="mobileDomainSelect" class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 mb-1.5">
                <i class="fa-solid fa-layer-group text-[#0A4F78] dark:text-sky-400 mr-1 ml-1"></i>
                {{ $isAr ? 'تصفية حسب المجال الوظيفي:' : 'Filter by Functional Domain:' }}
            </label>
            <select id="mobileDomainSelect" onchange="filterMatrixDomain(this.value)" class="form-select text-xs font-bold py-2.5 px-3 rounded-xl w-full">
                <option value="all">{{ $isAr ? 'كافة الأقسام والمجالات' : 'All Sections & Domains' }} ({{ $totalModulesCount }})</option>
                @foreach($categorizedModules as $domainKey => $domainMeta)
                    <option value="{{ $domainKey }}">
                        {{ $isAr ? $domainMeta['label']['ar'] : $domainMeta['label']['en'] }} ({{ count($domainMeta['modules']) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="hidden md:flex flex-wrap items-center gap-2">
            <button type="button" onclick="filterMatrixDomain('all')" id="domain-pill-all"
                class="domain-filter-pill px-3.5 py-2 rounded-xl text-xs font-bold transition-all bg-[#0A4F78] text-white shadow-xs cursor-pointer inline-flex items-center gap-1.5">
                <i class="fa-solid fa-layer-group"></i>
                <span>{{ $isAr ? 'كافة الأقسام والمجالات' : 'All Sections' }}</span>
                <span class="text-[10px] opacity-80 font-mono">({{ $totalModulesCount }})</span>
            </button>

            @foreach($categorizedModules as $domainKey => $domainMeta)
                <button type="button" onclick="filterMatrixDomain('{{ $domainKey }}')" id="domain-pill-{{ $domainKey }}"
                    class="domain-filter-pill px-3.5 py-2 rounded-xl text-xs font-bold transition-all bg-white dark:bg-[#062B49] text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-[#15456E] hover:border-[#0A4F78] dark:hover:border-sky-400 cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid {{ $domainMeta['icon'] }} text-sky-500"></i>
                    <span>{{ $isAr ? $domainMeta['label']['ar'] : $domainMeta['label']['en'] }}</span>
                    <span class="text-[10px] opacity-70 font-mono">({{ count($domainMeta['modules']) }})</span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- 4. Main Granular Permission Matrix Card -->
    <div class="card p-0 overflow-hidden shadow-sm border border-slate-200/80 dark:border-[#15456E] bg-white dark:bg-[#062B49] rounded-2xl mb-8 transition-colors">
        <!-- Responsive Card Header + Live Search + Role Filter + Legend -->
        <div class="p-3.5 sm:p-4 border-b border-slate-200/80 dark:border-[#15456E] bg-slate-50/80 dark:bg-[#031827]/70 space-y-3">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5">
                <div class="min-w-0">
                    <h3 class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-white flex items-center gap-2 m-0">
                        <i class="fa-solid fa-table text-[#0A4F78] dark:text-sky-400 shrink-0"></i>
                        <span class="truncate">{{ $isAr ? 'مصفوفة الصلاحيات التفصيلية عبر الأدوار' : 'Complete Functional Permission Matrix' }}</span>
                    </h3>
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0 leading-relaxed">
                        {{ $isAr ? 'دليل الرموز: V = عرض | C = إضافة | E = تعديل | D = حذف' : 'Legend: V = View | C = Create | E = Edit | D = Delete' }}
                    </p>
                </div>

                <!-- Action Legend Badges (Always cleanly wrapped) -->
                <div class="flex items-center gap-1.5 text-[11px] font-bold flex-wrap">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                        <i class="fa-solid fa-check text-[10px]"></i> {{ $isAr ? 'متاح ومفعل' : 'Granted' }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-200/70 text-slate-600 dark:bg-[#031827] dark:text-slate-400">
                        <i class="fa-solid fa-minus text-[10px]"></i> {{ $isAr ? 'محجوب' : 'Restricted' }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                        <i class="fa-solid fa-crown text-[10px]"></i> {{ $isAr ? 'شامل (*)' : 'Wildcard (*)' }}
                    </span>
                </div>
            </div>

            <!-- Live Search & Desktop Role Focus Filter -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <div class="search-wrapper flex-1">
                    <i class="fa-solid fa-magnifying-glass search-icon"></i>
                    <input type="text" id="matrixModuleSearch" oninput="applyMatrixFilters()"
                        placeholder="{{ $isAr ? 'ابحث باسم القسم أو المفتاح (مثال: العملاء، الفواتير، crm)...' : 'Search sections by name or key (e.g. leads, invoices, hr)...' }}"
                        class="form-control search-input text-xs py-2 rounded-xl">
                </div>

                <div class="hidden lg:flex items-center gap-2 shrink-0">
                    <select id="desktopRoleFilter" onchange="filterDesktopRoleColumn(this.value)" class="form-select text-xs py-2 rounded-xl w-56">
                        <option value="all">{{ $isAr ? 'عرض جميع الأدوار (' . count($roles) . ')' : 'All Roles (' . count($roles) . ')' }}</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }} ({{ $matrixData[$role->id]['coverage_pct'] ?? 0 }}%)</option>
                        @endforeach
                    </select>
                    <div class="inline-flex items-center gap-1" title="{{ $isAr ? 'تمرير الأعمدة أفقياً' : 'Scroll role columns' }}">
                        <button type="button" onclick="scrollDesktopMatrix(-360)" class="w-8 h-8 rounded-lg bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E] text-slate-600 dark:text-slate-300 hover:border-[#0A4F78] flex items-center justify-center cursor-pointer transition-colors">
                            <i class="fa-solid fa-chevron-left rtl:rotate-180 text-xs"></i>
                        </button>
                        <button type="button" onclick="scrollDesktopMatrix(360)" class="w-8 h-8 rounded-lg bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E] text-slate-600 dark:text-slate-300 hover:border-[#0A4F78] flex items-center justify-center cursor-pointer transition-colors">
                            <i class="fa-solid fa-chevron-right rtl:rotate-180 text-xs"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===============================================================
             A. MOBILE & TABLET ROLE-INSPECTOR CARD VIEW (< 1024px)
             Zero horizontal squishing, full-width readable cards & role rail
             =============================================================== -->
        <div class="block lg:hidden p-3 sm:p-4 space-y-4" id="mobileMatrixCards">
            <!-- Role Switcher: Prev/Next Stepper + Native Select + Wrapped Role Chips (Zero Horizontal Clipping) -->
            <div class="space-y-2.5">
                <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400 flex items-center justify-between">
                    <span>{{ $isAr ? 'اختر الدور لاستعراض وتعديل صلاحياته:' : 'Select a Role to inspect permissions:' }}</span>
                    <span class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-slate-100 dark:bg-[#031827] text-slate-600 dark:text-slate-300">{{ count($roles) }} {{ $isAr ? 'أدوار' : 'roles' }}</span>
                </div>

                <!-- 1-Tap Stepper + Dropdown -->
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="stepMobileRole(-1)" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-[#031827] border border-slate-200 dark:border-[#15456E] text-slate-700 dark:text-slate-200 hover:border-[#0A4F78] flex items-center justify-center shrink-0 cursor-pointer transition-colors" title="{{ $isAr ? 'الدور السابق' : 'Previous Role' }}">
                        <i class="fa-solid fa-chevron-left rtl:rotate-180 text-xs"></i>
                    </button>
                    <select id="mobileRoleSelect" onchange="selectMobileRole(parseInt(this.value, 10))" class="form-select text-xs font-bold py-2 px-3 rounded-xl flex-1 min-w-0">
                        @foreach($roles as $role)
                            @php
                                $roleMeta = $matrixData[$role->id] ?? [];
                                $covPct = (int) ($roleMeta['coverage_pct'] ?? 0);
                            @endphp
                            <option value="{{ $role->id }}">
                                {{ $role->name }} — {{ $role->users_count }} {{ $isAr ? 'موظف' : 'staff' }} ({{ $covPct }}%)
                            </option>
                        @endforeach
                    </select>
                    <button type="button" onclick="stepMobileRole(1)" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-[#031827] border border-slate-200 dark:border-[#15456E] text-slate-700 dark:text-slate-200 hover:border-[#0A4F78] flex items-center justify-center shrink-0 cursor-pointer transition-colors" title="{{ $isAr ? 'الدور التالي' : 'Next Role' }}">
                        <i class="fa-solid fa-chevron-right rtl:rotate-180 text-xs"></i>
                    </button>
                </div>

                <!-- Wrapped Quick-Tap Role Chips (All roles visible without horizontal scroll) -->
                <div class="flex flex-wrap items-center gap-1.5" id="mobileRoleSelector">
                    @foreach($roles as $idx => $role)
                        @php
                            $roleMeta = $matrixData[$role->id] ?? [];
                            $isSuper = in_array(strtolower($role->name), ['super admin', 'admin'], true);
                            $covPct = (int) ($roleMeta['coverage_pct'] ?? 0);
                            $isFirst = $idx === 0;
                        @endphp
                        <button type="button"
                            onclick="selectMobileRole({{ $role->id }})"
                            id="mobile-role-btn-{{ $role->id }}"
                            data-role-id="{{ $role->id }}"
                            class="mobile-role-pill px-2.5 py-1.5 rounded-lg border text-[11px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 max-w-full {{ $isFirst ? 'bg-[#0A4F78] text-white border-[#0A4F78] shadow-sm' : 'bg-slate-50 dark:bg-[#031827] text-slate-700 dark:text-slate-200 border-slate-200 dark:border-[#15456E]' }}">
                            @if($isSuper)
                                <i class="fa-solid fa-crown text-amber-400 text-[10px] shrink-0"></i>
                            @endif
                            <span class="truncate">{{ $role->name }}</span>
                            <span class="mobile-role-pct px-1.5 py-0.5 rounded text-[9px] font-mono font-black shrink-0 {{ $isFirst ? 'bg-white/20 text-white' : 'bg-sky-100 dark:bg-sky-500/20 text-sky-800 dark:text-sky-300' }}">
                                {{ $covPct }}%
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Active Mobile Role Context Card -->
            @if($firstRole)
                @php
                    $firstMeta = $matrixData[$firstRole->id] ?? [];
                    $firstPct = (int) ($firstMeta['coverage_pct'] ?? 0);
                @endphp
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-[#031827] border border-slate-200/90 dark:border-[#15456E] space-y-3" id="mobileActiveRoleCard">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span id="mobileActiveRoleCrown" class="{{ in_array(strtolower($firstRole->name), ['super admin', 'admin'], true) ? '' : 'hidden' }}">
                                    <i class="fa-solid fa-crown text-amber-500 text-xs"></i>
                                </span>
                                <h4 id="mobileActiveRoleName" class="text-sm font-black text-slate-900 dark:text-white m-0 truncate">{{ $firstRole->name }}</h4>
                            </div>
                            <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                                <span id="mobileActiveRoleStaff">{{ $firstRole->users_count }} {{ $isAr ? 'موظف' : 'staff' }}</span>
                                <span>•</span>
                                <span id="mobileActiveRoleCoverage" class="font-bold text-[#0A4F78] dark:text-sky-400">{{ $isAr ? 'تغطية الصلاحيات:' : 'Coverage:' }} {{ $firstPct }}%</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <a id="mobileActiveRoleEditBtn" href="{{ route('admin.roles.edit', $firstRole->id) }}"
                               class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E] text-[11px] font-bold text-[#0A4F78] dark:text-sky-400 inline-flex items-center gap-1">
                                <i class="fa-solid fa-pen-to-square"></i>
                                <span>{{ $isAr ? 'تعديل' : 'Edit' }}</span>
                            </a>
                            <button type="button" id="mobileActiveRoleCustomizeBtn"
                                onclick="openQuickMatrixModal({{ $firstRole->id }}, '{{ addslashes($firstRole->name) }}')"
                                class="px-2.5 py-1.5 rounded-lg bg-[#0A4F78] text-white text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-sliders"></i>
                                <span>{{ $isAr ? 'تخصيص' : 'Customize' }}</span>
                            </button>
                        </div>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-[#062B49] overflow-hidden">
                        <div id="mobileActiveRoleBar" class="h-full rounded-full bg-gradient-to-r from-[#0A4F78] to-emerald-500 transition-all duration-300" style="width: {{ $firstPct }}%"></div>
                    </div>
                </div>
            @endif

            <!-- Mobile Domain & Module Accordion Cards -->
            <div class="space-y-3" id="mobileDomainsContainer">
                @foreach($categorizedModules as $domainKey => $domainMeta)
                    <div class="mobile-domain-group domain-{{ $domainKey }} rounded-2xl border border-slate-200/90 dark:border-[#15456E] overflow-hidden bg-white dark:bg-[#062B49]" data-domain="{{ $domainKey }}">
                        <div class="px-3.5 py-2.5 bg-slate-100/90 dark:bg-[#031827] border-b border-slate-200 dark:border-[#15456E] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-6 h-6 rounded-lg bg-[#0A4F78] text-white flex items-center justify-center text-[11px] shrink-0">
                                    <i class="fa-solid {{ $domainMeta['icon'] }}"></i>
                                </div>
                                <span class="font-extrabold text-xs text-slate-800 dark:text-slate-100 leading-snug">
                                    {{ $isAr ? $domainMeta['label']['ar'] : $domainMeta['label']['en'] }}
                                </span>
                            </div>
                            <span class="shrink-0 px-2 py-0.5 rounded-full bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E] text-[10px] font-mono font-bold text-slate-600 dark:text-slate-300">
                                {{ count($domainMeta['modules']) }}
                            </span>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-[#15456E]/60">
                            @foreach($domainMeta['modules'] as $modKey => $modMeta)
                                @php
                                    $searchHaystack = strtolower(($modMeta['name_ar'] ?? '') . ' ' . ($modMeta['name_en'] ?? '') . ' admin.' . $modKey . ' ' . ($modMeta['desc_ar'] ?? '') . ' ' . ($modMeta['desc_en'] ?? ''));
                                @endphp
                                <div class="mobile-module-card domain-{{ $domainKey }} p-3.5 flex items-start justify-between gap-3"
                                     data-domain="{{ $domainKey }}"
                                     data-mod-key="{{ $modKey }}"
                                     data-search="{{ $searchHaystack }}">
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-xs text-slate-900 dark:text-white leading-snug">
                                            {{ $isAr ? $modMeta['name_ar'] : $modMeta['name_en'] }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">admin.{{ $modKey }}</div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 mb-0 leading-relaxed">
                                            {{ $isAr ? $modMeta['desc_ar'] : $modMeta['desc_en'] }}
                                        </p>
                                    </div>
                                    <div class="mobile-mod-perm-slot shrink-0 self-center" data-mod-key="{{ $modKey }}"></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="mobileEmptySearch" class="hidden p-8 text-center rounded-2xl border border-dashed border-slate-300 dark:border-[#15456E] text-xs text-slate-500 dark:text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-lg mb-2 block opacity-40"></i>
                {{ $isAr ? 'لا توجد أقسام مطابقة لعبارة البحث الحالية.' : 'No sections match your current search filter.' }}
            </div>
        </div>

        <!-- ===============================================================
             B. DESKTOP FULL COMPARISON MATRIX TABLE (>= 1024px)
             Sticky Header + Sticky Module Column + Sticky Domain Labels
             =============================================================== -->
        <div id="matrixTableScrollWrap" class="hidden lg:block overflow-auto max-h-[72vh] bz-thin-scrollbar">
            <table class="w-full text-start text-sm border-collapse" id="matrixTable">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#031827] text-slate-800 dark:text-slate-200 border-b border-slate-200 dark:border-[#15456E]">
                        <!-- Corner Cell: Sticky Top + Start -->
                        <th class="px-5 py-4 min-w-[250px] max-w-[290px] sticky top-0 start-0 z-30 bg-slate-50 dark:bg-[#031827] bz-matrix-sticky-col">
                            <div class="font-extrabold text-xs uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                {{ $isAr ? 'القسم / الوظيفة' : 'System Module / Section' }}
                            </div>
                        </th>

                        <!-- Sticky Role Headers -->
                        @foreach($roles as $role)
                            @php
                                $roleMeta = $matrixData[$role->id] ?? null;
                                $isSuper = in_array(strtolower($role->name), ['super admin', 'admin'], true);
                            @endphp
                            <th data-role-col="{{ $role->id }}" class="px-3.5 py-3.5 min-w-[160px] text-center sticky top-0 z-20 bg-slate-50 dark:bg-[#031827] border-s border-slate-200/60 dark:border-[#15456E]/60 align-top">
                                <div class="flex flex-col items-center">
                                    <div class="flex items-center gap-1.5 justify-center mb-1">
                                        <span class="font-bold text-xs xl:text-sm text-slate-900 dark:text-white leading-tight">{{ $role->name }}</span>
                                        @if($isSuper)
                                            <i class="fa-solid fa-crown text-amber-500 text-xs shrink-0" title="Super Admin"></i>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1.5 mb-2">
                                        <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-700 dark:bg-[#062B49] dark:text-slate-300">
                                            {{ $role->users_count }} {{ $isAr ? 'موظف' : 'staff' }}
                                        </span>
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded font-mono {{ ($roleMeta['coverage_pct'] ?? 0) >= 80 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300' }}">
                                            {{ $roleMeta['coverage_pct'] ?? 0 }}%
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('admin.roles.edit', $role->id) }}" class="text-[11px] font-bold text-[#0A4F78] dark:text-sky-400 hover:underline inline-flex items-center gap-1" title="{{ $isAr ? 'تعديل الدور' : 'Edit Role' }}">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                            <span>{{ $isAr ? 'تعديل' : 'Edit' }}</span>
                                        </a>
                                        <span class="text-slate-300 dark:text-slate-600">|</span>
                                        <button type="button" onclick="openQuickMatrixModal({{ $role->id }}, '{{ addslashes($role->name) }}')" class="text-[11px] font-bold text-teal-600 dark:text-teal-400 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <i class="fa-solid fa-sliders"></i>
                                            <span>{{ $isAr ? 'تخصيص' : 'Customize' }}</span>
                                        </button>
                                    </div>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 dark:divide-[#15456E]/60">
                    @foreach($categorizedModules as $domainKey => $domainMeta)
                        <!-- Domain Section Header Row (Pinned Start Label during horizontal scroll) -->
                        <tr class="domain-row domain-{{ $domainKey }} bg-slate-100/90 dark:bg-[#031827] border-y border-slate-200 dark:border-[#15456E]" data-domain="{{ $domainKey }}">
                            <td colspan="{{ count($roles) + 1 }}" class="px-5 py-2.5">
                                <div class="sticky start-5 inline-flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-md bg-[#0A4F78] text-white flex items-center justify-center text-xs shrink-0">
                                        <i class="fa-solid {{ $domainMeta['icon'] }}"></i>
                                    </div>
                                    <span class="font-extrabold text-xs text-slate-800 dark:text-slate-100 uppercase tracking-wide">
                                        {{ $isAr ? $domainMeta['label']['ar'] : $domainMeta['label']['en'] }}
                                    </span>
                                    <span class="text-[11px] font-normal text-slate-500 dark:text-slate-400">
                                        ({{ count($domainMeta['modules']) }} {{ $isAr ? 'أقسام وظيفية' : 'sections' }})
                                    </span>
                                </div>
                            </td>
                        </tr>

                        <!-- Modules in Domain -->
                        @foreach($domainMeta['modules'] as $modKey => $modMeta)
                            @php
                                $searchHaystack = strtolower(($modMeta['name_ar'] ?? '') . ' ' . ($modMeta['name_en'] ?? '') . ' admin.' . $modKey . ' ' . ($modMeta['desc_ar'] ?? '') . ' ' . ($modMeta['desc_en'] ?? ''));
                            @endphp
                            <tr class="module-row domain-{{ $domainKey }} hover:bg-slate-50/70 dark:hover:bg-[#031827]/50 transition-colors"
                                data-domain="{{ $domainKey }}"
                                data-search="{{ $searchHaystack }}">
                                <!-- Module Name & Key (Sticky Start) -->
                                <td class="px-5 py-3 sticky start-0 z-10 bg-white dark:bg-[#062B49] bz-matrix-sticky-col min-w-[250px] max-w-[290px]">
                                    <div class="flex items-start gap-2">
                                        <div class="mt-0.5 text-slate-400 shrink-0">
                                            <i class="fa-solid fa-chevron-right rtl:rotate-180 text-[10px]"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs text-slate-900 dark:text-white leading-snug">
                                                {{ $isAr ? $modMeta['name_ar'] : $modMeta['name_en'] }}
                                            </div>
                                            <div class="text-[10px] text-slate-400 font-mono">
                                                admin.{{ $modKey }}
                                            </div>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 mb-0 leading-snug line-clamp-1"
                                               title="{{ $isAr ? $modMeta['desc_ar'] : $modMeta['desc_en'] }}">
                                                {{ $isAr ? $modMeta['desc_ar'] : $modMeta['desc_en'] }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Role Matrix Cells -->
                                @foreach($roles as $role)
                                    @php
                                        $roleInfo = $matrixData[$role->id] ?? null;
                                        $isWildcard = !empty($roleInfo['is_wildcard']);
                                        $modPerms = $roleInfo['matrix'][$modKey] ?? [];
                                        $allGranted = !empty($modPerms['view']) && !empty($modPerms['create']) && !empty($modPerms['edit']) && !empty($modPerms['delete']);
                                        $noneGranted = empty($modPerms['view']) && empty($modPerms['create']) && empty($modPerms['edit']) && empty($modPerms['delete']);
                                    @endphp

                                    <td data-role-col="{{ $role->id }}" class="px-3 py-3 text-center border-s border-slate-200/60 dark:border-[#15456E]/60 align-middle">
                                        @if($isWildcard)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 dark:bg-amber-950/80 dark:text-amber-300 border border-amber-200 dark:border-amber-800 whitespace-nowrap" title="{{ $isAr ? 'صلاحية شاملة غير مقيدة لكافة وظائف النظام' : 'Unrestricted Wildcard Authority' }}">
                                                <i class="fa-solid fa-crown text-[9px] text-amber-500"></i>
                                                {{ $isAr ? 'شامل (*)' : 'Wildcard (*)' }}
                                            </span>
                                        @elseif($allGranted)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 whitespace-nowrap">
                                                <i class="fa-solid fa-circle-check text-[9px]"></i>
                                                {{ $isAr ? 'وصول كامل (CRUD)' : 'Full (CRUD)' }}
                                            </span>
                                        @elseif($noneGranted)
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-400 dark:bg-[#031827] dark:text-slate-600 text-xs" title="{{ $isAr ? 'محجوب تماماً' : 'No Access' }}">
                                                <i class="fa-solid fa-minus"></i>
                                            </span>
                                        @else
                                            <div class="inline-flex items-center gap-1 bg-slate-50 dark:bg-[#031827] p-1 rounded-lg border border-slate-200/80 dark:border-[#15456E]">
                                                @foreach(['view' => 'V', 'create' => 'C', 'edit' => 'E', 'delete' => 'D'] as $act => $badgeLabel)
                                                    @php $allowed = !empty($modPerms[$act]); @endphp
                                                    <span class="w-5 h-5 rounded flex items-center justify-center text-[10px] font-black {{ $allowed ? 'bg-emerald-600 text-white dark:bg-emerald-500' : 'bg-slate-200 text-slate-400 dark:bg-slate-800 dark:text-slate-600' }}" 
                                                          title="{{ ucfirst($act) }}: {{ $allowed ? 'Granted' : 'Denied' }}">
                                                        {{ $badgeLabel }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    </div>

    <!-- 5. Quick Role Configuration Modal (Fully Responsive Sheet on Mobile) -->
    <div id="quick-matrix-modal" data-bz-modal class="fixed inset-0 z-[100000] overflow-y-auto bg-slate-950/70 p-2 sm:p-4 hidden backdrop-blur-sm" onclick="if(event.target === this) closeQuickMatrixModal()">
        <div class="min-h-full flex items-center justify-center p-0" onclick="if(event.target === this) closeQuickMatrixModal()">
            <div class="card max-w-2xl w-full p-0 shadow-2xl relative flex flex-col max-h-[92vh] border border-slate-200 dark:border-[#15456E] rounded-2xl overflow-hidden bg-white dark:bg-[#062B49] transition-colors">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#15456E] px-4 sm:px-6 py-3.5 flex-shrink-0 bg-slate-50/70 dark:bg-[#031827]/70">
                    <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white flex items-center gap-2.5 m-0 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/70 text-[#0A4F78] dark:text-sky-300 flex items-center justify-center border border-sky-100 dark:border-sky-900 flex-shrink-0">
                            <i class="fa-solid fa-sliders text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block truncate">{{ $isAr ? 'تخصيص صلاحيات الدور السريع' : 'Customize Role Permissions' }}</span>
                            <p class="text-[11px] font-normal text-slate-500 dark:text-slate-400 m-0 truncate" id="modalRoleSubtitle">
                                Role Name
                            </p>
                        </div>
                    </h3>
                    <button type="button" onclick="closeQuickMatrixModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-[#031827] transition-colors cursor-pointer shrink-0">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.roles.matrix.update') }}" class="flex flex-col flex-1 min-h-0 overflow-hidden m-0 p-0" id="quickMatrixForm">
                    @csrf
                    <input type="hidden" name="role_id" id="modalRoleId" value="">

                    <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-4 space-y-4">
                        <!-- Quick Templates Bar -->
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#031827]/70 border border-slate-200/80 dark:border-[#15456E]">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300 block mb-2">
                                <i class="fa-solid fa-wand-magic-sparkles text-amber-500 mr-1 ml-1"></i>
                                {{ $isAr ? 'تطبيق قالب صلاحيات جاهز بضغطة واحدة:' : 'Apply Preset Role Template:' }}
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                @foreach($templates as $tmplKey => $tmpl)
                                    <button type="button" onclick="applyTemplateToModal('{{ $tmplKey }}')" class="p-2.5 rounded-lg text-start border border-slate-200 dark:border-[#15456E] hover:border-[#0A4F78] hover:bg-sky-50 dark:hover:bg-[#062B49] transition-all cursor-pointer">
                                        <span class="font-bold text-xs text-slate-900 dark:text-white block">{{ $isAr ? $tmpl['name_ar'] : $tmpl['name'] }}</span>
                                        <span class="text-[10px] text-slate-400 line-clamp-1">{{ $tmpl['description'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Wildcard Checkbox -->
                        <div class="p-3 rounded-xl bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/50 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-bold text-xs text-amber-900 dark:text-amber-200 block">
                                    {{ $isAr ? 'صلاحيات المدير العام الشاملة (*)' : 'Grant Super Admin Wildcard (*)' }}
                                </span>
                                <span class="text-[11px] text-amber-700 dark:text-amber-400 block leading-snug">
                                    {{ $isAr ? 'يمنح هذا الدور وصولاً غير مقيد لكافة وظائف وشاشات النظام.' : 'Grants full, unrestricted access to every past, present, and future module.' }}
                                </span>
                            </div>
                            <input type="checkbox" name="is_wildcard" id="modalWildcardCheckbox" value="1" class="form-check-input shrink-0">
                        </div>

                        <!-- Quick Bulk Actions -->
                        <div class="flex items-center justify-between flex-wrap gap-2 text-xs">
                            <span class="font-bold text-slate-600 dark:text-slate-400">{{ $isAr ? 'تحديد جماعي للصلاحيات:' : 'Bulk Selection:' }}</span>
                            <div class="flex gap-2">
                                <button type="button" onclick="document.querySelectorAll('.modal-perm-cb').forEach(cb => cb.checked = true)" class="text-[#0A4F78] dark:text-sky-400 font-bold hover:underline cursor-pointer">
                                    {{ $isAr ? 'تحديد الكل' : 'Select All' }}
                                </button>
                                <span>•</span>
                                <button type="button" onclick="document.querySelectorAll('.modal-perm-cb').forEach(cb => cb.checked = false)" class="text-rose-600 font-bold hover:underline cursor-pointer">
                                    {{ $isAr ? 'إلغاء الكل' : 'Deselect All' }}
                                </button>
                            </div>
                        </div>

                        <!-- Categorized Modules Checkbox Grid -->
                        <div class="space-y-3.5">
                            @foreach($categorizedModules as $dKey => $dMeta)
                                <div class="border border-slate-200 dark:border-[#15456E] rounded-xl overflow-hidden">
                                    <div class="bg-slate-50 dark:bg-[#031827] px-3.5 py-2 flex items-center justify-between gap-2 border-b border-slate-200 dark:border-[#15456E]">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <i class="fa-solid {{ $dMeta['icon'] }} text-[#0A4F78] dark:text-sky-400 text-xs shrink-0"></i>
                                            <span class="font-bold text-xs text-slate-900 dark:text-white truncate">{{ $isAr ? $dMeta['label']['ar'] : $dMeta['label']['en'] }}</span>
                                        </div>
                                        <button type="button" onclick="toggleDomainCheckboxes('{{ $dKey }}')" class="text-[11px] text-[#0A4F78] dark:text-sky-400 font-semibold hover:underline cursor-pointer shrink-0">
                                            {{ $isAr ? 'تحديد المجال' : 'Toggle Domain' }}
                                        </button>
                                    </div>

                                    <div class="p-3 divide-y divide-slate-100 dark:divide-[#15456E]/40 text-xs">
                                        @foreach($dMeta['modules'] as $mKey => $mMeta)
                                            <div class="py-2.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                <div class="min-w-0">
                                                    <span class="font-bold text-slate-800 dark:text-slate-200 block">{{ $isAr ? $mMeta['name_ar'] : $mMeta['name_en'] }}</span>
                                                    <span class="text-[10px] text-slate-400 font-mono">admin.{{ $mKey }}</span>
                                                </div>
                                                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 shrink-0">
                                                    @foreach(['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete'] as $actKey => $actLabel)
                                                        <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                                                            <input type="checkbox" name="permissions[{{ $mKey }}][{{ $actKey }}]" value="1" class="form-check-input modal-perm-cb domain-cb-{{ $dKey }} cb-{{ $mKey }}-{{ $actKey }}">
                                                            <span>{{ $actLabel }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="px-4 sm:px-6 py-3.5 bg-slate-50/90 dark:bg-[#031827]/80 border-t border-slate-100 dark:border-[#15456E] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 flex-shrink-0">
                        <button type="button" onclick="closeQuickMatrixModal()" class="btn btn-secondary text-xs px-4 py-2.5 sm:py-2 justify-center cursor-pointer">
                            {{ $isAr ? 'إلغاء' : 'Cancel' }}
                        </button>
                        <button type="submit" class="btn btn-primary font-bold text-xs px-5 py-2.5 sm:py-2 shadow-sm bg-[#0A4F78] hover:bg-[#062B49] text-white justify-center cursor-pointer">
                            <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i>
                            {{ $isAr ? 'حفظ واعتماد الصلاحيات' : 'Save & Apply Permissions' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const MATRIX_DATA = @json($matrixData);
        const TEMPLATES = @json($templates);
        const ROLES_META = @json($rolesJsPayload);
        const MATRIX_IS_AR = @json($isAr);

        let activeDomainKey = 'all';
        let activeMobileRoleId = ROLES_META.length ? ROLES_META[0].id : null;

        function buildPermissionBadgeHtml(roleId, modKey) {
            const roleInfo = MATRIX_DATA[roleId] || {};
            if (roleInfo.is_wildcard) {
                return `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 dark:bg-amber-950/80 dark:text-amber-300 border border-amber-200 dark:border-amber-800 whitespace-nowrap">
                    <i class="fa-solid fa-crown text-[9px] text-amber-500"></i>
                    ${MATRIX_IS_AR ? 'شامل (*)' : 'Wildcard (*)'}
                </span>`;
            }

            const modPerms = (roleInfo.matrix && roleInfo.matrix[modKey]) ? roleInfo.matrix[modKey] : {};
            const allGranted = !!(modPerms.view && modPerms.create && modPerms.edit && modPerms.delete);
            const noneGranted = !modPerms.view && !modPerms.create && !modPerms.edit && !modPerms.delete;

            if (allGranted) {
                return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 whitespace-nowrap">
                    <i class="fa-solid fa-circle-check text-[9px]"></i>
                    ${MATRIX_IS_AR ? 'وصول كامل' : 'Full CRUD'}
                </span>`;
            }

            if (noneGranted) {
                return `<span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-500 ring-1 ring-slate-200 dark:bg-[#031827] dark:text-slate-400 dark:ring-[#15456E] text-xs" title="${MATRIX_IS_AR ? 'محجوب تماماً' : 'No Access'}">
                    <i class="fa-solid fa-minus"></i>
                </span>`;
            }

            const defs = [['view', 'V'], ['create', 'C'], ['edit', 'E'], ['delete', 'D']];
            const pills = defs.map(([act, lbl]) => {
                const ok = !!modPerms[act];
                return `<span class="w-5 h-5 rounded flex items-center justify-center text-[10px] font-black ${ok ? 'bg-emerald-600 text-white dark:bg-emerald-500' : 'bg-slate-200 text-slate-400 dark:bg-slate-800 dark:text-slate-600'}">${lbl}</span>`;
            }).join('');

            return `<div class="inline-flex items-center gap-1 bg-slate-50 dark:bg-[#031827] p-1 rounded-lg border border-slate-200/80 dark:border-[#15456E]">${pills}</div>`;
        }

        function selectMobileRole(roleId) {
            activeMobileRoleId = roleId;
            const role = ROLES_META.find(r => r.id === roleId);
            if (!role) return;

            document.querySelectorAll('.mobile-role-pill').forEach(btn => {
                const isSelected = parseInt(btn.dataset.roleId, 10) === roleId;
                btn.classList.toggle('bg-[#0A4F78]', isSelected);
                btn.classList.toggle('text-white', isSelected);
                btn.classList.toggle('border-[#0A4F78]', isSelected);
                btn.classList.toggle('shadow-sm', isSelected);

                btn.classList.toggle('bg-slate-50', !isSelected);
                btn.classList.toggle('dark:bg-[#031827]', !isSelected);
                btn.classList.toggle('text-slate-700', !isSelected);
                btn.classList.toggle('dark:text-slate-200', !isSelected);
                btn.classList.toggle('border-slate-200', !isSelected);
                btn.classList.toggle('dark:border-[#15456E]', !isSelected);

                const pct = btn.querySelector('.mobile-role-pct');
                if (pct) {
                    pct.classList.toggle('bg-white/20', isSelected);
                    pct.classList.toggle('text-white', isSelected);
                    pct.classList.toggle('bg-sky-100', !isSelected);
                    pct.classList.toggle('dark:bg-sky-500/20', !isSelected);
                    pct.classList.toggle('text-sky-800', !isSelected);
                    pct.classList.toggle('dark:text-sky-300', !isSelected);
                }
            });

            const roleSelect = document.getElementById('mobileRoleSelect');
            if (roleSelect && String(roleSelect.value) !== String(roleId)) {
                roleSelect.value = String(roleId);
            }

            const nameEl = document.getElementById('mobileActiveRoleName');
            const crownEl = document.getElementById('mobileActiveRoleCrown');
            const staffEl = document.getElementById('mobileActiveRoleStaff');
            const covEl = document.getElementById('mobileActiveRoleCoverage');
            const barEl = document.getElementById('mobileActiveRoleBar');
            const editBtn = document.getElementById('mobileActiveRoleEditBtn');
            const customBtn = document.getElementById('mobileActiveRoleCustomizeBtn');

            if (nameEl) nameEl.textContent = role.name;
            if (crownEl) crownEl.classList.toggle('hidden', !role.is_super);
            if (staffEl) staffEl.textContent = role.users_count + ' ' + (MATRIX_IS_AR ? 'موظف' : 'staff');
            if (covEl) covEl.textContent = (MATRIX_IS_AR ? 'تغطية الصلاحيات: ' : 'Coverage: ') + role.coverage_pct + '%';
            if (barEl) barEl.style.width = role.coverage_pct + '%';
            if (editBtn) editBtn.href = role.edit_url;
            if (customBtn) customBtn.onclick = () => openQuickMatrixModal(role.id, role.name);

            document.querySelectorAll('.mobile-mod-perm-slot').forEach(slot => {
                slot.innerHTML = buildPermissionBadgeHtml(roleId, slot.dataset.modKey);
            });
        }

        function stepMobileRole(delta) {
            if (!ROLES_META.length) return;
            const curIdx = Math.max(0, ROLES_META.findIndex(r => r.id === activeMobileRoleId));
            const nextIdx = (curIdx + delta + ROLES_META.length) % ROLES_META.length;
            selectMobileRole(ROLES_META[nextIdx].id);
        }

        function scrollDesktopMatrix(delta) {
            const wrap = document.getElementById('matrixTableScrollWrap');
            if (!wrap) return;
            const dir = document.documentElement.dir === 'rtl' ? -1 : 1;
            wrap.scrollBy({ left: delta * dir, behavior: 'smooth' });
        }

        function filterMatrixDomain(domainKey) {
            activeDomainKey = domainKey;

            const domSelect = document.getElementById('mobileDomainSelect');
            if (domSelect && domSelect.value !== domainKey) {
                domSelect.value = domainKey;
            }

            document.querySelectorAll('.domain-filter-pill').forEach(btn => {
                btn.classList.remove('bg-[#0A4F78]', 'text-white', 'shadow-xs');
                btn.classList.add('bg-white', 'dark:bg-[#062B49]', 'text-slate-700', 'dark:text-slate-300');
            });

            const activeBtn = document.getElementById('domain-pill-' + domainKey);
            if (activeBtn) {
                activeBtn.classList.remove('bg-white', 'dark:bg-[#062B49]', 'text-slate-700', 'dark:text-slate-300');
                activeBtn.classList.add('bg-[#0A4F78]', 'text-white', 'shadow-xs');
            }

            applyMatrixFilters();
        }

        function applyMatrixFilters() {
            const q = (document.getElementById('matrixModuleSearch')?.value || '').trim().toLowerCase();

            // 1. Desktop Table Rows
            const visibleDesktopDomains = new Set();
            document.querySelectorAll('#matrixTable tbody tr.module-row').forEach(row => {
                const dom = row.dataset.domain;
                const hay = row.dataset.search || '';
                const show = (activeDomainKey === 'all' || dom === activeDomainKey) && (q === '' || hay.includes(q));
                row.classList.toggle('hidden', !show);
                if (show) visibleDesktopDomains.add(dom);
            });
            document.querySelectorAll('#matrixTable tbody tr.domain-row').forEach(row => {
                row.classList.toggle('hidden', !visibleDesktopDomains.has(row.dataset.domain));
            });

            // 2. Mobile Domain & Module Cards
            let totalMobileVisible = 0;
            document.querySelectorAll('.mobile-domain-group').forEach(group => {
                const dom = group.dataset.domain;
                let visibleInGroup = 0;
                group.querySelectorAll('.mobile-module-card').forEach(card => {
                    const hay = card.dataset.search || '';
                    const show = (activeDomainKey === 'all' || dom === activeDomainKey) && (q === '' || hay.includes(q));
                    card.classList.toggle('hidden', !show);
                    if (show) {
                        visibleInGroup++;
                        totalMobileVisible++;
                    }
                });
                group.classList.toggle('hidden', visibleInGroup === 0);
            });

            const emptyEl = document.getElementById('mobileEmptySearch');
            if (emptyEl) emptyEl.classList.toggle('hidden', totalMobileVisible > 0);
        }

        function filterDesktopRoleColumn(roleId) {
            document.querySelectorAll('#matrixTable [data-role-col]').forEach(cell => {
                const show = roleId === 'all' || String(cell.dataset.roleCol) === String(roleId);
                cell.classList.toggle('hidden', !show);
            });
        }

        function openQuickMatrixModal(roleId, roleName) {
            document.getElementById('modalRoleId').value = roleId;
            document.getElementById('modalRoleSubtitle').textContent = roleName + ' (ID #' + roleId + ')';

            document.querySelectorAll('.modal-perm-cb').forEach(cb => cb.checked = false);
            const wildcardCb = document.getElementById('modalWildcardCheckbox');
            if (wildcardCb) wildcardCb.checked = false;

            const roleInfo = MATRIX_DATA[roleId];
            if (roleInfo) {
                if (roleInfo.is_wildcard) {
                    if (wildcardCb) wildcardCb.checked = true;
                    document.querySelectorAll('.modal-perm-cb').forEach(cb => cb.checked = true);
                } else if (roleInfo.matrix) {
                    for (const modKey in roleInfo.matrix) {
                        for (const actKey in roleInfo.matrix[modKey]) {
                            if (roleInfo.matrix[modKey][actKey]) {
                                const targetCb = document.querySelector('.cb-' + modKey + '-' + actKey);
                                if (targetCb) targetCb.checked = true;
                            }
                        }
                    }
                }
            }

            const m = document.getElementById('quick-matrix-modal');
            if (m) {
                m.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeQuickMatrixModal() {
            const m = document.getElementById('quick-matrix-modal');
            if (m) {
                m.classList.add('hidden');
                document.body.style.overflow = '';
            }
        }

        function toggleDomainCheckboxes(domainKey) {
            const cbs = document.querySelectorAll('.domain-cb-' + domainKey);
            const allChecked = Array.from(cbs).every(cb => cb.checked);
            cbs.forEach(cb => cb.checked = !allChecked);
        }

        function applyTemplateToModal(templateKey) {
            const tmpl = TEMPLATES[templateKey];
            if (!tmpl || !tmpl.permissions) return;

            document.querySelectorAll('.modal-perm-cb').forEach(cb => cb.checked = false);
            const wildcardCb = document.getElementById('modalWildcardCheckbox');

            const isWildcard = (Array.isArray(tmpl.permissions) && tmpl.permissions.includes('*')) ||
                               tmpl.permissions === '*' ||
                               (typeof tmpl.permissions === 'object' && tmpl.permissions !== null && tmpl.permissions['*']);

            if (isWildcard) {
                if (wildcardCb) wildcardCb.checked = true;
                document.querySelectorAll('.modal-perm-cb').forEach(cb => cb.checked = true);
                return;
            }

            if (wildcardCb) wildcardCb.checked = false;

            if (Array.isArray(tmpl.permissions)) {
                tmpl.permissions.forEach(p => {
                    if (typeof p === 'string' && p.includes('.')) {
                        const parts = p.split('.');
                        const m = parts[0];
                        const a = parts[1];
                        if (a === '*') {
                            document.querySelectorAll('[class*="cb-' + m + '-"]').forEach(cb => cb.checked = true);
                        } else {
                            const target = document.querySelector('.cb-' + m + '-' + a);
                            if (target) target.checked = true;
                        }
                    } else if (typeof p === 'string') {
                        document.querySelectorAll('[class*="cb-' + p + '-"]').forEach(cb => cb.checked = true);
                    }
                });
                return;
            }

            if (typeof tmpl.permissions === 'object' && tmpl.permissions !== null) {
                for (const modKey in tmpl.permissions) {
                    const actions = tmpl.permissions[modKey];
                    if (actions && typeof actions === 'object') {
                        for (const actKey in actions) {
                            if (actions[actKey]) {
                                const targetCb = document.querySelector('.cb-' + modKey + '-' + actKey);
                                if (targetCb) targetCb.checked = true;
                            }
                        }
                    } else if (actions === true) {
                        document.querySelectorAll('[class*="cb-' + modKey + '-"]').forEach(cb => cb.checked = true);
                    }
                }
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeQuickMatrixModal();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            if (activeMobileRoleId !== null) {
                selectMobileRole(activeMobileRoleId);
            }
        });
    </script>
    @endpush
</x-layouts.admin>
