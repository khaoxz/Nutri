<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientRequest;
use App\Models\AnthropometryLog;
use App\Models\Patient;
use App\Services\PdfMealPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'objective' => (string) $request->query('objective', ''),
        ];

        if (! array_key_exists($filters['status'], Patient::STATUSES)) {
            $filters['status'] = '';
        }

        if (! array_key_exists($filters['objective'], Patient::OBJECTIVES)) {
            $filters['objective'] = '';
        }

        $patients = Patient::query()
            ->with('latestAnthropometry')
            ->search($filters['q'])
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['objective'] !== '', fn ($query) => $query->where('objective', $filters['objective']))
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $statusCounts = Patient::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('patients.index', [
            'patients' => $patients,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Patient::class);

        return view('patients.create', [
            'patient' => new Patient([
                'status' => 'active',
                'objective' => 'weight_loss',
                'activity_level' => 'moderate',
            ]),
        ]);
    }

    public function store(PatientRequest $request): RedirectResponse
    {
        $patient = Patient::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('patients.show', $patient)
            ->with('success', "Paciente {$patient->full_name} registrado. Captura su primera medición para iniciar el historial.");
    }

    public function show(Request $request, Patient $patient): View
    {
        $patient->load([
            'nutritionist',
            'anthropometryLogs.recorder',
            'mealPlans.latestWhatsappLog',
        ]);

        $logs = $patient->anthropometryLogs;
        $latest = $logs->first();
        $oldest = $logs->last();

        $ascending = $logs->sortBy('measured_at')->values();

        $weightChart = [
            'type' => 'line',
            'data' => [
                'labels' => $ascending->map(fn (AnthropometryLog $log): string => $log->measured_at->copy()->locale('es')->translatedFormat('d M y'))->all(),
                'datasets' => [
                    [
                        'label' => 'Peso (kg)',
                        'data' => $ascending->map(fn (AnthropometryLog $log): float => $log->weight_kg)->all(),
                        'borderColor' => '#059669',
                        'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                        'fill' => true,
                        'tension' => 0.35,
                        'pointRadius' => 3.5,
                        'pointBackgroundColor' => '#059669',
                        'yAxisID' => 'y',
                    ],
                ],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => [
                    'y' => [
                        'beginAtZero' => false,
                        'grid' => ['color' => 'rgba(148, 163, 184, 0.15)'],
                    ],
                    'x' => ['grid' => ['display' => false]],
                ],
            ],
        ];

        return view('patients.show', [
            'patient' => $patient,
            'logs' => $logs,
            'latestLog' => $latest,
            'oldestLog' => $oldest,
            'weightChart' => $weightChart,
            'canRecord' => $request->user()->can('recordAnthropometry', $patient),
        ]);
    }

    public function edit(Patient $patient): View
    {
        Gate::authorize('update', $patient);

        return view('patients.edit', [
            'patient' => $patient,
        ]);
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        $patient->update($request->validated());

        return redirect()
            ->route('patients.show', $patient)
            ->with('success', 'Ficha del paciente actualizada.');
    }

    public function destroy(Patient $patient, PdfMealPlanService $pdfs): RedirectResponse
    {
        Gate::authorize('delete', $patient);

        $patient->load('mealPlans');

        foreach ($patient->mealPlans as $plan) {
            $pdfs->deleteFile($plan);
        }

        $name = $patient->full_name;
        $patient->delete();

        return redirect()
            ->route('patients.index')
            ->with('success', "Paciente {$name} eliminado junto con su historial.");
    }
}
