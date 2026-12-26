<?php

namespace App\Http\Controllers;

use App\Contracts\WhatsAppGateway;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use App\Services\ClinicSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(ClinicSettings $settings, WhatsAppGateway $gateway): View
    {
        Gate::authorize('viewAny', Setting::class);

        return view('settings.edit', [
            'settings' => $settings,
            'values' => [
                'clinic_name' => $settings->get('clinic_name'),
                'clinic_tagline' => $settings->get('clinic_tagline'),
                'clinic_phone' => $settings->get('clinic_phone'),
                'clinic_address' => $settings->get('clinic_address'),
                'clinic_email' => $settings->get('clinic_email'),
                'nutritionist_name' => $settings->get('nutritionist_name'),
                'nutritionist_license' => $settings->get('nutritionist_license'),
                'whatsapp_mode' => $settings->whatsappMode(),
                'pdf_link_days' => (string) $settings->pdfLinkDays(),
                'plan_validity_days' => (string) $settings->validityDays(),
                'disclaimer' => $settings->disclaimer(),
            ],
            'logoUrl' => $settings->logoUrl(),
            'cloudConfigured' => $gateway->isConfigured(),
        ]);
    }

    public function update(SettingRequest $request, ClinicSettings $settings): RedirectResponse
    {
        Gate::authorize('update', Setting::class);

        $settings->update($request->safe()->except(['logo', 'remove_logo']));

        $currentLogo = $settings->logoPath();

        if ($request->hasFile('logo')) {
            $newPath = $request->file('logo')->store('clinic-logos', 'public');

            if ($currentLogo !== null) {
                Storage::disk('public')->delete($currentLogo);
            }

            $settings->update(['clinic_logo_path' => $newPath]);
        } elseif ($request->boolean('remove_logo') && $currentLogo !== null) {
            Storage::disk('public')->delete($currentLogo);
            $settings->update(['clinic_logo_path' => '']);
        }

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Configuración del consultorio guardada.');
    }
}
