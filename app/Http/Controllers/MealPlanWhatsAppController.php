<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use App\Services\WhatsAppService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class MealPlanWhatsAppController extends Controller
{
    /**
     * Comparte el plan por WhatsApp (modo rápido wa.me o Cloud API en cola).
     */
    public function store(Request $request, MealPlan $mealPlan, WhatsAppService $whatsApp): RedirectResponse
    {
        Gate::authorize('sendWhatsApp', $mealPlan);

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $phone = filled($validated['phone'] ?? null) ? Phone::toE164($validated['phone']) : null;

        try {
            $result = $whatsApp->share($mealPlan, $request->user(), $phone);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('meal-plans.show', $mealPlan)
                ->with('error', $exception->getMessage())
                ->withInput();
        }

        if ($result->isQuick()) {
            return redirect()
                ->route('meal-plans.show', $mealPlan)
                ->with('success', 'Enlace de WhatsApp listo. Ábrelo para enviar el plan desde tu dispositivo.')
                ->with('whatsapp_url', $result->waUrl);
        }

        return redirect()
            ->route('meal-plans.show', $mealPlan)
            ->with('success', 'El envío por WhatsApp Cloud API se agregó a la cola. El estado se actualizará en “Envíos WhatsApp”.');
    }
}
