<?php

use App\Models\MealPlan;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * @param  array<int, array<string, mixed>>  $items
 * @return array<string, mixed>
 */
function mealPlanPayload(Patient $patient, array $items, array $overrides = []): array
{
    return [
        'patient_id' => $patient->id,
        'title' => 'Plan de descenso de peso · 1600 kcal',
        'start_date' => today()->toDateString(),
        'end_date' => today()->addDays(13)->toDateString(),
        'days_count' => 2,
        'status' => 'draft',
        'target_calories' => 1600,
        'target_protein_g' => 110,
        'target_carbs_g' => 170,
        'target_fat_g' => 50,
        'recommendations' => 'Bebe 2 litros de agua al día.',
        'notes' => 'Notas internas de prueba.',
        'items' => $items,
        ...$overrides,
    ];
}

/**
 * @return array<int, array<string, mixed>>
 */
function sampleMealPlanItems(): array
{
    return [
        [
            'day_number' => 1,
            'meal_type' => 'breakfast',
            'food' => 'Omelette de huevo con espinaca',
            'portion' => '2 huevos',
            'equivalence_group' => 'Proteínas animales',
            'calories' => 190,
            'protein_g' => 16,
            'carbs_g' => 2.5,
            'fat_g' => 13,
        ],
        [
            'day_number' => 1,
            'meal_type' => 'lunch',
            'food' => 'Pechuga de pollo a la plancha',
            'portion' => '150 g',
            'equivalence_group' => 'Proteínas animales',
            'calories' => 250,
            'protein_g' => 46,
            'carbs_g' => 0,
            'fat_g' => 6,
        ],
        [
            'day_number' => 2,
            'meal_type' => 'breakfast',
            'food' => 'Avena con leche y plátano',
            'portion' => '1 taza',
            'equivalence_group' => 'Cereales y tubérculos',
            'calories' => '',
            'protein_g' => '',
            'carbs_g' => '',
            'fat_g' => '',
        ],
    ];
}

test('nutritionists can create a meal plan with items', function () {
    $nutritionist = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create();

    $response = $this->actingAs($nutritionist)
        ->post(route('meal-plans.store'), mealPlanPayload($patient, sampleMealPlanItems()));

    $plan = MealPlan::query()->latest('id')->firstOrFail();

    $response->assertRedirect(route('meal-plans.show', $plan));
    expect($plan->user_id)->toBe($nutritionist->id);
    expect($plan->items()->count())->toBe(3);

    $blank = $plan->items()->where('food', 'Avena con leche y plátano')->firstOrFail();
    expect((int) $blank->calories)->toBe(0);
});

test('meal plan validation requires items on every day of the plan', function () {
    $nutritionist = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create();

    $items = array_values(array_filter(
        sampleMealPlanItems(),
        fn (array $item): bool => $item['day_number'] === 1,
    ));

    $this->actingAs($nutritionist)
        ->from(route('meal-plans.create'))
        ->post(route('meal-plans.store'), mealPlanPayload($patient, $items, ['days_count' => 2]))
        ->assertSessionHasErrors('items')
        ->assertRedirect(route('meal-plans.create'));

    $this->actingAs($nutritionist)
        ->from(route('meal-plans.create'))
        ->post(route('meal-plans.store'), mealPlanPayload($patient, []))
        ->assertSessionHasErrors('items')
        ->assertRedirect(route('meal-plans.create'));
});

test('meal plan validation rejects an end date before the start date', function () {
    $nutritionist = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create();

    $this->actingAs($nutritionist)
        ->from(route('meal-plans.create'))
        ->post(route('meal-plans.store'), mealPlanPayload($patient, sampleMealPlanItems(), [
            'start_date' => today()->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
        ]))
        ->assertSessionHasErrors('end_date');
});

test('updating a meal plan replaces items and invalidates the previous PDF', function () {
    Storage::fake('local');

    $nutritionist = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create();
    $plan = MealPlan::factory()->create(['patient_id' => $patient->id, 'days_count' => 1]);
    $plan->items()->create([
        'day_number' => 1,
        'meal_type' => 'breakfast',
        'food' => 'Alimento anterior',
        'calories' => 100,
        'protein_g' => 5,
        'carbs_g' => 10,
        'fat_g' => 2,
    ]);
    Storage::disk('local')->put('meal-plans/old.pdf', '%PDF-old');
    $plan->forceFill([
        'pdf_path' => 'meal-plans/old.pdf',
        'pdf_generated_at' => now(),
    ])->save();

    $items = sampleMealPlanItems();
    $items[1]['food'] = 'Salmón al horno con limón';

    $this->actingAs($nutritionist)
        ->put(route('meal-plans.update', $plan), mealPlanPayload($patient, $items, [
            'days_count' => 2,
            'title' => 'Plan actualizado',
        ]))
        ->assertRedirect(route('meal-plans.show', $plan));

    $plan->refresh();

    expect($plan->title)->toBe('Plan actualizado');
    expect($plan->items()->count())->toBe(3);
    expect($plan->items()->where('food', 'Alimento anterior')->exists())->toBeFalse();
    expect($plan->pdf_path)->toBeNull();
    expect($plan->pdf_generated_at)->toBeNull();
    Storage::disk('local')->assertMissing('meal-plans/old.pdf');
});

