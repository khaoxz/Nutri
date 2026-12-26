<?php

use App\Models\Contact;
use App\Models\Patient;
use App\Models\User;

test('contacts can be created with a normalized phone number', function () {
    $user = User::factory()->assistant()->create();

    $this->actingAs($user)->post(route('contacts.store'), [
        'full_name' => 'Laura Jiménez Ríos',
        'phone' => '55 2222 3333',
        'email' => 'laura@correo.mx',
        'kind' => 'lead',
        'status' => 'following_up',
        'source' => 'Instagram',
        'next_follow_up_at' => today()->addDays(3)->toDateString(),
    ])->assertRedirect(route('contacts.index'));

    $contact = Contact::query()->where('full_name', 'Laura Jiménez Ríos')->firstOrFail();

    expect($contact->phone)->toBe('+525522223333');
    expect($contact->user_id)->toBe($user->id);
    expect($contact->source)->toBe('Instagram');
});

test('contacts index shows follow-up filters and rows', function () {
    $user = User::factory()->assistant()->create();
    Contact::factory()->lead()->create(['full_name' => 'Prospecto Visible']);
    Contact::factory()->inactive()->create(['full_name' => 'Contacto Inactivo']);

    $this->actingAs($user)
        ->get(route('contacts.index', ['status' => 'lead']))
        ->assertOk()
        ->assertSee('Prospecto Visible')
        ->assertDontSee('Contacto Inactivo');
});

test('contacts can be updated and deleted by a nutritionist', function () {
    $nutritionist = User::factory()->nutritionist()->create();
    $contact = Contact::factory()->lead()->create();

    $this->actingAs($nutritionist)
        ->put(route('contacts.update', $contact), [
            'full_name' => 'Contacto Editado',
            'phone' => '+525544445555',
            'kind' => 'referral',
            'status' => 'following_up',
            'source' => 'Referencia médica',
        ])
        ->assertRedirect(route('contacts.index'));

    expect($contact->refresh()->full_name)->toBe('Contacto Editado');
    expect($contact->kind)->toBe('referral');

    $this->actingAs($nutritionist)
        ->delete(route('contacts.destroy', $contact))
        ->assertRedirect(route('contacts.index'));

    expect(Contact::find($contact->id))->toBeNull();
});

test('a lead can be converted into a patient', function () {
    $nutritionist = User::factory()->nutritionist()->create();
    $contact = Contact::factory()->lead()->create([
        'full_name' => 'Gabriela Ontiveros',
        'phone' => '+525566667777',
        'email' => 'gabriela@correo.mx',
        'notes' => 'Interesada en plan familiar.',
    ]);

    $response = $this->actingAs($nutritionist)->post(route('contacts.convert', $contact));

    $patient = Patient::query()->where('full_name', 'Gabriela Ontiveros')->firstOrFail();

    $response->assertRedirect(route('patients.show', $patient));
    expect($patient->phone)->toBe('+525566667777');
    expect($patient->medical_notes)->toBe('Interesada en plan familiar.');

    $contact->refresh();
    expect($contact->patient_id)->toBe($patient->id);
    expect($contact->status)->toBe('patient');
    expect($contact->canConvertToPatient())->toBeFalse();
});

test('a contact cannot be converted twice', function () {
    $nutritionist = User::factory()->nutritionist()->create();
    $contact = Contact::factory()->convertedTo()->create();

    $this->actingAs($nutritionist)
        ->post(route('contacts.convert', $contact))
        ->assertForbidden();

    expect(Patient::query()->count())->toBe(1);
});
