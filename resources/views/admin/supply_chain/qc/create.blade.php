@php
    $isAr = app()->getLocale() === 'ar';

    $defaultRows = [
        ['parameter_name' => 'Assay / Potency', 'test_method' => 'HPLC', 'specification' => '>= 99.0%', 'result_value' => '', 'status' => 'pass'],
        ['parameter_name' => 'Identity Confirmation', 'test_method' => 'FTIR / NMR', 'specification' => 'Conforms to Reference Standard', 'result_value' => '', 'status' => 'pass'],
        ['parameter_name' => 'Heavy Metals (Pb, As, Cd, Hg)', 'test_method' => 'ICP-MS', 'specification' => '< 10 ppm total', 'result_value' => '', 'status' => 'pass'],
        ['parameter_name' => 'Microbial Total Count (TAMC)', 'test_method' => 'USP <61>', 'specification' => '< 1000 CFU/g', 'result_value' => '', 'status' => 'pass'],
        ['parameter_name' => 'Loss on Drying', 'test_method' => 'Gravimetric', 'specification' => '<= 1.0%', 'result_value' => '', 'status' => 'pass'],
    ];

    $rows = old('parameters', $defaultRows);
    if (! is_array($rows) || $rows === []) {
        $rows = $defaultRows;
    }
    $rows = array_values($rows);

    $uoms = ['g', 'mg', 'kg', 'ml', 'L', 'unit'];
    $currentUom = old('sample_uom', 'g');
@endphp

<x-layouts.admin
    :pageTitle="__('qc.new_inspection')"
    :pageSubtitle="__('qc.create_subtitle')"
    :breadcrumbs="[__('qc.title') => route('admin.qc.index'), __('qc.new_inspection') => '#']"
