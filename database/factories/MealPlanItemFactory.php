<?php

namespace Database\Factories;

use App\Models\MealPlan;
use App\Models\MealPlanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MealPlanItem>
 */
class MealPlanItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'meal_plan_id' => MealPlan::factory(),
            'day_number' => 1,
            'meal_type' => 'breakfast',
            'food' => fake()->randomElement([
                'Omelette de huevo con espinaca',
                'Yogur natural con granola',
                'Avena con leche y plátano',
                'Pechuga de pollo a la plancha',
                'Ensalada de atún con garbanzo',
                'Manzana roja',
                'Tacos de pescado al horno',
            ]),
            'portion' => fake()->randomElement(['1 pieza', '1 taza', '150 g', '1 vaso (240 ml)', '2 piezas']),
            'equivalence_group' => fake()->randomElement([
                'Cereales y tubérculos',
                'Proteínas animales',
                'Frutas',
                'Verduras',
                'Lácteos',
                'Grasas saludables',
            ]),
            'calories' => fake()->numberBetween(60, 420),
            'protein_g' => fake()->randomFloat(1, 2, 38),
            'carbs_g' => fake()->randomFloat(1, 4, 45),
            'fat_g' => fake()->randomFloat(1, 1, 18),
        ];
    }
}
