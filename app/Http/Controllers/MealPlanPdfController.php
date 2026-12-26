<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use App\Services\PdfMealPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MealPlanPdfController extends Controller
{
    /**
     * Muestra (o descarga) el PDF del plan, generándolo si aún no existe.
     */
    public function show(Request $request, MealPlan $mealPlan, PdfMealPlanService $pdfs): StreamedResponse
    {
        Gate::authorize('generatePdf', $mealPlan);

        $path = $pdfs->generate($mealPlan);
        $filename = $pdfs->filename($mealPlan);
        $disk = Storage::disk($pdfs->disk());

        if ($request->boolean('download')) {
            return $disk->download($path, $filename, ['Content-Type' => 'application/pdf']);
        }

        return $disk->response($path, $filename, ['Content-Type' => 'application/pdf']);
    }

    /**
     * Regenera el PDF desde cero (después de editar el plan o el logo).
     */
    public function regenerate(MealPlan $mealPlan, PdfMealPlanService $pdfs): RedirectResponse
    {
        Gate::authorize('generatePdf', $mealPlan);

        $pdfs->generate($mealPlan, force: true);

        return redirect()
            ->route('meal-plans.show', $mealPlan)
            ->with('success', 'PDF regenerado con la versión más reciente del plan.');
    }
}
