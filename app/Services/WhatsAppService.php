<?php

namespace App\Services;

use App\Contracts\WhatsAppGateway;
use App\Jobs\SendMealPlanWhatsApp;
use App\Models\MealPlan;
use App\Models\User;
use App\Models\WhatsAppLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WhatsAppService
{
    public function __construct(
        private PdfMealPlanService $pdfs,
        private ClinicSettings $settings,
        private WhatsAppGateway $gateway,
    ) {}

    /**
     * Comparte el plan por WhatsApp según el modo configurado.
     */
    public function share(MealPlan $plan, ?User $actor = null, ?string $phone = null): WhatsAppShareResult
    {
        $plan->loadMissing('patient');

        $phone = $this->normalizePhone($phone ?: $plan->patient->phone);
        $this->assertValidPhone($phone);

        $mode = $this->settings->whatsappMode();

        $this->pdfs->generate($plan, force: true);

        $link = $this->signedPdfLink($plan);

        if ($mode === 'quick') {
            $message = $this->quickMessage($plan, $link);
            $waUrl = 'https://wa.me/'.preg_replace('/\D+/', '', $phone).'?text='.rawurlencode($message);

            $log = WhatsAppLog::create([
                'meal_plan_id' => $plan->id,
                'patient_id' => $plan->patient_id,
                'user_id' => $actor?->id,
                'phone' => $phone,
                'mode' => 'quick',
                'status' => 'sent',
                'message' => $message,
                'sent_at' => now(),
            ]);

            $plan->forceFill(['sent_at' => now()])->save();

            return new WhatsAppShareResult(mode: 'quick', status: 'sent', log: $log, waUrl: $waUrl);
        }

        $log = WhatsAppLog::create([
            'meal_plan_id' => $plan->id,
            'patient_id' => $plan->patient_id,
            'user_id' => $actor?->id,
            'phone' => $phone,
            'mode' => 'cloud',
            'status' => 'queued',
            'message' => $this->captionMessage($plan),
        ]);

        SendMealPlanWhatsApp::dispatch($log->id);

        return new WhatsAppShareResult(mode: 'cloud', status: 'queued', log: $log);
    }

    /**
     * Reintenta un envío fallido por Cloud API.
     */
    public function retry(WhatsAppLog $log): WhatsAppShareResult
    {
        if ($log->mode !== 'cloud' || $log->status !== 'failed') {
            throw new InvalidArgumentException('Solo se pueden reintentar envíos fallidos por WhatsApp Cloud API.');
        }

        $log->update(['status' => 'queued', 'error' => null]);

        SendMealPlanWhatsApp::dispatch($log->id);

        return new WhatsAppShareResult(mode: 'cloud', status: 'queued', log: $log);
    }

    /**
     * Ejecuta el envío real por Cloud API. Lo invoca el Job en cola.
     */
    public function deliverViaCloud(WhatsAppLog $log, MealPlan $plan): void
    {
        $plan->loadMissing('patient');

        $this->pdfs->ensure($plan);

        $filename = $this->pdfs->filename($plan);
        $link = $this->signedPdfLink($plan);

        $providerMessageId = $this->gateway->sendDocument($log, $plan, $link, $filename);

        $log->forceFill([
            'status' => 'sent',
            'provider_message_id' => $providerMessageId,
            'error' => null,
            'sent_at' => now(),
        ])->save();

        $plan->forceFill(['sent_at' => now()])->save();
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return $digits === '' ? '' : '+'.$digits;
    }

    public function assertValidPhone(string $phone): void
    {
        if (! preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            throw new InvalidArgumentException('El teléfono debe estar en formato E.164 (por ejemplo +5215512345678).');
        }
    }

    public function signedPdfLink(MealPlan $plan): string
    {
        return URL::temporarySignedRoute(
            'meal-plans.pdf.public',
            Carbon::now()->addDays($this->settings->pdfLinkDays()),
            ['mealPlan' => $plan->id],
        );
    }

    public function quickMessage(MealPlan $plan, string $link): string
    {
        return $this->captionMessage($plan)."\n\nPuedes consultar tu plan aquí: ".$link;
    }

    public function captionMessage(MealPlan $plan): string
    {
        $firstName = Str::of($plan->patient->full_name)->explode(' ')->first();
        $clinicName = $this->settings->clinic()['name'];

        return sprintf(
            'Hola %s, te comparto tu plan de alimentación "%s" de %s, vigente del %s al %s. Cualquier duda, escríbenos por este medio.',
            $firstName,
            $plan->title,
            $clinicName,
            $plan->start_date->format('d/m/Y'),
            $plan->end_date->format('d/m/Y'),
        );
    }
}
