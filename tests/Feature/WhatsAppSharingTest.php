<?php

use App\Contracts\WhatsAppGateway;
use App\Jobs\SendMealPlanWhatsApp;
use App\Models\MealPlan;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsAppLog;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

function fakeWhatsAppGateway(?string $messageId = 'wamid.TEST-123', ?Throwable $exception = null): WhatsAppGateway
{
    return new class($messageId, $exception) implements WhatsAppGateway
    {
        public function __construct(private ?string $messageId, private ?Throwable $exception) {}

        public function sendDocument(WhatsAppLog $log, MealPlan $plan, string $link, string $filename): string
        {
            if ($this->exception !== null) {
                throw $this->exception;
            }

            return (string) $this->messageId;
        }

        public function isConfigured(): bool
        {
            return true;
        }
    };
}

test('quick mode generates a wa.me link and logs the send as sent', function () {
    Storage::fake('local');

    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['phone' => '+525512345678', 'full_name' => 'María Fernanda López']);
    $plan = MealPlan::factory()->active()->create(['patient_id' => $patient->id, 'title' => 'Plan de descenso de peso']);
    $plan->items()->create([
        'day_number' => 1,
        'meal_type' => 'breakfast',
        'food' => 'Omelette de huevo con espinaca',
        'calories' => 190,
        'protein_g' => 16,
        'carbs_g' => 2.5,
        'fat_g' => 13,
    ]);

    Setting::store('whatsapp_mode', 'quick');

    $response = $this->actingAs($user)
        ->post(route('meal-plans.whatsapp', $plan), ['phone' => '+52 55 1234 5678']);

    $response->assertRedirect(route('meal-plans.show', $plan));
    $response->assertSessionHas('success');
    $response->assertSessionHas('whatsapp_url');

    $waUrl = session('whatsapp_url');
    $log = WhatsAppLog::query()->latest('id')->firstOrFail();

    expect($waUrl)->toStartWith('https://wa.me/525512345678?text=');
    expect(rawurldecode($waUrl))->toContain('Hola María')
        ->and(rawurldecode($waUrl))->toContain('Plan de descenso de peso')
        ->and(rawurldecode($waUrl))->toContain('/meal-plans/'.$plan->id.'/pdf/public?expires=');

    expect($log->mode)->toBe('quick');
    expect($log->status)->toBe('sent');
    expect($log->phone)->toBe('+525512345678');
    expect($log->user_id)->toBe($user->id);
    expect($log->sent_at)->not->toBeNull();
    expect($log->message)->toContain('/meal-plans/'.$plan->id.'/pdf/public?expires=')
        ->and($log->message)->toContain('Hola María');

    $plan->refresh();
    expect($plan->pdf_path)->not->toBeNull();
    Storage::disk('local')->assertExists($plan->pdf_path);
    expect($plan->sent_at)->not->toBeNull();
});

test('quick mode humanizes ten digit mexican numbers with the country code', function () {
    Storage::fake('local');

    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['phone' => '+525512345678']);
    $plan = MealPlan::factory()->active()->create(['patient_id' => $patient->id]);

    $response = $this->actingAs($user)->post(route('meal-plans.whatsapp', $plan), ['phone' => '55 1234 5678']);

    $response->assertRedirect(route('meal-plans.show', $plan));
    expect(WhatsAppLog::query()->latest('id')->firstOrFail()->phone)->toBe('+525512345678');
    expect(session('whatsapp_url'))->toStartWith('https://wa.me/525512345678?text=');
});

test('cloud mode queues the send and logs it as queued', function () {
    Storage::fake('local');
    Queue::fake();

    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['phone' => '+525598765432']);
    $plan = MealPlan::factory()->active()->create(['patient_id' => $patient->id]);

    Setting::store('whatsapp_mode', 'cloud');

    $response = $this->actingAs($user)
        ->post(route('meal-plans.whatsapp', $plan), ['phone' => '+525598765432']);

    $response->assertRedirect(route('meal-plans.show', $plan));
    $response->assertSessionHas('success');
    $response->assertSessionMissing('whatsapp_url');

    $log = WhatsAppLog::query()->latest('id')->firstOrFail();

    expect($log->mode)->toBe('cloud');
    expect($log->status)->toBe('queued');
    expect($log->provider_message_id)->toBeNull();
    expect($log->message)->toContain('Hola');

    Queue::assertPushed(SendMealPlanWhatsApp::class, fn (SendMealPlanWhatsApp $job): bool => $job->logId === $log->id);
});

