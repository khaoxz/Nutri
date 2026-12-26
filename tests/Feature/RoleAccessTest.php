<?php

use App\Models\AnthropometryLog;
use App\Models\Contact;
use App\Models\MealPlan;
use App\Models\Patient;
use App\Models\User;
use App\Models\WhatsAppLog;

test('guests are redirected to login from protected sections', function () {
    $this->get(route('patients.index'))->assertRedirect(route('login'));
    $this->get(route('contacts.index'))->assertRedirect(route('login'));
    $this->get(route('meal-plans.index'))->assertRedirect(route('login'));
    $this->get(route('whatsapp-logs.index'))->assertRedirect(route('login'));
    $this->get(route('settings.edit'))->assertRedirect(route('login'));
});

test('assistants can consult patients but cannot manage clinical records', function () {
    $assistant = User::factory()->assistant()->create();
    $patient = Patient::factory()->create();

    $this->actingAs($assistant)->get(route('patients.index'))->assertOk();
    $this->actingAs($assistant)->get(route('patients.show', $patient))->assertOk();

    $this->actingAs($assistant)->get(route('patients.create'))->assertForbidden();
    $this->actingAs($assistant)->post(route('patients.store'), [])->assertForbidden();
    $this->actingAs($assistant)->get(route('patients.edit', $patient))->assertForbidden();
    $this->actingAs($assistant)->put(route('patients.update', $patient), [])->assertForbidden();
    $this->actingAs($assistant)->delete(route('patients.destroy', $patient))->assertForbidden();
});

test('assistants manage contacts and follow-ups but cannot delete or convert them', function () {
    $assistant = User::factory()->assistant()->create();
    $contact = Contact::factory()->lead()->create();

    $this->actingAs($assistant)->get(route('contacts.index'))->assertOk();
    $this->actingAs($assistant)->get(route('contacts.create'))->assertOk();
    $this->actingAs($assistant)->get(route('contacts.edit', $contact))->assertOk();

    $this->actingAs($assistant)->post(route('contacts.store'), [
        'full_name' => 'Prospecto Nuevo',
        'phone' => '+52 55 1111 2222',
        'kind' => 'lead',
        'status' => 'following_up',
    ])->assertRedirect(route('contacts.index'));

    $this->actingAs($assistant)->delete(route('contacts.destroy', $contact))->assertForbidden();
    $this->actingAs($assistant)->post(route('contacts.convert', $contact))->assertForbidden();
});

test('assistants can record anthropometry and delete only their own measurements', function () {
    $assistant = User::factory()->assistant()->create();
    $nutritionist = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['height_cm' => 170]);

    $this->actingAs($assistant)->post(route('patients.anthropometry-logs.store', $patient), [
        'measured_at' => today()->toDateString(),
        'weight_kg' => 70,
    ])->assertRedirect(route('patients.show', $patient));

    $ownLog = AnthropometryLog::query()->where('user_id', $assistant->id)->firstOrFail();

    $otherLog = $patient->anthropometryLogs()->create([
        'user_id' => $nutritionist->id,
        'measured_at' => today()->subDay()->toDateString(),
        'weight_kg' => 71,
    ]);

    $this->actingAs($assistant)
        ->delete(route('patients.anthropometry-logs.destroy', [$patient, $otherLog]))
        ->assertForbidden();

    $this->actingAs($assistant)
        ->delete(route('patients.anthropometry-logs.destroy', [$patient, $ownLog]))
        ->assertRedirect(route('patients.show', $patient));

    expect(AnthropometryLog::find($ownLog->id))->toBeNull();
});

test('assistants have read-only access to meal plans and WhatsApp logs', function () {
    $assistant = User::factory()->assistant()->create();
    $plan = MealPlan::factory()->create();
    $failedLog = WhatsAppLog::factory()->failed()->create();

    $this->actingAs($assistant)->get(route('meal-plans.index'))->assertOk();
    $this->actingAs($assistant)->get(route('meal-plans.show', $plan))->assertOk();

    $this->actingAs($assistant)->get(route('meal-plans.create'))->assertForbidden();
    $this->actingAs($assistant)->post(route('meal-plans.store'), [])->assertForbidden();
    $this->actingAs($assistant)->get(route('meal-plans.edit', $plan))->assertForbidden();
    $this->actingAs($assistant)->put(route('meal-plans.update', $plan), [])->assertForbidden();
    $this->actingAs($assistant)->delete(route('meal-plans.destroy', $plan))->assertForbidden();
    $this->actingAs($assistant)->get(route('meal-plans.pdf.show', $plan))->assertForbidden();
    $this->actingAs($assistant)->post(route('meal-plans.pdf.regenerate', $plan))->assertForbidden();
    $this->actingAs($assistant)->post(route('meal-plans.whatsapp', $plan), [])->assertForbidden();

    $this->actingAs($assistant)->get(route('whatsapp-logs.index'))->assertOk();
    $this->actingAs($assistant)->post(route('whatsapp-logs.retry', $failedLog))->assertForbidden();
});

test('assistants cannot access clinic settings', function () {
    $assistant = User::factory()->assistant()->create();

    $this->actingAs($assistant)->get(route('settings.edit'))->assertForbidden();
    $this->actingAs($assistant)->put(route('settings.update'), [])->assertForbidden();
});

test('admins and nutritionists have full access', function (string $role) {
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)->get(route('patients.create'))->assertOk();
    $this->actingAs($user)->get(route('meal-plans.create'))->assertOk();
    $this->actingAs($user)->get(route('settings.edit'))->assertOk();
})->with(['admin', 'nutritionist']);
