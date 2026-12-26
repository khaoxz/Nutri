<?php

namespace App\Services;

use App\Models\MealPlan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PdfMealPlanService
{
    public function __construct(private ClinicSettings $settings) {}

    /**
     * Genera el PDF del plan (si no existe o si se fuerza) y guarda su ruta en el plan.
     */
    public function generate(MealPlan $plan, bool $force = false): string
    {
        $disk = $this->disk();

        if (! $force && $plan->pdf_path !== null && Storage::disk($disk)->exists($plan->pdf_path)) {
            return $plan->pdf_path;
        }

        $plan->loadMissing(['patient', 'nutritionist', 'items']);

        $pdf = Pdf::loadView('pdf.meal-plan', [
            'plan' => $plan,
            'patient' => $plan->patient,
            'days' => $plan->days(),
            'totals' => $plan->totals(),
            'averages' => $plan->averagesPerDay(),
            'clinic' => $this->settings->clinic(),
            'clinicLogo' => $this->settings->logoDataUri(),
            'disclaimer' => $this->settings->disclaimer(),
            'generatedAt' => now(),
        ])
            ->setPaper('letter')
            ->setOption([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ]);

        $previousPath = $plan->pdf_path;
        $path = sprintf('meal-plans/plan-%d-%s.pdf', $plan->id, Str::lower(Str::random(8)));

        Storage::disk($disk)->put($path, $pdf->output());

        if ($previousPath !== null && $previousPath !== $path) {
            Storage::disk($disk)->delete($previousPath);
        }

        $plan->forceFill([
            'pdf_path' => $path,
            'pdf_generated_at' => now(),
        ])->save();

        return $path;
    }

    /**
     * Devuelve la ruta del PDF existente o lo genera si hace falta.
     */
    public function ensure(MealPlan $plan): string
    {
        if ($plan->pdf_path !== null && Storage::disk($this->disk())->exists($plan->pdf_path)) {
            return $plan->pdf_path;
        }

        return $this->generate($plan);
    }

    public function contents(MealPlan $plan): string
    {
        $path = $this->ensure($plan);

        return (string) Storage::disk($this->disk())->get($path);
    }

    public function deleteFile(MealPlan $plan): void
    {
        if ($plan->pdf_path !== null) {
            Storage::disk($this->disk())->delete($plan->pdf_path);
        }
    }

    public function filename(MealPlan $plan): string
    {
        $slug = Str::slug($plan->title) ?: 'plan';

        return sprintf('Plan-%s-%s.pdf', $slug, $plan->patient?->full_name ? Str::slug($plan->patient->full_name) : $plan->patient_id);
    }

    public function disk(): string
    {
        return (string) config('nutricion.pdf.disk', 'local');
    }
}
