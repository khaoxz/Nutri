<?php

namespace App\Contracts;

use App\Models\MealPlan;
use App\Models\WhatsAppLog;

interface WhatsAppGateway
{
    /**
     * Envía el documento del plan al teléfono del log y devuelve el ID del proveedor.
     *
     * @param  string  $link  URL pública firmada del PDF (para encabezado de plantilla)
     * @param  string  $filename  Nombre del archivo PDF
     */
    public function sendDocument(WhatsAppLog $log, MealPlan $plan, string $link, string $filename): string;

    /**
     * Indica si el gateway tiene credenciales completas para operar.
     */
    public function isConfigured(): bool;
}
