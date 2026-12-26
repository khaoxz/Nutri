<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ContactConversionController extends Controller
{
    /**
     * Convierte un prospecto o referido en paciente y enlaza ambos registros.
     */
    public function store(Request $request, Contact $contact): RedirectResponse
    {
        Gate::authorize('convert', $contact);

        $patient = DB::transaction(function () use ($request, $contact): Patient {
            $patient = Patient::create([
                'user_id' => $request->user()->id,
                'full_name' => $contact->full_name,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'objective' => 'maintenance',
                'activity_level' => 'moderate',
                'status' => 'active',
                'medical_notes' => $contact->notes,
                'emergency_contact_name' => $contact->kind === 'emergency' ? $contact->full_name : null,
                'emergency_contact_phone' => $contact->kind === 'emergency' ? $contact->phone : null,
            ]);

            $contact->update([
                'patient_id' => $patient->id,
                'status' => 'patient',
                'next_follow_up_at' => null,
            ]);

            return $patient;
        });

        return redirect()
            ->route('patients.show', $patient)
            ->with('success', "{$contact->full_name} ahora es paciente. Completa su ficha clínica y captura su primera medición.");
    }
}
