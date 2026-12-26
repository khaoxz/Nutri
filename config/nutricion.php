<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datos del consultorio (valores por defecto)
    |--------------------------------------------------------------------------
    |
    | Estos valores se usan como respaldo. El panel "Configuración" guarda
    | los cambios en la tabla `settings` y tiene prioridad sobre el .env.
    |
    */

    'clinic' => [
        'name' => env('CLINIC_NAME', 'NutriDesk'),
        'tagline' => env('CLINIC_TAGLINE', 'Consultorio de Nutrición'),
        'phone' => env('CLINIC_PHONE', '+52 55 1234 5678'),
        'address' => env('CLINIC_ADDRESS', 'Av. Insurgentes Sur 1234, CDMX'),
        'email' => env('CLINIC_EMAIL', 'hola@nutridesk.mx'),
        'nutritionist_name' => env('CLINIC_NUTRITIONIST', 'Dra. Renata Morales'),
        'nutritionist_license' => env('CLINIC_LICENSE', 'Céd. Prof. 12345678'),
    ],

    'pdf' => [
        'disk' => env('NUTRICION_PDF_DISK', 'local'),
        'link_days' => (int) env('NUTRICION_PDF_LINK_DAYS', 14),
        'validity_days' => (int) env('NUTRICION_PLAN_VALIDITY_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp
    |--------------------------------------------------------------------------
    |
    | mode: "quick" genera un enlace wa.me (sin credenciales) y "cloud" envía
    | el documento mediante WhatsApp Cloud API desde un Job en cola.
    |
    */

    'whatsapp' => [
        'mode' => env('WHATSAPP_MODE', 'quick'),

        'cloud' => [
            'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
            'template' => env('WHATSAPP_TEMPLATE'),
            'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'es_MX'),
            'webhook_verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
            'app_secret' => env('WHATSAPP_APP_SECRET'),
        ],
    ],

];
