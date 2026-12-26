<?php

namespace App\Models;

use Database\Factories\MealPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int $patient_id
 * @property int|null $user_id
 * @property string $title
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $days_count
 * @property string $status
 * @property int|null $target_calories
 * @property int|null $target_protein_g
 * @property int|null $target_carbs_g
 * @property int|null $target_fat_g
 * @property string|null $recommendations
 * @property string|null $notes
 * @property string|null $pdf_path
 * @property Carbon|null $pdf_generated_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Patient $patient
 * @property-read User|null $nutritionist
 * @property-read Collection<int, MealPlanItem> $items
 * @property-read WhatsAppLog|null $latestWhatsappLog
 */
class MealPlan extends Model
{
    /** @use HasFactory<MealPlanFactory> */
    use HasFactory;

    public const STATUSES = [
        'draft' => 'Borrador',
        'active' => 'Activo',
        'expired' => 'Vencido',
        'archived' => 'Archivado',
    ];

    /**
     * Orden clínico de las comidas del día.
     *
     * @var array<string, string>
     */
    public const MEAL_TYPES = [
        'breakfast' => 'Desayuno',
        'morning_snack' => 'Colación matutina',
        'lunch' => 'Comida',
        'afternoon_snack' => 'Colación vespertina',
        'dinner' => 'Cena',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'patient_id',
        'user_id',
        'title',
        'start_date',
        'end_date',
        'days_count',
        'status',
        'target_calories',
        'target_protein_g',
        'target_carbs_g',
        'target_fat_g',
        'recommendations',
        'notes',
        'pdf_path',
        'pdf_generated_at',
        'sent_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'days_count' => 5,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'pdf_generated_at' => 'datetime',
            'sent_at' => 'datetime',
            'days_count' => 'integer',
            'target_calories' => 'integer',
            'target_protein_g' => 'integer',
            'target_carbs_g' => 'integer',
            'target_fat_g' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function nutritionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<MealPlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MealPlanItem::class)->orderBy('day_number')->orderBy('id');
    }

    /**
     * @return HasMany<WhatsAppLog, $this>
     */
    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsAppLog::class)->latest('id');
    }

    /**
     * @return HasOne<WhatsAppLog, $this>
     */
    public function latestWhatsappLog(): HasOne
    {
        return $this->hasOne(WhatsAppLog::class)->latestOfMany();
    }

    /**
     * @param  Builder<MealPlan>  $query
     * @return Builder<MealPlan>
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', "%{$term}%")
                ->orWhereHas('patient', fn (Builder $patient) => $patient->where('full_name', 'like', "%{$term}%"));
        });
    }

    /**
     * Plan publicado y dentro de su vigencia.
     *
     * @param  Builder<MealPlan>  $query
     * @return Builder<MealPlan>
     */
    #[Scope]
    protected function currentlyActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->whereDate('end_date', '>=', today());
    }

    /**
     * Plan que ya pasó su fecha de vigencia (aunque siga marcado como activo).
     *
     * @param  Builder<MealPlan>  $query
     * @return Builder<MealPlan>
     */
    #[Scope]
    protected function expired(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('status', 'expired')
                ->orWhere(function (Builder $query): void {
                    $query->whereIn('status', ['active', 'expired'])
                        ->whereDate('end_date', '<', today());
                });
        });
    }

    /**
     * Estado real considerando la vigencia.
     */
    public function effectiveStatus(): string
    {
        if ($this->status === 'active' && $this->end_date->isBefore(today())) {
            return 'expired';
        }

        return $this->status;
    }

    public function isCurrentlyActive(): bool
    {
        return $this->effectiveStatus() === 'active';
    }

    /**
     * @return Attribute<string, never>
     */
    protected function effectiveStatusLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::STATUSES[$this->effectiveStatus()] ?? $this->effectiveStatus());
    }

    /**
     * @return array{calories: int, protein_g: float, carbs_g: float, fat_g: float}
     */
    public function totals(): array
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return [
            'calories' => (int) round($items->sum('calories')),
            'protein_g' => round((float) $items->sum('protein_g'), 1),
            'carbs_g' => round((float) $items->sum('carbs_g'), 1),
            'fat_g' => round((float) $items->sum('fat_g'), 1),
        ];
    }

    /**
     * @return array{calories: int, protein_g: float, carbs_g: float, fat_g: float}
     */
    public function averagesPerDay(): array
    {
        $totals = $this->totals();
        $days = max(1, $this->days_count);

        return [
            'calories' => (int) round($totals['calories'] / $days),
            'protein_g' => round($totals['protein_g'] / $days, 1),
            'carbs_g' => round($totals['carbs_g'] / $days, 1),
            'fat_g' => round($totals['fat_g'] / $days, 1),
        ];
    }

    /**
     * Agrupa los elementos por día y tipo de comida en el orden clínico.
     *
     * @return Collection<int, array{number: int, label: string, meals: Collection<int, array{type: string, label: string, items: Collection<int, MealPlanItem>, totals: array{calories: int, protein_g: float, carbs_g: float, fat_g: float}}>, totals: array{calories: int, protein_g: float, carbs_g: float, fat_g: float}}>
     */
    public function days(): Collection
    {
        $items = ($this->relationLoaded('items') ? $this->items : $this->items()->get())
            ->groupBy(fn (MealPlanItem $item): string => $item->day_number.'|'.$item->meal_type);

        $days = collect();

        for ($day = 1; $day <= $this->days_count; $day++) {
            $meals = collect();

            foreach (self::MEAL_TYPES as $type => $label) {
                $mealItems = $items->get($day.'|'.$type, collect())->values();

                $meals->push([
                    'type' => $type,
                    'label' => $label,
                    'items' => $mealItems,
                    'totals' => [
                        'calories' => (int) round($mealItems->sum('calories')),
                        'protein_g' => round((float) $mealItems->sum('protein_g'), 1),
                        'carbs_g' => round((float) $mealItems->sum('carbs_g'), 1),
                        'fat_g' => round((float) $mealItems->sum('fat_g'), 1),
                    ],
                ]);
            }

            $days->push([
                'number' => $day,
                'label' => "Día {$day}",
                'meals' => $meals,
                'totals' => [
                    'calories' => (int) round($meals->sum(fn (array $meal): int => $meal['totals']['calories'])),
                    'protein_g' => round((float) $meals->sum(fn (array $meal): float => $meal['totals']['protein_g']), 1),
                    'carbs_g' => round((float) $meals->sum(fn (array $meal): float => $meal['totals']['carbs_g']), 1),
                    'fat_g' => round((float) $meals->sum(fn (array $meal): float => $meal['totals']['fat_g']), 1),
                ],
            ]);
        }

        return $days;
    }

    public function hasPdf(): bool
    {
        return $this->pdf_path !== null;
    }

    public function mealLabel(string $mealType): string
    {
        return self::MEAL_TYPES[$mealType] ?? $mealType;
    }
}
