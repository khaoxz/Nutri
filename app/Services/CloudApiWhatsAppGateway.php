<?php

namespace App\Services;

use App\Contracts\WhatsAppGateway;
use App\Models\MealPlan;
use App\Models\WhatsAppLog;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Envía el PDF mediante WhatsApp Cloud API (Meta Graph API).
 *
 * - Sin plantilla: sube el PDF como media y envía un mensaje `document`.
 * - Con plantilla (`WHATSAPP_TEMPLATE`): envía una plantilla aprobada con
 *   encabezado de documento (enlace firmado) y parámetros de cuerpo.
 */
class CloudApiWhatsAppGateway implements WhatsAppGateway
{
    public function __construct(private PdfMealPlanService $pdfs) {}

    public function sendDocument(WhatsAppLog $log, MealPlan $plan, string $link, string $filename): string
    {
        $config = config('nutricion.whatsapp.cloud');

        if (! $this->isConfigured()) {
            throw new RuntimeException('WhatsApp Cloud API no está configurado (revisa WHATSAPP_PHONE_NUMBER_ID y WHATSAPP_ACCESS_TOKEN).');
        }

        $baseUrl = sprintf('https://graph.facebook.com/%s/%s', $config['api_version'], $config['phone_number_id']);
        $to = ltrim($log->phone, '+');

        if (! empty($config['template'])) {
            return $this->sendTemplate($baseUrl, $config, $to, $plan, $link, $filename, (string) $log->message);
        }

        $pdfPath = $this->pdfs->ensure($plan);
        $pdfContents = (string) Storage::disk($this->pdfs->disk())->get($pdfPath);

        $upload = $this->client()
            ->attach('file', $pdfContents, $filename, ['Content-Type' => 'application/pdf'])
            ->post($baseUrl.'/media', [
                'messaging_product' => 'whatsapp',
                'type' => 'application/pdf',
            ]);

        if ($upload->failed() || ! $upload->json('id')) {
            throw new RuntimeException('No se pudo subir el PDF a WhatsApp: '.($upload->json('error.message') ?? $upload->body()));
        }

        $response = $this->client()->post($baseUrl.'/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'document',
            'document' => [
                'id' => $upload->json('id'),
                'filename' => $filename,
                'caption' => (string) $log->message,
            ],
        ]);

        return $this->providerMessageId($response);
    }

    public function isConfigured(): bool
    {
        $config = config('nutricion.whatsapp.cloud');

        return filled($config['phone_number_id'] ?? null) && filled($config['access_token'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function sendTemplate(string $baseUrl, array $config, string $to, MealPlan $plan, string $link, string $filename, string $caption): string
    {
        $response = $this->client()->post($baseUrl.'/messages', [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $config['template'],
                'language' => ['code' => $config['template_language']],
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'document',
                                'document' => [
                                    'link' => $link,
                                    'filename' => $filename,
                                ],
                            ],
                        ],
                    ],
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $plan->patient->full_name],
                            ['type' => 'text', 'text' => $plan->title],
                        ],
                    ],
                ],
            ],
        ]);

        return $this->providerMessageId($response);
    }

    private function client(): PendingRequest
    {
        return Http::withToken((string) config('nutricion.whatsapp.cloud.access_token'))
            ->acceptJson()
            ->timeout(30)
            ->connectTimeout(10);
    }

    private function providerMessageId(Response $response): string
    {
        if ($response->failed()) {
            $message = $response->json('error.message') ?? $response->body();
            throw new RuntimeException('WhatsApp Cloud API respondió con error: '.$message);
        }

        $messageId = $response->json('messages.0.id');

        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('WhatsApp Cloud API no devolvió el ID del mensaje.');
        }

        return $messageId;
    }
}
