<?php

namespace App\Services;

use App\Models\AnthropometryLog;
use App\Models\Contact;
use App\Models\MealPlan;
use App\Models\Patient;
use App\Models\WhatsAppLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Métricas, gráficas y actividad reciente del dashboard.
     *
     * @return array<string, mixed>
     */
    public function metrics(): array
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $previousStart = $monthStart->copy()->subMonth()->startOfMonth();
        $previousEnd = $previousStart->copy()->endOfMonth();

        $consultationsThisMonth = AnthropometryLog::query()
            ->whereBetween('measured_at', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->count();

        $consultationsLastMonth = AnthropometryLog::query()
            ->whereBetween('measured_at', [$previousStart->toDateString(), $previousEnd->toDateString()])
            ->count();

        $whatsappThisMonth = WhatsAppLog::query()
            ->whereIn('status', ['sent', 'delivered'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();

        $whatsappLastMonth = WhatsAppLog::query()
            ->whereIn('status', ['sent', 'delivered'])
            ->whereBetween('created_at', [$previousStart, $previousEnd])
            ->count();

        $adherence = AnthropometryLog::query()
            ->whereNotNull('adherence_score')
            ->where('measured_at', '>=', $now->copy()->subDays(30)->toDateString())
            ->avg('adherence_score');

        $plansActive = MealPlan::query()->currentlyActive()->count();
        $plansExpired = MealPlan::query()->expired()->count();
        $plansDraft = MealPlan::query()->where('status', 'draft')->count();

        $objectiveCounts = Patient::query()
            ->active()
            ->selectRaw('objective, COUNT(*) as total')
            ->groupBy('objective')
            ->pluck('total', 'objective');

        $objectiveMeta = [
            'weight_loss' => '#059669',
            'weight_gain' => '#0ea5e9',
            'maintenance' => '#84cc16',
            'sports_performance' => '#f59e0b',
            'clinical' => '#8b5cf6',
        ];

        $objectiveLabels = [];
        $objectiveData = [];
        $objectiveColors = [];

        foreach ($objectiveCounts as $objective => $total) {
            $objectiveLabels[] = Patient::OBJECTIVES[$objective] ?? $objective;
            $objectiveData[] = (int) $total;
            $objectiveColors[] = $objectiveMeta[$objective] ?? '#94a3b8';
        }

        return [
            'kpis' => [
                'active_patients' => Patient::query()->active()->count(),
                'total_patients' => Patient::query()->count(),
                'new_patients_this_month' => Patient::query()->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
                'consultations_this_month' => $consultationsThisMonth,
                'consultations_delta' => $this->percentageDelta($consultationsThisMonth, $consultationsLastMonth),
                'average_adherence' => $adherence !== null ? (int) round((float) $adherence) : null,
                'whatsapp_sent_this_month' => $whatsappThisMonth,
                'whatsapp_delta' => $this->percentageDelta($whatsappThisMonth, $whatsappLastMonth),
                'whatsapp_queued' => WhatsAppLog::query()->where('status', 'queued')->count(),
                'whatsapp_failed' => WhatsAppLog::query()->where('status', 'failed')->count(),
                'plans_active' => $plansActive,
                'plans_expired' => $plansExpired,
                'plans_draft' => $plansDraft,
            ],
            'charts' => [
                'weightEvolution' => $this->weightEvolutionChart($now),
                'objectives' => [
                    'hasData' => $objectiveData !== [],
                    'config' => [
                        'type' => 'doughnut',
                        'data' => [
                            'labels' => $objectiveLabels,
                            'datasets' => [[
                                'data' => $objectiveData,
                                'backgroundColor' => $objectiveColors,
                                'borderColor' => '#ffffff',
                                'borderWidth' => 3,
                                'hoverOffset' => 6,
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'cutout' => '62%',
                            'plugins' => [
                                'legend' => [
                                    'position' => 'bottom',
                                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                                ],
                            ],
                        ],
                    ],
                ],
                'planStatus' => [
                    'config' => [
                        'type' => 'doughnut',
                        'data' => [
                            'labels' => ['Activos', 'Vencidos', 'Borradores'],
                            'datasets' => [[
                                'data' => [$plansActive, $plansExpired, $plansDraft],
                                'backgroundColor' => ['#059669', '#e11d48', '#94a3b8'],
                                'borderColor' => '#ffffff',
                                'borderWidth' => 3,
                                'hoverOffset' => 6,
                            ]],
                        ],
                        'options' => [
                            'responsive' => true,
                            'maintainAspectRatio' => false,
                            'cutout' => '62%',
                            'plugins' => [
                                'legend' => [
                                    'position' => 'bottom',
                                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'followUps' => Contact::query()
                ->whereNotIn('status', ['patient', 'inactive'])
                ->whereNotNull('next_follow_up_at')
                ->whereDate('next_follow_up_at', '<=', $now->copy()->addDays(7)->toDateString())
                ->orderBy('next_follow_up_at')
                ->limit(5)
                ->get(),
            'recentPatients' => Patient::query()
                ->with('latestAnthropometry')
                ->latest('id')
                ->limit(5)
                ->get(),
            'recentLogs' => WhatsAppLog::query()
                ->with(['patient', 'mealPlan'])
                ->latest('id')
                ->limit(5)
                ->get(),
            'expiringPlans' => MealPlan::query()
                ->currentlyActive()
                ->whereDate('end_date', '<=', $now->copy()->addDays(7)->toDateString())
                ->with('patient')
                ->orderBy('end_date')
                ->limit(4)
                ->get(),
        ];
    }

    /**
     * @return array{config: array<string, mixed>}
     */
    private function weightEvolutionChart(Carbon $now): array
    {
        $start = $now->copy()->startOfMonth()->subMonths(5);

        /** @var Collection<int, AnthropometryLog> $logs */
        $logs = AnthropometryLog::query()
            ->where('measured_at', '>=', $start->toDateString())
            ->get(['measured_at', 'weight_kg', 'bmi']);

        $grouped = $logs->groupBy(fn (AnthropometryLog $log): string => $log->measured_at->format('Y-m'));

        $labels = [];
        $weights = [];
        $bmis = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonths($i);
            $labels[] = ucfirst($month->copy()->locale('es')->translatedFormat('M Y'));

            /** @var Collection<int, AnthropometryLog> $monthLogs */
            $monthLogs = $grouped->get($month->format('Y-m'), collect());

            $weights[] = $monthLogs->isNotEmpty() ? round((float) $monthLogs->avg('weight_kg'), 1) : null;
            $bmiLogs = $monthLogs->filter(fn (AnthropometryLog $log): bool => $log->bmi !== null);
            $bmis[] = $bmiLogs->isNotEmpty() ? round((float) $bmiLogs->avg('bmi'), 1) : null;
        }

        return [
            'config' => [
                'type' => 'line',
                'data' => [
                    'labels' => $labels,
                    'datasets' => [
                        [
                            'label' => 'Peso promedio (kg)',
                            'data' => $weights,
                            'borderColor' => '#059669',
                            'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                            'fill' => true,
                            'tension' => 0.35,
                            'yAxisID' => 'y',
                            'pointRadius' => 4,
                            'pointBackgroundColor' => '#059669',
                            'spanGaps' => true,
                            'borderWidth' => 2.5,
                        ],
                        [
                            'label' => 'IMC promedio',
                            'data' => $bmis,
                            'borderColor' => '#0ea5e9',
                            'backgroundColor' => 'transparent',
                            'borderDash' => [5, 5],
                            'tension' => 0.35,
                            'yAxisID' => 'y1',
                            'pointRadius' => 3,
                            'pointBackgroundColor' => '#0ea5e9',
                            'spanGaps' => true,
                            'borderWidth' => 2,
                        ],
                    ],
                ],
                'options' => [
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'interaction' => ['mode' => 'index', 'intersect' => false],
                    'plugins' => [
                        'legend' => [
                            'position' => 'bottom',
                            'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 16],
                        ],
                    ],
                    'scales' => [
                        'y' => [
                            'beginAtZero' => false,
                            'grid' => ['color' => 'rgba(148, 163, 184, 0.15)'],
                            'title' => ['display' => true, 'text' => 'kg'],
                        ],
                        'y1' => [
                            'position' => 'right',
                            'grid' => ['drawOnChartArea' => false],
                            'title' => ['display' => true, 'text' => 'IMC'],
                        ],
                        'x' => ['grid' => ['display' => false]],
                    ],
                ],
            ],
        ];
    }

    private function percentageDelta(int $current, int $previous): ?int
    {
        if ($previous === 0) {
            return $current > 0 ? 100 : null;
        }

        return (int) round((($current - $previous) / $previous) * 100);
    }
}
