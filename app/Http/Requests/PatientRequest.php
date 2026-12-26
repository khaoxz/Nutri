<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $patient = $this->route('patient');

        if ($patient instanceof Patient) {
            return $this->user()?->can('update', $patient) ?? false;
        }

        return $this->user()?->can('create', Patient::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Phone::toE164($this->input('phone')),
            'emergency_contact_phone' => Phone::toE164($this->input('emergency_contact_phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'sex' => ['nullable', Rule::in(array_keys(Patient::SEXES))],
            'height_cm' => ['nullable', 'numeric', 'min:80', 'max:250'],
            'target_weight_kg' => ['nullable', 'numeric', 'min:25', 'max:350'],
            'objective' => ['required', Rule::in(array_keys(Patient::OBJECTIVES))],
            'activity_level' => ['required', Rule::in(array_keys(Patient::ACTIVITY_LEVELS))],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'medical_notes' => ['nullable', 'string', 'max:5000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            'status' => ['required', Rule::in(array_keys(Patient::STATUSES))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'El teléfono debe incluir lada internacional (ej. +52 55 1234 5678).',
            'emergency_contact_phone.regex' => 'El teléfono de emergencia debe incluir lada internacional.',
            'birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
        ];
    }
}