test('meal plans index and show pages render the plan contents', function () {
    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['full_name' => 'Mariana Jiménez Castro']);
    $plan = MealPlan::factory()->create([
        'patient_id' => $patient->id,
        'title' => 'Plan de mantenimiento saludable',
        'days_count' => 1,
        'target_calories' => 1800,
    ]);
    $plan->items()->create([
        'day_number' => 1,
        'meal_type' => 'lunch',
        'food' => 'Tacos de carne asada',
        'portion' => '2 piezas',
        'equivalence_group' => 'Proteínas animales',
        'calories' => 320,
        'protein_g' => 28,
        'carbs_g' => 26,
        'fat_g' => 13,
    ]);

    $this->actingAs($user)
        ->get(route('meal-plans.index'))
        ->assertOk()
        ->assertSee('Plan de mantenimiento saludable')
        ->assertSee('Mariana Jiménez Castro');

    $this->actingAs($user)
        ->get(route('meal-plans.show', $plan))
        ->assertOk()
        ->assertSee('Plan de mantenimiento saludable')
        ->assertSee('Tacos de carne asada')
        ->assertSee('Compartir por WhatsApp');
});

test('nutritionists can generate, view and download the meal plan PDF', function () {
    Storage::fake('local');

    $user = User::factory()->nutritionist()->create();
    $patient = Patient::factory()->create(['height_cm' => 165, 'target_weight_kg' => 60]);
    $plan = MealPlan::factory()->create(['patient_id' => $patient->id, 'days_count' => 1]);
    $plan->items()->createMany(array_map(
        fn (array $item): array => [...$item, 'day_number' => 1],
        [
            [
                'meal_type' => 'breakfast',
                'food' => 'Chilaquiles verdes horneados con pollo',
                'portion' => '1 taza',
                'equivalence_group' => 'Cereales y tubérculos',
                'calories' => 320,
                'protein_g' => 22,
                'carbs_g' => 28,
                'fat_g' => 12,
            ],
            [
                'meal_type' => 'lunch',
                'food' => 'Ensalada de atún con garbanzo',
                'portion' => '1 plato',
                'equivalence_group' => 'Proteínas animales',
                'calories' => 360,
                'protein_g' => 38,
                'carbs_g' => 30,
                'fat_g' => 10,
            ],
        ],
    ));

    $response = $this->actingAs($user)->get(route('meal-plans.pdf.show', $plan));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->streamedContent())->toStartWith('%PDF');

    $plan->refresh();
    expect($plan->pdf_path)->not->toBeNull();
    expect($plan->pdf_generated_at)->not->toBeNull();
    Storage::disk('local')->assertExists($plan->pdf_path);

    $download = $this->actingAs($user)->get(route('meal-plans.pdf.show', ['meal_plan' => $plan, 'download' => 1]));
    $download->assertOk();
    expect($download->headers->get('content-disposition'))->toContain('attachment');
});

test('the PDF can be regenerated and served through a signed public URL', function () {
    Storage::fake('local');

    $user = User::factory()->nutritionist()->create();
    $plan = MealPlan::factory()->active()->create(['days_count' => 1]);
    $plan->items()->create([
        'day_number' => 1,
        'meal_type' => 'dinner',
        'food' => 'Sopa de lentejas casera',
        'portion' => '1 1/2 taza',
        'calories' => 240,
        'protein_g' => 14,
        'carbs_g' => 38,
        'fat_g' => 3,
    ]);

    $this->actingAs($user)
        ->post(route('meal-plans.pdf.regenerate', $plan))
        ->assertRedirect(route('meal-plans.show', $plan));

    $firstPath = $plan->refresh()->pdf_path;
    expect($firstPath)->not->toBeNull();

    $this->actingAs($user)
        ->post(route('meal-plans.pdf.regenerate', $plan))
        ->assertRedirect(route('meal-plans.show', $plan));

    $secondPath = $plan->refresh()->pdf_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('local')->assertMissing($firstPath);
    Storage::disk('local')->assertExists($secondPath);

    $signedUrl = URL::temporarySignedRoute(
        'meal-plans.pdf.public',
        now()->addMinutes(15),
        ['mealPlan' => $plan->id],
    );

    $public = $this->get($signedUrl);
    $public->assertOk();
    expect($public->streamedContent())->toStartWith('%PDF');

    $this->get(route('meal-plans.pdf.public', ['mealPlan' => $plan->id]))->assertForbidden();

    $expiredUrl = URL::temporarySignedRoute(
        'meal-plans.pdf.public',
        now()->subMinute(),
        ['mealPlan' => $plan->id],
    );
    $this->get($expiredUrl)->assertForbidden();
});

test('deleting a meal plan also removes its PDF file', function () {
    Storage::fake('local');

    $user = User::factory()->nutritionist()->create();
    $plan = MealPlan::factory()->create();
    Storage::disk('local')->put('meal-plans/plan-test.pdf', '%PDF');
    $plan->forceFill(['pdf_path' => 'meal-plans/plan-test.pdf'])->save();

    $this->actingAs($user)
        ->delete(route('meal-plans.destroy', $plan))
        ->assertRedirect(route('meal-plans.index'));

    expect(MealPlan::find($plan->id))->toBeNull();
    Storage::disk('local')->assertMissing('meal-plans/plan-test.pdf');
});
