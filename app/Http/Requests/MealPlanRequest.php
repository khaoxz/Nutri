<?php

namespace App\Http\Requests;

use App\Models\MealPlan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MealPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mealPlan = $this->route('meal_plan');

        if ($mealPlan instanceof MealPlan) {
            return $this->user()?->can('update', $mealPlan) ?? false;
        }

        return $this->user()?->can('create', MealPlan::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (! is_array($items)) {
            return;
        }

        foreach ($items as $key => $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach (['calories', 'protein_g', 'carbs_g', 'fat_g'] as $field) {
                if (! isset($item[$field]) || $item[$field] === '' || $item[$field] === null) {
                    $item[$field] = 0;
                }
            }

            $items[$key] = $item;
        }

        $this->merge(['items' => $items]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'title' => ['required', 'string', 'max:160'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'days_count' => ['required', 'integer', 'min:1', 'max:7'],
            'status' => ['required', Rule::in(array_keys(MealPlan::STATUSES))],
            'target_calories' => ['nullable', 'integer', 'min:500', 'max:8000'],
            'target_protein_g' => ['nullable', 'integer', 'min:0', 'max:500'],
            'target_carbs_g' => ['nullable', 'integer', 'min:0', 'max:800'],
            'target_fat_g' => ['nullable', 'integer', 'min:0', 'max:300'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],

            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.day_number' => ['required', 'integer', 'min:1', 'max:7'],
            'items.*.meal_type' => ['required', Rule::in(array_keys(MealPlan::MEAL_TYPES))],
            'items.*.food' => ['required', 'string', 'max:160'],
            'items.*.portion' => ['nullable', 'string', 'max:80'],
            'items.*.equivalence_group' => ['nullable', 'string', 'max:80'],
            'items.*.calories' => ['required', 'numeric', 'min:0', 'max:5000'],
            'items.*.protein_g' => ['required', 'numeric', 'min:0', 'max:500'],
            'items.*.carbs_g' => ['required', 'numeric', 'min:0', 'max:800'],
            'items.*.fat_g' => ['required', 'numeric', 'min:0', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => 'Selecciona al paciente.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior al inicio de la vigencia.',
            'items.required' => 'Agrega al menos un alimento al plan.',
            'items.min' => 'Agrega al menos un alimento al plan.',
            'items.*.food.required' => 'Cada alimento necesita un nombre.',
            'items.*.calories.required' => 'Cada alimento necesita calorías (pueden ser 0).',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['days_count', 'items'])) {
                    return;
                }

                $daysCount = (int) $this->input('days_count');
                $items = $this->input('items', []);
                $coveredDays = [];

                foreach ($items as $index => $item) {
                    $day = (int) ($item['day_number'] ?? 0);

                    if ($day > $daysCount) {
                        $validator->errors()->add("items.{$index}.day_number", "El alimento pertenece al día {$day}, pero el plan solo tiene {$daysCount} días.");
                    }

                    $coveredDays[$day] = true;
                }

                $missingDays = [];

                for ($day = 1; $day <= $daysCount; $day++) {
                    if (! isset($coveredDays[$day])) {
                        $missingDays[] = "Día {$day}";
                    }
                }

                if ($missingDays !== []) {
                    $validator->errors()->add('items', 'Agrega al menos un alimento en: '.implode(', ', $missingDays).'.');
                }
            },
        ];
    }
}
