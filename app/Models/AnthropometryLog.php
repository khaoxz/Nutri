<?php

namespace App\Models;

use Database\Factories\AnthropometryLogFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $patient_id
 * @property int|null $user_id
 * @property Carbon $measured_at
 * @property float $weight_kg
 * @property float|null $height_cm
 * @property float|null $bmi
 * @property float|null $body_fat_pct
 * @property float|null $muscle_pct
 * @property float|null $waist_cm
 * @property int|null $adherence_score
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Patient $patient
 */
class AnthropometryLog extends Model
{
    /** @use HasFactory<AnthropometryLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'patient_id',
        'user_id',
        'measured_at',
        'weight_kg',
        'height_cm',
        'body_fat_pct',
        'muscle_pct',
        'waist_cm',
        'adherence_score',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'measured_at' => 'date',
            'weight_kg' => 'float',
            'height_cm' => 'float',
            'bmi' => 'float',
            'body_fat_pct' => 'float',
            'muscle_pct' => 'float',
            'waist_cm' => 'float',
            'adherence_score' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AnthropometryLog $log): void {
            $heightCm = $log->height_cm ?? $log->patient?->height_cm;

            if ($heightCm !== null && $heightCm > 0 && $log->weight_kg > 0) {
                $heightM = $heightCm / 100;
                $log->bmi = round($log->weight_kg / ($heightM * $heightM), 1);
            }
        });

        static::saved(function (AnthropometryLog $log): void {
            $patient = $log->patient;

            if ($patient !== null && ($patient->last_visit_at === null || $log->measured_at->greaterThan($patient->last_visit_at))) {
                $patient->update(['last_visit_at' => $log->measured_at]);
            }
        });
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
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected function bmiLabel(): Attribute
    {
        return Attribute::get(fn (): string => Patient::bmiCategory($this->bmi));
    }
}
