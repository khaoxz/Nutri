<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnthropometryLogRequest;
use App\Models\AnthropometryLog;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnthropometryLogController extends Controller
{
    public function store(AnthropometryLogRequest $request, Patient $patient): RedirectResponse
    {
        $patient->anthropometryLogs()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('patients.show', $patient)
            ->with('success', 'Medición registrada y añadida al historial antropométrico.');
    }

    public function destroy(Request $request, Patient $patient, AnthropometryLog $log): RedirectResponse
    {
        abort_unless($log->patient_id === $patient->id, 404);

        Gate::authorize('deleteAnthropometry', [$patient, $log]);

        $log->delete();

        return redirect()
            ->route('patients.show', $patient)
            ->with('success', 'Medición eliminada del historial.');
    }
}
