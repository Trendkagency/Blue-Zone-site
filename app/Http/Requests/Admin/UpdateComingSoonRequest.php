<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateComingSoonRequest extends FormRequest
{
    /**
     * The route already requires the settings.edit permission.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['nullable', 'boolean'],
            'title_en' => ['nullable', 'string', 'max:80'],
            'title_ar' => ['nullable', 'string', 'max:80'],
            'message_en' => ['nullable', 'string', 'max:300'],
            'message_ar' => ['nullable', 'string', 'max:300'],
            'launch_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title_en' => __('coming_soon.admin.title_en'),
            'title_ar' => __('coming_soon.admin.title_ar'),
            'message_en' => __('coming_soon.admin.message_en'),
            'message_ar' => __('coming_soon.admin.message_ar'),
            'launch_at' => __('coming_soon.admin.launch_at'),
        ];
    }
}
