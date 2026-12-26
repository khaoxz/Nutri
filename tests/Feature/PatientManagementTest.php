<?php

use App\Models\AnthropometryLog;
use App\Models\Patient;
use App\Models\User;

test('nutritionists can register a patient', function () {
    $nutritionist = User::factory()->nutritionist()->create();

    $response = $this->actingAs($nutritionist)->post(route('patients.store'), [
        'full_name' => 'María Fernanda López',
        'email' => 'maria@correo.mx',
        'phone' => '55 1234 5678',
        'birth_date' => '1992-05-14',
        'sex' => 'female',
        'height_cm' => 164,
        'target_weight_kg' => 62,
        'objective' => 'weight_loss',
        'activity_level' => 'moderate',
        'status' => 'active',
    ]);

    $patient = Patient::query()->where('full_name', 'María Fernanda López')->firstOrFail();

    $response->assertRedirect(route('patients.show', $patient));
    expect($patient->phone)->toBe('+525512345678');
    expect($patient->user_id)->toBe($nutritionist->id);
});

test('patient registration validates required fields and phone format', function () {
    $nutritionist = User::factory()->nutritionist()->create();

    $this->actingAs($nutritionist)
        ->from(route('patients.create'))
        ->post(route('patients.store'), [
            'full_name' => '',
            'phone' => '123',
            'objective' => 'invalid',
            'activity_level' => 'moderate',
            'status' => 'active',
        ])
        ->assertSessionHasErrors(['full_name', 'phone', 'objective'])
        ->assertRedirect(route('patients.create'));
});

test('nutritionists can update a patient', function () {
    $nutritionist = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['objective' => 'maintenance']);

    $this->actingAs($nutritionist)
        ->put(route('patients.update', $patient), [
            'full_name' => 'Nombre Actualizado',
            'phone' => '+525598765432',
            'objective' => 'weight_loss',
            'activity_level' => 'active',
            'status' => 'inactive',
        ])
        ->assertRedirect(route('patients.show', $patient));

    $patient->refresh();
    expect($patient->full_name)->toBe('Nombre Actualizado');
    expect($patient->objective)->toBe('weight_loss');
    expect($patient->status)->toBe('inactive');
});

test('patient clinical file displays measurements and chart data', function () {
    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['height_cm' => 170]);

    $patient->anthropometryLogs()->create([
        'user_id' => $user->id,
        'measured_at' => today()->subDays(10)->toDateString(),
        'weight_kg' => 78,
        'adherence_score' => 80,
    ]);

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertSee($patient->full_name)
        ->assertSee('Peso (kg)')
        ->assertSee('Evolución de peso');
});

test('recording anthropometry calculates BMI and updates the last visit date', function () {
    $user = User::factory()->assistant()->create();
    $patient = Patient::factory()->create(['height_cm' => 170, 'last_visit_at' => null]);

    $this->actingAs($user)->post(route('patients.anthropometry-logs.store', $patient), [
        'measured_at' => today()->toDateString(),
        'weight_kg' => 70,
        'body_fat_pct' => 25,
        'waist_cm' => 82,
        'adherence_score' => 90,
    ])->assertRedirect(route('patients.show', $patient));

    $log = AnthropometryLog::query()->where('patient_id', $patient->id)->firstOrFail();

    expect($log->bmi)->toBe(24.2);
    expect($log->user_id)->toBe($user->id);
    expect($log->adherence_score)->toBe(90);
    expect($patient->refresh()->last_visit_at->toDateString())->toBe(today()->toDateString());
});

test('anthropometry validation rejects future dates and invalid weights', function () {
    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create();

    $this->actingAs($user)
        ->from(route('patients.show', $patient))
        ->post(route('patients.anthropometry-logs.store', $patient), [
            'measured_at' => today()->addDay()->toDateString(),
            'weight_kg' => 5,
            'adherence_score' => 150,
        ])
        ->assertSessionHasErrors(['measured_at', 'weight_kg', 'adherence_score'])
        ->assertRedirect(route('patients.show', $patient));
});

test('deleting a patient removes their clinical history', function () {
    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create();

    $patient->anthropometryLogs()->create([
        'user_id' => $user->id,
        'measured_at' => today()->toDateString(),
        'weight_kg' => 70,
    ]);

    $this->actingAs($user)
        ->delete(route('patients.destroy', $patient))
        ->assertRedirect(route('patients.index'));

    expect(Patient::find($patient->id))->toBeNull();
    expect(AnthropometryLog::query()->where('patient_id', $patient->id)->exists())->toBeFalse();
});

test('patients index filters by search term', function () {
    $user = User::factory()->nutritionist()->create();
    Patient::factory()->create(['full_name' => 'Ana Sofía Ramírez']);
    Patient::factory()->create(['full_name' => 'Carlos Eduardo Ruiz']);

    $this->actingAs($user)
        ->get(route('patients.index', ['q' => 'Ana Sofía']))
        ->assertOk()
        ->assertSee('Ana Sofía Ramírez')
        ->assertDontSee('Carlos Eduardo Ruiz');
});
