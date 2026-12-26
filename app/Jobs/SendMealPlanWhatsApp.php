<?php

namespace App\Jobs;

use App\Models\MealPlan;
use App\Models\WhatsAppLog;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SendMealPlanWhatsApp implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    /**
     * @var list<int>
     */
    public array $backoff = [15, 60, 180];

    public function __construct(public int $logId) {}

    public function handle(WhatsAppService $whatsApp): void
    {
        $log = WhatsAppLog::query()->with('mealPlan.patient')->find($this->logId);

        if ($log === null || in_array($log->status, ['sent', 'delivered'], true)) {
            return;
        }

        $plan = $log->mealPlan;

        if (! $plan instanceof MealPlan) {
            $log->update([
                'status' => 'failed',
                'error' => 'El plan asociado ya no existe.',
            ]);

            return;
        }

        try {
            $whatsApp->deliverViaCloud($log, $plan);
        } catch (Throwable $exception) {
            $log->update([
                'status' => 'failed',
                'error' => Str::limit($exception->getMessage(), 500),
            ]);

            Log::error('Envío de plan por WhatsApp Cloud API falló', [
                'whatsapp_log_id' => $log->id,
                'meal_plan_id' => $plan->id,
                'exception' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        WhatsAppLog::query()
            ->whereKey($this->logId)
            ->whereNotIn('status', ['sent', 'delivered'])
            ->update([
                'status' => 'failed',
                'error' => Str::limit($exception?->getMessage() ?? 'El envío falló tras varios intentos.', 500),
            ]);
    }
}