test('the queued job marks the log as sent when the gateway succeeds', function () {
    Storage::fake('local');

    $patient = Patient::factory()->create(['phone' => '+525511112222']);
    $plan = MealPlan::factory()->active()->create(['patient_id' => $patient->id]);
    $plan->items()->create([
        'day_number' => 1,
        'meal_type' => 'lunch',
        'food' => 'Tacos de carne asada',
        'calories' => 320,
        'protein_g' => 28,
        'carbs_g' => 26,
        'fat_g' => 13,
    ]);
    $log = WhatsAppLog::factory()->queued()->create([
        'meal_plan_id' => $plan->id,
        'patient_id' => $patient->id,
    ]);

    $this->app->instance(WhatsAppGateway::class, fakeWhatsAppGateway('wamid.SUCCESS-001'));

    (new SendMealPlanWhatsApp($log->id))->handle(app(WhatsAppService::class));

    $log->refresh();
    $plan->refresh();

    expect($log->status)->toBe('sent');
    expect($log->provider_message_id)->toBe('wamid.SUCCESS-001');
    expect($log->error)->toBeNull();
    expect($log->sent_at)->not->toBeNull();
    expect($plan->sent_at)->not->toBeNull();
    expect($plan->pdf_path)->not->toBeNull();
    Storage::disk('local')->assertExists($plan->pdf_path);
});

test('the queued job marks the log as failed when the gateway throws', function () {
    Storage::fake('local');

    $patient = Patient::factory()->create();
    $plan = MealPlan::factory()->active()->create(['patient_id' => $patient->id]);
    $plan->items()->create([
        'day_number' => 1,
        'meal_type' => 'lunch',
        'food' => 'Ensalada de atún',
        'calories' => 300,
        'protein_g' => 30,
        'carbs_g' => 20,
        'fat_g' => 10,
    ]);
    $log = WhatsAppLog::factory()->queued()->create([
        'meal_plan_id' => $plan->id,
        'patient_id' => $patient->id,
    ]);

    $this->app->instance(
        WhatsAppGateway::class,
        fakeWhatsAppGateway(exception: new RuntimeException('Plantilla no aprobada por Meta.')),
    );

    try {
        (new SendMealPlanWhatsApp($log->id))->handle(app(WhatsAppService::class));
    } catch (RuntimeException) {
        // El Job relanza la excepción para que la cola aplique reintentos.
    }

    $log->refresh();

    expect($log->status)->toBe('failed');
    expect($log->error)->toContain('Plantilla no aprobada por Meta.');
    expect($log->provider_message_id)->toBeNull();
});

test('a failed cloud log can be retried and is queued again', function () {
    Queue::fake();

    $user = User::factory()->nutritionist()->create();
    $log = WhatsAppLog::factory()->failed()->create();

    $this->actingAs($user)
        ->from(route('whatsapp-logs.index'))
        ->post(route('whatsapp-logs.retry', $log))
        ->assertRedirect(route('whatsapp-logs.index'))
        ->assertSessionHas('success');

    $log->refresh();
    expect($log->status)->toBe('queued');
    expect($log->error)->toBeNull();
    Queue::assertPushed(SendMealPlanWhatsApp::class, fn (SendMealPlanWhatsApp $job): bool => $job->logId === $log->id);
});

test('only failed cloud logs can be retried', function () {
    Queue::fake();

    $user = User::factory()->nutritionist()->create();
    $log = WhatsAppLog::factory()->delivered()->create();

    $this->actingAs($user)
        ->from(route('whatsapp-logs.index'))
        ->post(route('whatsapp-logs.retry', $log))
        ->assertForbidden();

    expect($log->refresh()->status)->toBe('delivered');
    Queue::assertNothingPushed();
});

