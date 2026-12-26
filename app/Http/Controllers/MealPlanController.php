<?php

namespace App\Http\Controllers;

use App\Contracts\WhatsAppGateway;
use App\Http\Requests\MealPlanRequest;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use App\Models\Patient;
use App\Services\ClinicSettings;
use App\Services\PdfMealPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MealPlanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
        ];

        if (! in_array($filters['status'], ['active', 'expired', 'draft', 'archived'], true)) {
            $filters['status'] = '';
        }

        $plans = MealPlan::query()
            ->with(['patient:id,full_name', 'latestWhatsappLog'])
            ->withCount('items')
            ->search($filters['q'])
            ->when($filters['status'] === 'active', fn ($query) => $query->currentlyActive())
            ->when($filters['status'] === 'expired', fn ($query) => $query->expired()->where('status', '!=', 'archived'))
            ->when(in_array($filters['status'], ['draft', 'archived'], true), fn ($query) => $query->where('status', $filters['status']))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $statusCounts = [
            'active' => MealPlan::query()->currentlyActive()->count(),
            'expired' => MealPlan::query()->expired()->where('status', '!=', 'archived')->count(),
            'draft' => MealPlan::query()->where('status', 'draft')->count(),
            'archived' => MealPlan::query()->where('status', 'archived')->count(),
        ];

        return view('meal-plans.index', [
            'plans' => $plans,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function create(Request $request, ClinicSettings $settings): View
    {
        Gate::authorize('create', MealPlan::class);

        $start = today();

        $plan = new MealPlan([
            'patient_id' => $request->integer('patient_id') ?: null,
            'start_date' => $start,
            'end_date' => $start->copy()->addDays($settings->validityDays() - 1),
            'days_count' => 5,
            'status' => 'draft',
        ]);

        return view('meal-plans.create', $this->formData($plan));
    }

    public function store(MealPlanRequest $request): RedirectResponse
    {
        $plan = DB::transaction(function () use ($request): MealPlan {
            $plan = MealPlan::create([
                ...$this->planAttributes($request),
                'user_id' => $request->user()->id,
            ]);

            $plan->items()->createMany($this->itemRows($request));

            return $plan;
        });

        return redirect()
            ->route('meal-plans.show', $plan)
            ->with('success', 'Plan alimentario guardado. Genera el PDF o compártelo por WhatsApp cuando estés listo.');
    }

    public function show(MealPlan $mealPlan, ClinicSettings $settings, WhatsAppGateway $gateway): View
    {
        $mealPlan->load([
            'patient',
            'nutritionist',
            'items',
            'whatsappLogs.user',
        ]);

        return view('meal-plans.show', [
            'plan' => $mealPlan,
            'days' => $mealPlan->days(),
            'totals' => $mealPlan->totals(),
            'averages' => $mealPlan->averagesPerDay(),
            'whatsappMode' => $settings->whatsappMode(),
            'whatsappCloudConfigured' => $gateway->isConfigured(),
        ]);
    }

    public function edit(MealPlan $mealPlan): View
    {
        Gate::authorize('update', $mealPlan);

        $mealPlan->load(['items', 'patient:id,full_name']);

        return view('meal-plans.edit', $this->formData($mealPlan));
    }

    public function update(MealPlanRequest $request, MealPlan $mealPlan, PdfMealPlanService $pdfs): RedirectResponse
    {
        DB::transaction(function () use ($request, $mealPlan, $pdfs): void {
            $mealPlan->update($this->planAttributes($request));

            $mealPlan->items()->delete();
            $mealPlan->items()->createMany($this->itemRows($request));

            if ($mealPlan->pdf_path !== null) {
                $pdfs->deleteFile($mealPlan);

                $mealPlan->forceFill([
                    'pdf_path' => null,
                    'pdf_generated_at' => null,
                ])->save();
            }
        });

        return redirect()
            ->route('meal-plans.show', $mealPlan)
            ->with('success', 'Plan alimentario actualizado. El PDF se regenerará con los nuevos cambios.');
    }

    public function destroy(MealPlan $mealPlan, PdfMealPlanService $pdfs): RedirectResponse
    {
        Gate::authorize('delete', $mealPlan);

        $pdfs->deleteFile($mealPlan);

        $title = $mealPlan->title;
        $mealPlan->delete();

        return redirect()
            ->route('meal-plans.index')
            ->with('success', "Plan \"{$title}\" eliminado.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(MealPlan $plan): array
    {
        return [
            'plan' => $plan,
            'patients' => Patient::query()->orderBy('full_name')->get(['id', 'full_name', 'phone']),
            'items' => $plan->exists
                ? $plan->items->map(fn (MealPlanItem $item): array => [
                    'day_number' => $item->day_number,
                    'meal_type' => $item->meal_type,
                    'food' => $item->food,
                    'portion' => $item->portion,
                    'equivalence_group' => $item->equivalence_group,
                    'calories' => $item->calories,
                    'protein_g' => $item->protein_g,
                    'carbs_g' => $item->carbs_g,
                    'fat_g' => $item->fat_g,
                ])->values()->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function planAttributes(MealPlanRequest $request): array
    {
        return [
            'patient_id' => (int) $request->validated('patient_id'),
            'title' => $request->validated('title'),
            'start_date' => $request->validated('start_date'),
            'end_date' => $request->validated('end_date'),
            'days_count' => (int) $request->validated('days_count'),
            'status' => $request->validated('status'),
            'target_calories' => $request->validated('target_calories'),
            'target_protein_g' => $request->validated('target_protein_g'),
            'target_carbs_g' => $request->validated('target_carbs_g'),
            'target_fat_g' => $request->validated('target_fat_g'),
            'recommendations' => $request->validated('recommendations'),
            'notes' => $request->validated('notes'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function itemRows(MealPlanRequest $request): array
    {
        return collect($request->validated('items'))
            ->map(fn (array $item): array => [
                'day_number' => (int) $item['day_number'],
                'meal_type' => $item['meal_type'],
                'food' => trim($item['food']),
                'portion' => filled($item['portion'] ?? null) ? trim((string) $item['portion']) : null,
                'equivalence_group' => filled($item['equivalence_group'] ?? null) ? $item['equivalence_group'] : null,
                'calories' => (int) round((float) $item['calories']),
                'protein_g' => round((float) $item['protein_g'], 1),
                'carbs_g' => round((float) $item['carbs_g'], 1),
                'fat_g' => round((float) $item['fat_g'], 1),
            ])
            ->values()
            ->all();
    }
}
