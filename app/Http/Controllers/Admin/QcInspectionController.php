<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QcVerdict;
use App\Enums\RawMaterialBatchStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QcInspectionRequest;
use App\Models\QcInspection;
use App\Models\RawMaterialBatch;
use App\Services\RawMaterial\RawMaterialManager;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class QcInspectionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', QcInspection::class);

        $query = QcInspection::with(['batch.rawMaterial', 'batch.supplier', 'inspector', 'verifier'])
            ->withCount('parameters');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('inspection_code', 'like', "%{$search}%")
                    ->orWhereHas('batch', function ($bq) use ($search) {
                        $bq->where('batch_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($verdict = $request->query('verdict')) {
            $query->where('verdict', $verdict);
        }

        if ($request->query('verification') === 'pending') {
            $query->whereNull('verified_at');
        } elseif ($request->query('verification') === 'verified') {
            $query->whereNotNull('verified_at');
        }

        $perPage = min(100, max(10, (int) $request->query('per_page', 15)));
        $inspections = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $verdicts = QcVerdict::cases();

        $kpis = [
            'total_inspections' => QcInspection::count(),
            'passed' => QcInspection::whereNotNull('verified_at')
                ->whereIn('verdict', [QcVerdict::Passed, QcVerdict::ConditionalPass])
                ->count(),
            'pending' => QcInspection::whereNull('verified_at')->count(),
            'failed' => QcInspection::whereNotNull('verified_at')
                ->where('verdict', QcVerdict::Failed)
                ->count(),
        ];

        return view('admin.supply_chain.qc.index', compact('inspections', 'verdicts', 'kpis'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', QcInspection::class);

        $selectedBatch = null;
        if ($batchId = $request->query('batch_id')) {
            $selectedBatch = RawMaterialBatch::with(['rawMaterial', 'supplier'])->find($batchId);
        }

        $pendingBatches = RawMaterialBatch::with(['rawMaterial', 'supplier'])
            ->whereIn('status', [RawMaterialBatchStatus::Quarantine, RawMaterialBatchStatus::RetestRequired])
            ->orderBy('created_at', 'desc')
            ->get();
        $batches = $pendingBatches;

        $verdicts = QcVerdict::cases();

        return view('admin.supply_chain.qc.create', compact('selectedBatch', 'pendingBatches', 'batches', 'verdicts'));
    }

    public function store(QcInspectionRequest $request): RedirectResponse
    {
        $this->authorize('create', QcInspection::class);

        $data = $request->validated();
        $parameters = $data['parameters'] ?? [];

        unset($data['parameters'], $data['inspection_date'], $data['coa_file']);

        $data['inspector_id'] = $request->user()->id;
        $data['tested_at'] = $request->date('inspection_date') ?? now();

        if (($data['verdict'] ?? null) !== QcVerdict::ConditionalPass->value) {
            $data['waiver_reason'] = null;
            $data['waiver_expires_at'] = null;
        }

        try {
            $inspection = DB::transaction(function () use ($data, $parameters) {
                $data['inspection_code'] = QcInspection::generateInspectionCode();
                $inspection = QcInspection::create($data);

                foreach ($parameters as $parameter) {
                    $inspection->parameters()->create([
                        'parameter_name' => $parameter['parameter_name'],
                        'test_method' => $parameter['test_method'] ?? null,
                        'specification' => $parameter['specification'],
                        'result_value' => $parameter['result_value'],
                        'status' => $parameter['status'],
                    ]);
                }

                return $inspection;
            });
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', __('qc.errors.create_failed'));
        }

        if ($request->hasFile('coa_file')) {
            try {
                $inspection->addMediaFromRequest('coa_file')->toMediaCollection('coa_documents');
            } catch (Throwable $e) {
                report($e);

                return redirect()->route('admin.qc.show', $inspection)
                    ->with('success', __('qc.messages.created'))
                    ->with('warning', __('qc.errors.coa_upload_failed'));
            }
        }

        return redirect()->route('admin.qc.show', $inspection)
            ->with('success', __('qc.messages.created'));
    }

    public function show(QcInspection $qcInspection): View
    {
        $this->authorize('view', $qcInspection);
        $qcInspection->load(['batch.rawMaterial', 'batch.supplier', 'inspector', 'verifier', 'parameters']);

        return view('admin.supply_chain.qc.show', compact('qcInspection'));
    }

    /**
     * Dual-signoff verification action: must be performed by a different user
     * than the inspector, and only on an inspection that carries a real verdict.
     */
    public function verify(Request $request, QcInspection $qcInspection): RedirectResponse
    {
        $this->authorize('verify', $qcInspection);
        $user = $request->user();

        if ($qcInspection->verified_at) {
            return back()->with('error', __('qc.errors.already_verified'));
        }

        if ($qcInspection->verdict === QcVerdict::Pending) {
            return back()->with('error', __('qc.errors.cannot_verify_pending'));
        }

        if ($qcInspection->verdict === QcVerdict::ConditionalPass
            && (! $qcInspection->waiver_reason || ! $qcInspection->waiver_expires_at)) {
            return back()->with('error', __('qc.errors.waiver_incomplete'));
        }

        $rawManager = RawMaterialManager::getInstance();
        $batch = $qcInspection->batch;

        if (! $batch) {
            return back()->with('error', __('qc.errors.batch_missing'));
        }

        try {
            if (in_array($qcInspection->verdict, [QcVerdict::Passed, QcVerdict::ConditionalPass], true)) {
                $rawManager->releaseQuarantine($batch, $qcInspection, $user);
                $message = __('qc.messages.approved');
            } else {
                $rawManager->rejectBatch($batch, $qcInspection, $user, $qcInspection->notes ?? 'Quality parameters failed.');
                $message = __('qc.messages.rejected');
            }
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    /**
     * Attach or replace the manufacturer COA after the inspection was logged.
     */
    public function uploadCoa(Request $request, QcInspection $qcInspection): RedirectResponse
    {
        $this->authorize('view', $qcInspection);

        $request->validate([
            'coa_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'coa_file.required' => __('qc.errors.coa_required'),
            'coa_file.mimes' => __('qc.errors.coa_must_be_pdf'),
            'coa_file.max' => __('qc.errors.coa_too_large'),
        ], [
            'coa_file' => __('qc.fields.coa_file'),
        ]);

        try {
            $qcInspection->addMediaFromRequest('coa_file')->toMediaCollection('coa_documents');
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('qc.errors.coa_upload_failed'));
        }

        return back()->with('success', __('qc.messages.coa_uploaded'));
    }

    public function downloadCoa(QcInspection $qcInspection): BinaryFileResponse
    {
        $this->authorize('view', $qcInspection);
        $media = $qcInspection->getFirstMedia('coa_documents');

        if (! $media) {
            abort(404, __('qc.errors.coa_missing'));
        }

        return response()->download($media->getPath(), $media->file_name);
    }
}
