<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Setting::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'clinic_name' => ['required', 'string', 'max:120'],
            'clinic_tagline' => ['nullable', 'string', 'max:120'],
            'clinic_phone' => ['required', 'string', 'max:40'],
            'clinic_address' => ['nullable', 'string', 'max:200'],
            'clinic_email' => ['nullable', 'email', 'max:255'],
            'nutritionist_name' => ['nullable', 'string', 'max:120'],
            'nutritionist_license' => ['nullable', 'string', 'max:120'],
            'whatsapp_mode' => ['required', Rule::in(['quick', 'cloud'])],
            'pdf_link_days' => ['required', 'integer', 'min:1', 'max:90'],
            'plan_validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'disclaimer' => ['required', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.mimes' => 'El logo debe ser una imagen JPG, PNG o WebP.',
            'logo.max' => 'El logo no debe pesar más de 2 MB.',
            'pdf_link_days.max' => 'El enlace del PDF puede tener vigencia de 1 a 90 días.',
        ];
    }
}
