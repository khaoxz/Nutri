<?php

namespace App\Models;

use Database\Factories\MealPlanItemFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $meal_plan_id
 * @property int $day_number
 * @property string $meal_type
 * @property string $food
 * @property string|null $portion
 * @property string|null $equivalence_group
 * @property int $calories
 * @property float $protein_g
 * @property float $carbs_g
 * @property float $fat_g
 */
class MealPlanItem extends Model
{
    /** @use HasFactory<MealPlanItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'meal_plan_id',
        'day_number',
        'meal_type',
        'food',
        'portion',
        'equivalence_group',
        'calories',
        'protein_g',
        'carbs_g',
        'fat_g',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'calories' => 'integer',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'fat_g' => 'float',
        ];
    }

    /**
     * @return BelongsTo<MealPlan, $this>
     */
    public function mealPlan(): BelongsTo
    {
        return $this->belongsTo(MealPlan::class);
    }

    protected function mealLabel(): Attribute
    {
        return Attribute::get(fn (): string => MealPlan::MEAL_TYPES[$this->meal_type] ?? $this->meal_type);
    }
}
