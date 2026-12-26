<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Resuelve la configuración del consultorio: primero la tabla `settings`
 * (editable desde el panel) y como respaldo `config/nutricion.php` (.env).
 */
class ClinicSettings
{
    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'clinic_name' => 'nutricion.clinic.name',
        'clinic_tagline' => 'nutricion.clinic.tagline',
        'clinic_phone' => 'nutricion.clinic.phone',
        'clinic_address' => 'nutricion.clinic.address',
        'clinic_email' => 'nutricion.clinic.email',
        'nutritionist_name' => 'nutricion.clinic.nutritionist_name',
        'nutritionist_license' => 'nutricion.clinic.nutritionist_license',
    ];

    public const DEFAULT_DISCLAIMER = 'Este plan alimentario es una herramienta de orientación nutricional personalizada y no sustituye la valoración, diagnóstico ni tratamiento médico. No suspendas medicamentos ni ignores síntomas. Si presentas dolor de pecho, dificultad para respirar, desmayos, sangrado importante, fiebre alta persistente o cualquier urgencia, acude de inmediato a servicios de emergencia o llama al 911.';

    /**
     * @return array{name: string, tagline: string, phone: string, address: string, email: string, nutritionist_name: string, nutritionist_license: string}
     */
    public function clinic(): array
    {
        return [
            'name' => $this->get('clinic_name'),
            'tagline' => $this->get('clinic_tagline'),
            'phone' => $this->get('clinic_phone'),
            'address' => $this->get('clinic_address'),
            'email' => $this->get('clinic_email'),
            'nutritionist_name' => $this->get('nutritionist_name'),
            'nutritionist_license' => $this->get('nutritionist_license'),
        ];
    }

    public function get(string $key): string
    {
        $default = match ($key) {
            'whatsapp_mode' => (string) config('nutricion.whatsapp.mode', 'quick'),
            'pdf_link_days' => (string) config('nutricion.pdf.link_days', 14),
            'plan_validity_days' => (string) config('nutricion.pdf.validity_days', 30),
            'disclaimer' => self::DEFAULT_DISCLAIMER,
            'clinic_logo_path' => '',
            default => (string) config(self::DEFAULTS[$key] ?? $key, ''),
        };

        return (string) Setting::value($key, $default);
    }

    public function whatsappMode(): string
    {
        $mode = $this->get('whatsapp_mode');

        return in_array($mode, ['quick', 'cloud'], true) ? $mode : 'quick';
    }

    public function pdfLinkDays(): int
    {
        return max(1, min(90, (int) $this->get('pdf_link_days')));
    }

    public function validityDays(): int
    {
        return max(1, min(365, (int) $this->get('plan_validity_days')));
    }

    public function disclaimer(): string
    {
        return $this->get('disclaimer');
    }

    public function logoPath(): ?string
    {
        $path = $this->get('clinic_logo_path');

        return $path !== '' ? $path : null;
    }

    public function logoUrl(): ?string
    {
        $path = $this->logoPath();

        if ($path === null || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return route('branding.logo', ['v' => substr((string) md5($path), 0, 8)]);
    }

    public function logoDataUri(): ?string
    {
        $path = $this->logoPath();

        if ($path === null || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $mime = $disk->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) $disk->get($path));
    }

    /**
     * @param  array<string, string|int|null>  $values
     */
    public function update(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::store($key, $value === null ? null : (string) $value);
        }
    }
}
