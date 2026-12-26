<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use App\Services\PdfMealPlanService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicMealPlanPdfController extends Controller
{
    /**
     * Entrega el PDF mediante URL firmada temporal (para WhatsApp / descarga del paciente).
     */
    public function __invoke(MealPlan $mealPlan, PdfMealPlanService $pdfs): StreamedResponse
    {
        $path = $pdfs->ensure($mealPlan);

        return Storage::disk($pdfs->disk())->response($path, $pdfs->filename($mealPlan), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdfs->filename($mealPlan).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
