<?php

namespace App\Http\Requests\Admin;

use App\Enums\QcVerdict;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QcInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'raw_material_batch_id' => ['required', 'integer', 'exists:raw_material_batches,id'],
            'inspection_date' => ['required', 'date', 'before_or_equal:today'],
            'sample_size' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'sample_uom' => ['required', 'string', 'max:10'],
            'verdict' => ['required', Rule::enum(QcVerdict::class)],
            'waiver_reason' => ['nullable', 'required_if:verdict,conditional_pass', 'string', 'max:1000'],
            'waiver_expires_at' => ['nullable', 'required_if:verdict,conditional_pass', 'date', 'after:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'coa_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'parameters' => ['required', 'array', 'min:1'],
            'parameters.*.parameter_name' => ['required', 'string', 'max:100'],
            'parameters.*.test_method' => ['nullable', 'string', 'max:50'],
            'parameters.*.specification' => ['required', 'string', 'max:150'],
            'parameters.*.result_value' => ['required', 'string', 'max:150'],
            'parameters.*.status' => ['required', 'in:pass,fail'],
        ];
    }

    public function messages(): array
    {
        return [
            'parameters.required' => __('qc.errors.no_parameters'),
            'parameters.min' => __('qc.errors.no_parameters'),
            'waiver_reason.required_if' => __('qc.errors.waiver_reason_required'),
            'waiver_expires_at.required_if' => __('qc.errors.waiver_expiry_required'),
        ];
    }

    /**
     * Readable field names, so a row error reads
     * "Row 3 - Observed result: ... required" instead of "parameters.2.result_value".
     */
    public function attributes(): array
    {
        $attributes = [
            'raw_material_batch_id' => __('qc.fields.batch'),
            'inspection_date' => __('qc.fields.inspection_date'),
            'sample_size' => __('qc.fields.sample_size'),
            'sample_uom' => __('qc.fields.sample_uom'),
            'verdict' => __('qc.fields.verdict'),
            'waiver_reason' => __('qc.fields.waiver_reason'),
            'waiver_expires_at' => __('qc.fields.waiver_expires_at'),
            'notes' => __('qc.fields.notes'),
            'coa_file' => __('qc.fields.coa_file'),
        ];

        foreach ((array) $this->input('parameters', []) as $index => $row) {
            $rowNumber = (int) $index + 1;
            $attributes["parameters.{$index}.parameter_name"] = __('qc.fields.row_parameter_name', ['row' => $rowNumber]);
            $attributes["parameters.{$index}.test_method"] = __('qc.fields.row_test_method', ['row' => $rowNumber]);
            $attributes["parameters.{$index}.specification"] = __('qc.fields.row_specification', ['row' => $rowNumber]);
            $attributes["parameters.{$index}.result_value"] = __('qc.fields.row_result_value', ['row' => $rowNumber]);
            $attributes["parameters.{$index}.status"] = __('qc.fields.row_status', ['row' => $rowNumber]);
        }

        return $attributes;
    }

    protected function prepareForValidation(): void
    {
        $parameters = $this->input('parameters');

        if (is_array($parameters)) {
            $this->merge([
                'parameters' => array_values(array_map(static function ($row) {
                    if (! is_array($row)) {
                        return $row;
                    }

                    foreach (['parameter_name', 'test_method', 'specification', 'result_value', 'status'] as $key) {
                        if (isset($row[$key]) && is_string($row[$key])) {
                            $row[$key] = trim($row[$key]);
                        }
                    }

                    return $row;
                }, $parameters)),
            ]);
        }

        if (is_string($this->input('sample_uom'))) {
            $this->merge(['sample_uom' => trim($this->input('sample_uom'))]);
        }
    }

    /**
     * A released lot must never carry a failed analytical parameter, whatever
     * the operator picked in the verdict dropdown.
     */
    public function after(): array
    {
        return [
            function (ValidatorContract $validator) {
                $rows = (array) $this->input('parameters', []);
                if ($rows === []) {
                    return;
                }

                $hasFailedRow = collect($rows)->contains(
                    static fn ($row) => is_array($row) && ($row['status'] ?? null) === 'fail'
                );

                $verdict = (string) $this->input('verdict');
                $releaseVerdicts = [QcVerdict::Passed->value, QcVerdict::ConditionalPass->value];

                if ($hasFailedRow && in_array($verdict, $releaseVerdicts, true)) {
                    $validator->errors()->add('verdict', __('qc.errors.verdict_conflicts_with_failed_parameter'));
                }
            },
        ];
    }
}
