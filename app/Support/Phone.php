<?php

namespace App\Support;

class Phone
{
    /**
     * Normaliza a E.164. Si recibe 10 dígitos (formato nacional MX) agrega +52.
     */
    public static function toE164(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 10) {
            $digits = '52'.$digits;
        }

        return '+'.$digits;
    }

    /**
     * Formato legible para México (+52 55 1234 5678); otros países se muestran tal cual.
     */
    public static function pretty(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '52')) {
            return sprintf('+52 %s %s %s', substr($digits, 2, 2), substr($digits, 4, 4), substr($digits, 8, 4));
        }

        return $value;
    }
}