test('the WhatsApp logs index can be filtered by status and search term', function () {
    $user = User::factory()->nutritionist()->create();
    WhatsAppLog::factory()->failed()->create(['phone' => '+525500000001']);
    WhatsAppLog::factory()->delivered()->create(['phone' => '+525500000002']);

    $this->actingAs($user)
        ->get(route('whatsapp-logs.index', ['status' => 'failed']))
        ->assertOk()
        ->assertSee('+525500000001')
        ->assertDontSee('+525500000002');

    $this->actingAs($user)
        ->get(route('whatsapp-logs.index', ['q' => '0000002']))
        ->assertOk()
        ->assertSee('+525500000002')
        ->assertDontSee('+525500000001');
});

test('the WhatsApp webhook verification echoes the challenge only with the right token', function () {
    config(['nutricion.whatsapp.cloud.webhook_verify_token' => 'token-nutridesk']);

    $this->get(route('webhooks.whatsapp.verify', [
        'hub_mode' => 'subscribe',
        'hub_verify_token' => 'token-nutridesk',
        'hub_challenge' => '987654321',
    ]))->assertOk()->assertSeeText('987654321');

    $this->get(route('webhooks.whatsapp.verify', [
        'hub_mode' => 'subscribe',
        'hub_verify_token' => 'token-incorrecto',
        'hub_challenge' => '987654321',
    ]))->assertForbidden();
});

test('the WhatsApp webhook updates delivery status with a valid signature', function () {
    config(['nutricion.whatsapp.cloud.app_secret' => 's3cr3t-nutridesk']);

    $log = WhatsAppLog::factory()->sent()->create(['provider_message_id' => 'wamid.ABC123']);
    $payload = json_encode([
        'object' => 'whatsapp_business_account',
        'entry' => [[
            'id' => '123456',
            'changes' => [[
                'field' => 'messages',
                'value' => [
                    'messaging_product' => 'whatsapp',
                    'statuses' => [[
                        'id' => 'wamid.ABC123',
                        'status' => 'delivered',
                        'timestamp' => (string) now()->timestamp,
                    ]],
                ],
            ]],
        ]],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $signature = 'sha256='.hash_hmac('sha256', $payload, 's3cr3t-nutridesk');

    $this->call('POST', route('webhooks.whatsapp.receive'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $signature,
    ], $payload)->assertOk();

    $log->refresh();
    expect($log->status)->toBe('delivered');
    expect($log->delivered_at)->not->toBeNull();
});

test('the WhatsApp webhook rejects requests with an invalid signature', function () {
    config(['nutricion.whatsapp.cloud.app_secret' => 's3cr3t-nutridesk']);

    $log = WhatsAppLog::factory()->sent()->create(['provider_message_id' => 'wamid.XYZ789']);
    $payload = json_encode([
        'entry' => [[
            'changes' => [[
                'value' => [
                    'statuses' => [[
                        'id' => 'wamid.XYZ789',
                        'status' => 'failed',
                        'errors' => [['title' => 'Número inválido']],
                    ]],
                ],
            ]],
        ]],
    ]);

    $this->call('POST', route('webhooks.whatsapp.receive'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalida',
    ], $payload)->assertForbidden();

    expect($log->refresh()->status)->toBe('sent');
});

test('a failed status reported by the webhook stores the provider error', function () {
    config(['nutricion.whatsapp.cloud.app_secret' => 's3cr3t-nutridesk']);

    $log = WhatsAppLog::factory()->sent()->create(['provider_message_id' => 'wamid.ERR000']);
    $payload = json_encode([
        'entry' => [[
            'changes' => [[
                'value' => [
                    'statuses' => [[
                        'id' => 'wamid.ERR000',
                        'status' => 'failed',
                        'errors' => [['title' => 'El número de destino no es válido']],
                    ]],
                ],
            ]],
        ]],
    ]);

    $signature = 'sha256='.hash_hmac('sha256', $payload, 's3cr3t-nutridesk');

    $this->call('POST', route('webhooks.whatsapp.receive'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $signature,
    ], $payload)->assertOk();

    $log->refresh();
    expect($log->status)->toBe('failed');
    expect($log->error)->toBe('El número de destino no es válido');
});
