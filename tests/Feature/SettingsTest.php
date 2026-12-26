<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function validSettingsPayload(array $overrides = []): array
{
    return [
        'clinic_name' => 'Consultorio Nutrición Vida',
        'clinic_tagline' => 'Nutrición clínica y deportiva',
        'clinic_phone' => '+52 55 8888 9999',
        'clinic_address' => 'Av. Reforma 500, CDMX',
        'clinic_email' => 'contacto@nutricionvida.mx',
        'nutritionist_name' => 'Dra. Renata Morales',
        'nutritionist_license' => 'Céd. Prof. 12345678',
        'whatsapp_mode' => 'quick',
        'pdf_link_days' => '14',
        'plan_validity_days' => '30',
        'disclaimer' => 'Aviso médico de prueba: acude a urgencias si presentas síntomas graves.',
        ...$overrides,
    ];
}

test('nutritionists can update clinic settings', function () {
    $user = User::factory()->nutritionist()->create();

    $this->actingAs($user)
        ->get(route('settings.edit'))
        ->assertOk()
        ->assertSee('Identidad del consultorio')
        ->assertSee('Configuración');

    $this->actingAs($user)
        ->put(route('settings.update'), validSettingsPayload([
            'clinic_name' => 'Nutrición Integral del Valle',
            'whatsapp_mode' => 'cloud',
            'pdf_link_days' => '7',
        ]))
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHasNoErrors();

    expect(Setting::value('clinic_name'))->toBe('Nutrición Integral del Valle');
    expect(Setting::value('whatsapp_mode'))->toBe('cloud');
    expect(Setting::value('pdf_link_days'))->toBe('7');
});

test('settings validation rejects invalid values', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->put(route('settings.update'), validSettingsPayload([
            'clinic_name' => '',
            'clinic_email' => 'no-es-correo',
            'whatsapp_mode' => 'sms',
            'pdf_link_days' => '120',
            'plan_validity_days' => '0',
            'disclaimer' => '',
        ]))
        ->assertSessionHasErrors(['clinic_name', 'clinic_email', 'whatsapp_mode', 'pdf_link_days', 'plan_validity_days', 'disclaimer'])
        ->assertRedirect(route('settings.edit'));
});

test('a clinic logo can be uploaded and removed', function () {
    Storage::fake('public');

    $user = User::factory()->nutritionist()->create();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $logo = UploadedFile::fake()->createWithContent('logo.png', $png);

    $this->actingAs($user)
        ->put(route('settings.update'), validSettingsPayload(['logo' => $logo]))
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHasNoErrors();

    $path = Setting::value('clinic_logo_path');
    expect($path)->not->toBeNull();
    Storage::disk('public')->assertExists($path);

    $this->actingAs($user)
        ->put(route('settings.update'), validSettingsPayload(['remove_logo' => '1']))
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($path);
    expect((string) Setting::value('clinic_logo_path'))->toBe('');
});

test('the clinic logo is served through its public route', function () {
    Storage::fake('public');

    $this->get(route('branding.logo'))->assertNotFound();

    $user = User::factory()->nutritionist()->create();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $logo = UploadedFile::fake()->createWithContent('logo.png', $png);

    $this->actingAs($user)
        ->put(route('settings.update'), validSettingsPayload(['logo' => $logo]))
        ->assertRedirect(route('settings.edit'));

    $response = $this->get(route('branding.logo'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    expect($response->streamedContent())->toBe($png);

    $this->actingAs($user)
        ->put(route('settings.update'), validSettingsPayload(['remove_logo' => '1']))
        ->assertRedirect(route('settings.edit'));

    $this->get(route('branding.logo'))->assertNotFound();
});

test('settings reject files that are not images', function () {
    Storage::fake('public');

    $user = User::factory()->nutritionist()->create();
    $file = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

    $this->actingAs($user)
        ->from(route('settings.edit'))
        ->put(route('settings.update'), validSettingsPayload(['logo' => $file]))
        ->assertSessionHasErrors('logo')
        ->assertRedirect(route('settings.edit'));
});
