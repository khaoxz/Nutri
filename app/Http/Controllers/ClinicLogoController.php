<?php

namespace App\Http\Controllers;

use App\Services\ClinicSettings;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClinicLogoController extends Controller
{
    /**
     * Sirve el logo del consultorio desde el disco público.
     *
     * En Vercel el disco público vive en /tmp (no es accesible por URL directa),
     * por lo que el logo se entrega mediante esta ruta pública.
     */
    public function __invoke(ClinicSettings $settings): StreamedResponse
    {
        $path = $settings->logoPath();

        abort_if($path === null || ! Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
