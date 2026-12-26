<?php

namespace App\Models;

use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $full_name
 * @property string|null $email
 * @property string $phone
 * @property Carbon|null $birth_date
 * @property string|null $sex
 * @property float|null $height_cm
 * @property float|null $target_weight_kg
 * @property string $objective
 * @property string $activity_level
 * @property string|null $allergies
 * @property string|null $medical_notes
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_phone
 * @property string $status
 * @property Carbon|null $last_visit_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AnthropometryLog|null $latestAnthropometry
 * @property-read Collection<int, AnthropometryLog> $anthropometryLogs
 * @property-read Collection<int, MealPlan> $mealPlans
 */
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    public const STATUSES = [
        'active' => 'Activo',
        'inactive' => 'Inactivo',
        'archived' => 'Archivado',
    ];

    public const OBJECTIVES = [
        'weight_loss' => 'Descenso de peso',
        'weight_gain' => 'Aumento de peso',
        'maintenance' => 'Mantenimiento',
        'sports_performance' => 'Rendimiento deportivo',
        'clinical' => 'Manejo clínico',
    ];

    public const SEXES = [
        'female' => 'Mujer',
        'male' => 'Hombre',
        'other' => 'Otro / prefiero no decir',
    ];

    public const ACTIVITY_LEVELS = [
        'sedentary' => 'Sedentario',
        'light' => 'Ligero (1-2 días)',
        'moderate' => 'Moderado (3-4 días)',
        'active' => 'Activo (5-6 días)',
        'very_active' => 'Muy activo (diario)',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'full_name',
        'email',
        'phone',
        'birth_date',
        'sex',
        'height_cm',
        'target_weight_kg',
        'objective',
        'activity_level',
        'allergies',
        'medical_notes',
        'emergency_contact_name',
        'emergency_contact_phone',
        'status',
        'last_visit_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'objective' => 'maintenance',
        'activity_level' => 'moderate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'last_visit_at' => 'date',
            'height_cm' => 'float',
            'target_weight_kg' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function nutritionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<AnthropometryLog, $this>
     */
    public function anthropometryLogs(): HasMany
    {
        return $this->hasMany(AnthropometryLog::class)->orderByDesc('measured_at')->orderByDesc('id');
    }

    /**
     * @return HasOne<AnthropometryLog, $this>
     */
    public function latestAnthropometry(): HasOne
    {
        return $this->hasOne(AnthropometryLog::class)->latestOfMany('measured_at');
    }

    /**
     * @return HasOne<AnthropometryLog, $this>
     */
    public function firstAnthropometry(): HasOne
    {
        return $this->hasOne(AnthropometryLog::class)->oldestOfMany('measured_at');
    }

    /**
     * @return HasMany<MealPlan, $this>
     */
    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class)->orderByDesc('start_date')->orderByDesc('id');
    }

    /**
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * @param  Builder<Patient>  $query
     * @return Builder<Patient>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * @param  Builder<Patient>  $query
     * @return Builder<Patient>
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('full_name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }

    protected function age(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->birth_date?->age);
    }

    protected function objectiveLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::OBJECTIVES[$this->objective] ?? $this->objective);
    }

    protected function sexLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->sex ? (self::SEXES[$this->sex] ?? $this->sex) : null);
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::STATUSES[$this->status] ?? $this->status);
    }

    protected function activityLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::ACTIVITY_LEVELS[$this->activity_level] ?? $this->activity_level);
    }

    public static function bmiCategory(?float $bmi): string
    {
        return match (true) {
            $bmi === null => 'Sin dato',
            $bmi < 18.5 => 'Bajo peso',
            $bmi < 25.0 => 'Normopeso',
            $bmi < 30.0 => 'Sobrepeso',
            default => 'Obesidad',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function bmiCategoryClasses(?float $bmi): array
    {
        return match (true) {
            $bmi === null => ['bg-stone-100 text-stone-600', 'Sin dato'],
            $bmi < 18.5 => ['bg-sky-100 text-sky-700', 'Bajo peso'],
            $bmi < 25.0 => ['bg-brand-100 text-brand-800', 'Normopeso'],
            $bmi < 30.0 => ['bg-amber-100 text-amber-800', 'Sobrepeso'],
            default => ['bg-rose-100 text-rose-700', 'Obesidad'],
        };
    }
}
