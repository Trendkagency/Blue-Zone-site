<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('sale_price')) {
            $rawSale = $this->input('sale_price');
            if ($rawSale === '' || $rawSale === null || (is_numeric($rawSale) && (float) $rawSale <= 0)) {
                $this->merge(['sale_price' => null]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Step 1: Core & Identifiers
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:50'],
            'category_id' => ['required', 'exists:categories,id'],
            'subcategory_en' => ['nullable', 'string', 'max:100'],
            'subcategory_ar' => ['nullable', 'string', 'max:100'],
            'brand' => ['required', 'string', 'max:150'],
            'target_gender' => ['nullable', 'string', 'max:50'],
            'age_group' => ['nullable', 'string', 'max:50'],
            'product_size' => ['nullable', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:255'],

            // Step 2: Multi-Lingual Content
            // A catalogue entry is identified by its name; the table has no unique index
            // on it, so duplicates used to be accepted silently.
            'name_en' => ['required', 'string', 'max:255', Rule::unique('products', 'name_en')->withoutTrashed()],
            'name_ar' => ['required', 'string', 'max:255', Rule::unique('products', 'name_ar')->withoutTrashed()],
            'tagline_en' => ['nullable', 'string', 'max:255'],
            'tagline_ar' => ['nullable', 'string', 'max:255'],
            'short_description_en' => ['nullable', 'string', 'max:500'],
            'short_description_ar' => ['nullable', 'string', 'max:500'],
            'description_en' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'usage_en' => ['nullable', 'string'],
            'usage_ar' => ['nullable', 'string'],

            // Step 3: Pricing & Taxes
            'price' => ['required', 'numeric', 'min:0.01'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'cost_calculation_mode' => ['nullable', 'string', 'in:manual_locked,auto_bom'],
            'packaging_overhead_cost' => ['nullable', 'numeric', 'min:0'],
            'labor_overhead_cost' => ['nullable', 'numeric', 'min:0'],

            // Step 4: Media & Imagery
            'image' => ['nullable'],
            'images' => ['nullable', 'array'],
            'primary_image' => ['nullable'],
            'gallery' => ['nullable'],
            'gallery.*' => ['nullable'],
            'documents' => ['nullable'],
            'documents.*' => ['nullable'],

            // Step 5: Clinical Section & Our Science
            'science_en' => ['nullable', 'string'],
            'science_ar' => ['nullable', 'string'],
            'clinical_mechanism' => ['nullable', 'string'],
            'formula_details' => ['nullable', 'string'],
            'benefits_en' => ['nullable'],
            'benefits_ar' => ['nullable'],
            'contraindications' => ['nullable', 'string'],
            'warnings' => ['nullable', 'string'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.name_en' => ['nullable', 'string', 'max:255'],
            'ingredients.*.name_ar' => ['nullable', 'string', 'max:255'],
            'ingredients.*.dose' => ['nullable', 'string', 'max:100'],

            // Step 6: Page & Section Customizer
            'section_settings' => ['nullable', 'array'],
            'section_settings_json' => ['nullable', 'string'],

            // Step 7: Inventory & Controls
            'stock_online' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:1'],
            'shelf_life_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'reviews_count' => ['nullable', 'integer', 'min:0'],
            'initial_batch_number' => ['nullable', 'string', 'max:100'],
            'manufacture_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'batch_status' => ['nullable', 'string', Rule::in(['approved', 'quarantine'])],
            'enable_backorders' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_best_seller' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'show_on_landing' => ['nullable', 'boolean'],
            'landing_order' => ['nullable', 'integer', 'min:0'],
            'landing_badge_en' => ['nullable', 'string', 'max:150'],
            'landing_badge_ar' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in(['active', 'draft', 'inactive'])],
        ];
    }

    /**
     * Custom messages so a duplicate name reads as a catalogue conflict, not a raw rule.
     */
    public function messages(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            'name_en.unique' => $isAr
                ? 'اسم المنتج بالإنجليزية موجود بالفعل لمنتج آخر. اختر اسماً مختلفاً أو عدّل المنتج الموجود.'
                : 'This English product name already belongs to another product. Pick a different name or edit the existing product.',
            'name_ar.unique' => $isAr
                ? 'اسم المنتج بالعربية موجود بالفعل لمنتج آخر. اختر اسماً مختلفاً أو عدّل المنتج الموجود.'
                : 'This Arabic product name already belongs to another product. Pick a different name or edit the existing product.',
        ];
    }

    /**
     * Custom attributes for human-readable error messages.
     */
    public function attributes(): array
    {
        return [
            'initial_batch_number' => app()->getLocale() === 'ar' ? 'رقم التشغيلة / الدفعة' : 'Batch / Lot Number',
            'manufacture_date' => app()->getLocale() === 'ar' ? 'تاريخ الإنتاج' : 'Manufacture Date',
            'expiry_date' => app()->getLocale() === 'ar' ? 'تاريخ انتهاء الصلاحية' : 'Expiry Date',
            'shelf_life_months' => app()->getLocale() === 'ar' ? 'مدة الصلاحية بالأشهر' : 'Shelf Life (Months)',
            'sku' => __('admin.products.fields.sku'),
            'category_id' => __('admin.products.fields.primary_system'),
            'name_en' => __('admin.products.fields.name_en'),
            'name_ar' => __('admin.products.fields.name_ar'),
            'description_en' => __('admin.products.fields.description_en'),
            'description_ar' => __('admin.products.fields.description_ar'),
            'price' => __('admin.products.fields.retail_price'),
            'cost_price' => __('admin.products.fields.cost_price'),
            'stock_online' => __('admin.products.fields.online_stock'),
            'low_stock_threshold' => __('admin.products.fields.low_stock_threshold'),
        ];
    }
}
