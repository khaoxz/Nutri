<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * Webhook de WhatsApp Cloud API para verificación y estados de entrega.
 */
class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = (string) $request->query('hub_mode', '');
        $token = (string) $request->query('hub_verify_token', '');
        $challenge = (string) $request->query('hub_challenge', '');
        $expected = (string) config('nutricion.whatsapp.cloud.webhook_verify_token');

        if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        abort(403);
    }

    public function receive(Request $request): Response
    {
        $secret = (string) config('nutricion.whatsapp.cloud.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || ! hash_equals($expected, $signature)) {
            abort(403);
        }

        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['statuses'] ?? [] as $status) {
                    $this->applyStatus($status);
                }
            }
        }

        return response('ok', 200);
    }

    /**
     * @param  array<string, mixed>  $status
     */
    private function applyStatus(array $status): void
    {
        $providerId = $status['id'] ?? null;
        $state = $status['status'] ?? null;

        if (! is_string($providerId) || $providerId === '' || ! is_string($state)) {
            return;
        }

        $log = WhatsAppLog::query()->where('provider_message_id', $providerId)->first();

        if ($log === null) {
            return;
        }

        $timestamp = isset($status['timestamp']) ? Carbon::createFromTimestamp((int) $status['timestamp']) : now();

        match ($state) {
            'sent' => $log->status === 'queued'
                ? $log->update(['status' => 'sent', 'sent_at' => $log->sent_at ?? $timestamp])
                : null,
            'delivered', 'read' => $log->update([
                'status' => 'delivered',
                'delivered_at' => $log->delivered_at ?? $timestamp,
            ]),
            'failed' => $log->update([
                'status' => 'failed',
                'error' => $status['errors'][0]['title'] ?? $status['errors'][0]['message'] ?? 'WhatsApp reportó un error de entrega.',
            ]),
            default => null,
        };
    }
}
