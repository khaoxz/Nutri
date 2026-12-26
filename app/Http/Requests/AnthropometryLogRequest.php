<?php

namespace App\Http\Requests;

use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;

class AnthropometryLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient
            && ($this->user()?->can('recordAnthropometry', $patient) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'measured_at' => ['required', 'date', 'before_or_equal:today', 'after:2000-01-01'],
            'weight_kg' => ['required', 'numeric', 'min:20', 'max:400'],
            'height_cm' => ['nullable', 'numeric', 'min:80', 'max:250'],
            'body_fat_pct' => ['nullable', 'numeric', 'min:2', 'max:70'],
            'muscle_pct' => ['nullable', 'numeric', 'min:5', 'max:80'],
            'waist_cm' => ['nullable', 'numeric', 'min:30', 'max:250'],
            'adherence_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'measured_at.before_or_equal' => 'La fecha de medición no puede ser futura.',
            'weight_kg.required' => 'Captura el peso en kilogramos.',
            'adherence_score.max' => 'La adherencia debe estar entre 0 y 100 %.',
        ];
    }
}
