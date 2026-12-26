<?php

namespace App\Models;

use Database\Factories\WhatsAppLogFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $meal_plan_id
 * @property int|null $patient_id
 * @property int|null $user_id
 * @property string $phone
 * @property string $mode
 * @property string $status
 * @property string|null $message
 * @property string|null $provider_message_id
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MealPlan|null $mealPlan
 * @property-read Patient|null $patient
 * @property-read User|null $user
 */
class WhatsAppLog extends Model
{
    /** @use HasFactory<WhatsAppLogFactory> */
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'whatsapp_logs';

    public const MODES = [
        'quick' => 'Enlace wa.me',
        'cloud' => 'WhatsApp Cloud API',
    ];

    public const STATUSES = [
        'queued' => 'En cola',
        'sent' => 'Enviado',
        'delivered' => 'Entregado',
        'failed' => 'Fallido',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'meal_plan_id',
        'patient_id',
        'user_id',
        'phone',
        'mode',
        'status',
        'message',
        'provider_message_id',
        'error',
        'sent_at',
        'delivered_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'mode' => 'quick',
        'status' => 'queued',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MealPlan, $this>
     */
    public function mealPlan(): BelongsTo
    {
        return $this->belongsTo(MealPlan::class);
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<WhatsAppLog>  $query
     * @return Builder<WhatsAppLog>
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('phone', 'like', "%{$term}%")
                ->orWhere('provider_message_id', 'like', "%{$term}%")
                ->orWhereHas('patient', fn (Builder $patient) => $patient->where('full_name', 'like', "%{$term}%"));
        });
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::STATUSES[$this->status] ?? $this->status);
    }

    protected function modeLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::MODES[$this->mode] ?? $this->mode);
    }
}