>
    <x-slot name="actions">
        <a href="{{ route('admin.batches.index', ['status' => 'quarantine']) }}" class="btn btn-secondary font-bold text-xs shadow-sm inline-flex items-center gap-1.5 px-3 py-2">
            <i class="fa-solid fa-shield-halved text-purple-500"></i>
            <span>{{ __('qc.quarantine_batches') }}</span>
        </a>
        <a href="{{ route('admin.qc.index') }}" class="btn btn-secondary font-bold text-xs shadow-sm inline-flex items-center gap-1.5 px-3 py-2">
            <i class="fa-solid fa-arrow-left rtl:rotate-180"></i>
            <span>{{ __('qc.back_to_list') }}</span>
        </a>
    </x-slot>

    <style>
        .qc-invalid { border-color: #f43f5e !important; box-shadow: 0 0 0 1px rgba(244, 63, 94, .35) !important; }
        .qc-error-text { display: block; margin-top: 4px; color: #e11d48; font-size: 11px; font-weight: 700; }
        .qc-param-table td { vertical-align: top; }
        @media (max-width: 767px) {
            .qc-param-table thead { display: none; }
            .qc-param-table tbody { display: block; }
            .qc-param-table tr.qc-param-row { display: block; border: 1px solid rgba(148, 163, 184, .3); border-radius: .75rem; padding: .6rem .7rem; margin-bottom: .6rem; background: rgba(148, 163, 184, .04); }
            .qc-param-table tr.qc-param-row td { display: block; width: 100%; padding: .25rem 0; border: 0; }
            .qc-param-table tr.qc-param-row td[data-label]::before { content: attr(data-label); display: block; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: #94a3b8; margin-bottom: 2px; }
            .qc-param-table tr.qc-param-row td.qc-param-actions { text-align: {{ $isAr ? 'left' : 'right' }}; }
        }
    </style>

    <div class="max-w-5xl mx-auto">
        @if ($errors->any())
            <div id="qcErrorSummary" class="card p-4 mb-5 border border-rose-200 dark:border-rose-900/50 bg-rose-50/70 dark:bg-rose-950/20">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-bold text-rose-700 dark:text-rose-300">
                            {{ __('qc.errors.summary_title', ['count' => $errors->count()]) }}
                        </p>
                        <ul class="mt-1 space-y-1 text-xs text-rose-700 dark:text-rose-200 list-disc {{ $isAr ? 'pr-5' : 'pl-5' }}">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-[11px] text-rose-600 dark:text-rose-300 font-semibold">{{ __('qc.errors.summary_hint') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.qc.store') }}" enctype="multipart/form-data" class="space-y-6" id="qcInspectionForm">
            @csrf

            <!-- Header & Batch Selection -->
            <div class="card p-6 border border-gray-100 dark:border-gray-800 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-slate-800 dark:text-white flex items-center gap-2 border-b border-gray-100 dark:border-gray-800 pb-3">
                    <i class="fa-solid fa-microscope text-purple-600"></i>
                    {{ __('qc.section_identification') }}
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="qcBatch" class="form-label font-bold text-xs">{{ __('qc.batch') }} <span class="text-rose-500">*</span></label>
                        <select name="raw_material_batch_id" id="qcBatch" required class="form-select text-sm font-mono @error('raw_material_batch_id') qc-invalid @enderror">
                            <option value="">{{ __('qc.select_batch') }}</option>
                            @foreach ($batches ?? $pendingBatches ?? collect() as $b)
                                <option value="{{ $b->id }}" {{ (string) old('raw_material_batch_id', request('batch_id')) === (string) $b->id ? 'selected' : '' }}>
                                    {{ $b->batch_number }} — {{ $b->rawMaterial?->name }} (Lot: {{ $b->supplier_lot }})
                                </option>
                            @endforeach
                        </select>
                        @error('raw_material_batch_id') <span class="qc-error-text">{{ $message }}</span> @enderror
                        @if (($batches ?? collect())->isEmpty())
                            <span class="block mt-1 text-[11px] text-amber-600 font-semibold">{{ __('qc.no_quarantine_batches') }}</span>
                        @endif
                    </div>

                    <div>
                        <label for="qcDate" class="form-label font-bold text-xs">{{ __('qc.inspection_date') }} <span class="text-rose-500">*</span></label>
                        <input type="date" name="inspection_date" id="qcDate" value="{{ old('inspection_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="form-control text-sm @error('inspection_date') qc-invalid @enderror">
                        @error('inspection_date') <span class="qc-error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="qcVerdict" class="form-label font-bold text-xs">{{ __('qc.verdict') }} <span class="text-rose-500">*</span></label>
                        <select name="verdict" id="qcVerdict" required class="form-select text-sm font-bold @error('verdict') qc-invalid @enderror">
                            @foreach (\App\Enums\QcVerdict::cases() as $v)
                                <option value="{{ $v->value }}" {{ old('verdict', \App\Enums\QcVerdict::Passed->value) === $v->value ? 'selected' : '' }}>
                                    {{ $v->label(app()->getLocale()) }}
                                </option>
                            @endforeach
                        </select>
                        @error('verdict') <span class="qc-error-text">{{ $message }}</span> @enderror
                        <span class="block mt-1 text-[11px] text-gray-500">{{ __('qc.verdict_auto_hint') }}</span>
                    </div>

                    <div>
                        <label for="qcSampleSize" class="form-label font-bold text-xs">{{ __('qc.sample_size') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.0001" min="0.0001" name="sample_size" id="qcSampleSize" value="{{ old('sample_size') }}" required class="form-control text-sm font-mono @error('sample_size') qc-invalid @enderror" placeholder="0.0000">
                        @error('sample_size') <span class="qc-error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="qcSampleUom" class="form-label font-bold text-xs">{{ __('qc.sample_uom') }} <span class="text-rose-500">*</span></label>
                        <select name="sample_uom" id="qcSampleUom" required class="form-select text-sm font-mono @error('sample_uom') qc-invalid @enderror">
                            @foreach ($uoms as $uom)
                                <option value="{{ $uom }}" {{ $currentUom === $uom ? 'selected' : '' }}>{{ $uom }}</option>
                            @endforeach
                        </select>
                        @error('sample_uom') <span class="qc-error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-end">
                        <div class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-slate-800/40 px-3 py-2">
                            <span class="block text-[10px] font-bold uppercase tracking-wide text-gray-500">{{ __('qc.pass_summary') }}</span>
                            <span id="qcPassChip" class="text-sm font-black text-slate-800 dark:text-white font-mono">—</span>
                        </div>
                    </div>
                </div>

                <!-- Conditional pass waiver (only for conditional_pass) -->
                <div id="qcWaiverBox" class="border border-amber-200 dark:border-amber-900/50 rounded-xl p-4 bg-amber-50/60 dark:bg-amber-950/20" style="display: none;">
                    <p class="text-xs font-bold text-amber-800 dark:text-amber-200 mb-2">
                        <i class="fa-solid fa-file-signature mr-1 ml-1"></i> {{ __('qc.waiver_title') }}
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label for="qcWaiverReason" class="form-label font-bold text-xs">{{ __('qc.waiver_reason') }} <span class="text-rose-500">*</span></label>
                            <input type="text" name="waiver_reason" id="qcWaiverReason" value="{{ old('waiver_reason') }}" class="form-control text-sm @error('waiver_reason') qc-invalid @enderror">
                            @error('waiver_reason') <span class="qc-error-text">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="qcWaiverExpiry" class="form-label font-bold text-xs">{{ __('qc.waiver_expiry') }} <span class="text-rose-500">*</span></label>
                            <input type="date" name="waiver_expires_at" id="qcWaiverExpiry" value="{{ old('waiver_expires_at') }}" class="form-control text-sm @error('waiver_expires_at') qc-invalid @enderror">
                            @error('waiver_expires_at') <span class="qc-error-text">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- COA Document Upload (PDF only, optional here) -->
                <div class="border border-dashed border-gray-300 dark:border-gray-700 rounded-xl p-4 bg-gray-50/50 dark:bg-slate-800/40">
                    <label class="form-label font-bold text-xs text-slate-800 dark:text-white block mb-1">
                        <i class="fa-solid fa-file-pdf text-rose-500 mr-1.5 ml-1.5"></i>
                        {{ __('qc.coa_document') }}
                    </label>
                    <input type="file" name="coa_file" accept="application/pdf,.pdf" class="form-control text-xs @error('coa_file') qc-invalid @enderror">
                    @error('coa_file') <span class="qc-error-text">{{ $message }}</span> @enderror
                    <span class="text-[11px] text-gray-500 block mt-1">{{ __('qc.coa_hint') }}</span>
                </div>
            </div>

            <!-- Parameters Grid -->
            <div class="card p-6 border border-gray-100 dark:border-gray-800 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-slate-800 dark:text-white flex items-center justify-between flex-wrap gap-2 border-b border-gray-100 dark:border-gray-800 pb-3">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-sky-600"></i>
                        {{ __('qc.section_parameters') }}
                    </span>
                    <span class="text-xs text-gray-500 font-mono">{{ __('qc.parameters_standard_note') }}</span>
                </h3>

                @error('parameters')
                    <span class="qc-error-text">{{ $message }}</span>
                @enderror

                <div class="table-responsive">
                    <table class="table text-xs qc-param-table">
                        <thead>
                            <tr>
                                <th style="width: 24%;">{{ __('qc.parameter_name') }}</th>
                                <th style="width: 15%;">{{ __('qc.test_method') }}</th>
                                <th style="width: 24%;">{{ __('qc.specification') }}</th>
                                <th style="width: 20%;">{{ __('qc.observed_result') }}</th>
                                <th style="width: 12%; text-align: center;">{{ __('qc.status') }}</th>
                                <th style="width: 5%;"></th>
                            </tr>
                        </thead>
                        <tbody id="qcParamBody">
                            @foreach ($rows as $index => $row)
                                <tr class="qc-param-row">
                                    <td data-label="{{ __('qc.parameter_name') }}">
                                        <input type="text" name="parameters[{{ $index }}][parameter_name]" value="{{ $row['parameter_name'] ?? '' }}" required class="form-control text-xs font-bold @error("parameters.$index.parameter_name") qc-invalid @enderror">
                                        @error("parameters.$index.parameter_name") <span class="qc-error-text">{{ $message }}</span> @enderror
                                    </td>
                                    <td data-label="{{ __('qc.test_method') }}">
                                        <input type="text" name="parameters[{{ $index }}][test_method]" value="{{ $row['test_method'] ?? '' }}" class="form-control text-xs font-mono @error("parameters.$index.test_method") qc-invalid @enderror">
                                        @error("parameters.$index.test_method") <span class="qc-error-text">{{ $message }}</span> @enderror
                                    </td>
                                    <td data-label="{{ __('qc.specification') }}">
                                        <input type="text" name="parameters[{{ $index }}][specification]" value="{{ $row['specification'] ?? '' }}" required class="form-control text-xs font-mono @error("parameters.$index.specification") qc-invalid @enderror">
                                        @error("parameters.$index.specification") <span class="qc-error-text">{{ $message }}</span> @enderror
                                    </td>
                                    <td data-label="{{ __('qc.observed_result') }}">
                                        <input type="text" name="parameters[{{ $index }}][result_value]" value="{{ $row['result_value'] ?? '' }}" required class="form-control text-xs font-mono font-bold @error("parameters.$index.result_value") qc-invalid @enderror">
                                        @error("parameters.$index.result_value") <span class="qc-error-text">{{ $message }}</span> @enderror
                                    </td>
                                    <td data-label="{{ __('qc.status') }}" style="text-align: center;">
                                        <select name="parameters[{{ $index }}][status]" class="form-select text-xs font-bold text-center qc-param-status @error("parameters.$index.status") qc-invalid @enderror">
                                            <option value="pass" {{ ($row['status'] ?? 'pass') === 'pass' ? 'selected' : '' }}>PASS</option>
                                            <option value="fail" {{ ($row['status'] ?? '') === 'fail' ? 'selected' : '' }}>FAIL</option>
                                        </select>
                                        @error("parameters.$index.status") <span class="qc-error-text">{{ $message }}</span> @enderror
                                    </td>
                                    <td class="qc-param-actions" style="text-align: center;">
                                        <button type="button" class="btn btn-ghost btn-sm text-rose-500" onclick="qcRemoveParamRow(this)" title="{{ __('qc.remove_parameter') }}">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between flex-wrap gap-2">
                    <button type="button" class="btn btn-secondary btn-sm font-bold" onclick="qcAddParamRow()">
                        <i class="fa-solid fa-plus mr-1 ml-1"></i> {{ __('qc.add_parameter') }}
                    </button>
                    <span class="text-[11px] text-gray-500">{{ __('qc.parameters_min_note') }}</span>
                </div>

                <div>
                    <label for="qcNotes" class="form-label font-bold text-xs">{{ __('qc.notes') }}</label>
                    <textarea name="notes" id="qcNotes" rows="2" class="form-control text-sm @error('notes') qc-invalid @enderror" placeholder="{{ __('qc.notes_placeholder') }}">{{ old('notes') }}</textarea>
                    @error('notes') <span class="qc-error-text">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.qc.index') }}" class="btn btn-secondary text-sm">{{ __('qc.cancel') }}</a>
                <button type="submit" class="btn btn-primary text-sm font-bold shadow-sm">
                    <i class="fa-solid fa-stamp mr-1.5 ml-1.5"></i> {{ __('qc.save_and_route') }}
                </button>
            </div>
        </form>
    </div>

    <template id="qcParamRowTemplate">
        <tr class="qc-param-row">
            <td data-label="{{ __('qc.parameter_name') }}">
                <input type="text" name="parameters[__INDEX__][parameter_name]" required class="form-control text-xs font-bold">
            </td>
            <td data-label="{{ __('qc.test_method') }}">
                <input type="text" name="parameters[__INDEX__][test_method]" class="form-control text-xs font-mono">
            </td>
            <td data-label="{{ __('qc.specification') }}">
                <input type="text" name="parameters[__INDEX__][specification]" required class="form-control text-xs font-mono">
            </td>
            <td data-label="{{ __('qc.observed_result') }}">
                <input type="text" name="parameters[__INDEX__][result_value]" required class="form-control text-xs font-mono font-bold">
            </td>
            <td data-label="{{ __('qc.status') }}" style="text-align: center;">
                <select name="parameters[__INDEX__][status]" class="form-select text-xs font-bold text-center qc-param-status">
                    <option value="pass" selected>PASS</option>
                    <option value="fail">FAIL</option>
                </select>
            </td>
            <td class="qc-param-actions" style="text-align: center;">
                <button type="button" class="btn btn-ghost btn-sm text-rose-500" onclick="qcRemoveParamRow(this)" title="{{ __('qc.remove_parameter') }}">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>
        </tr>
    </template>

    <script>
        (function () {
            var body = document.getElementById('qcParamBody');
            var nextIndex = {{ count($rows) }};
            var totalLabel = @json(__('qc.pass_summary_value'));

            function refresh(syncVerdict) {
                var statuses = Array.prototype.slice.call(body.querySelectorAll('.qc-param-status')).map(function (s) { return s.value; });
                var failed = statuses.filter(function (v) { return v === 'fail'; }).length;
                var passed = statuses.length - failed;
                var chip = document.getElementById('qcPassChip');
                if (chip) {
                    chip.textContent = totalLabel.replace(':passed', passed).replace(':total', statuses.length);
                    chip.className = 'text-sm font-black font-mono ' + (failed > 0 ? 'text-rose-600' : 'text-emerald-600');
                }

                var verdict = document.getElementById('qcVerdict');
                if (verdict && syncVerdict) {
                    if (failed > 0) {
                        verdict.value = 'failed';
                    } else if (verdict.value === 'failed') {
                        verdict.value = 'passed';
                    }
                }

                toggleWaiver();
            }

            function toggleWaiver() {
                var verdict = document.getElementById('qcVerdict');
                var box = document.getElementById('qcWaiverBox');
                if (!verdict || !box) { return; }
                var show = verdict.value === 'conditional_pass';
                box.style.display = show ? '' : 'none';
                box.querySelectorAll('input').forEach(function (input) { input.required = show; });
            }

            window.qcAddParamRow = function () {
                var template = document.getElementById('qcParamRowTemplate');
                var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
                nextIndex += 1;
                var wrapper = document.createElement('tbody');
                wrapper.innerHTML = html.trim();
                var row = wrapper.firstElementChild;
                body.appendChild(row);
                row.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', refresh); });
                var first = row.querySelector('input');
                if (first) { first.focus(); }
                refresh(true);
            };

            window.qcRemoveParamRow = function (button) {
                var row = button.closest('tr');
                if (!row) { return; }
                if (body.querySelectorAll('tr.qc-param-row').length <= 1) {
                    row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                    row.querySelectorAll('select').forEach(function (s) { s.value = 'pass'; });
                    refresh(true);
                    return;
                }
                row.remove();
                refresh(true);
            };

            body.addEventListener('change', function (event) {
                if (event.target.classList.contains('qc-param-status')) { refresh(true); }
            });

            var verdictSelect = document.getElementById('qcVerdict');
            if (verdictSelect) { verdictSelect.addEventListener('change', toggleWaiver); }

            refresh(false);

            if (document.getElementById('qcErrorSummary')) {
                document.getElementById('qcErrorSummary').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        })();
    </script>
</x-layouts.admin>
