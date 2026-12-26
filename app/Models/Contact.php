<?php

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $patient_id
 * @property int|null $user_id
 * @property string $full_name
 * @property string $phone
 * @property string|null $email
 * @property string $kind
 * @property string $status
 * @property string|null $source
 * @property string|null $notes
 * @property Carbon|null $next_follow_up_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Patient|null $patient
 * @property-read User|null $owner
 */
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    public const KINDS = [
        'lead' => 'Prospecto',
        'referral' => 'Referido',
        'emergency' => 'Contacto de emergencia',
    ];

    public const STATUSES = [
        'lead' => 'Prospecto',
        'following_up' => 'En seguimiento',
        'patient' => 'Paciente',
        'inactive' => 'Inactivo',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'patient_id',
        'user_id',
        'full_name',
        'phone',
        'email',
        'kind',
        'status',
        'source',
        'notes',
        'next_follow_up_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kind' => 'lead',
        'status' => 'lead',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'next_follow_up_at' => 'date',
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
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @param  Builder<Contact>  $query
     * @return Builder<Contact>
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

    protected function kindLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::KINDS[$this->kind] ?? $this->kind);
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::STATUSES[$this->status] ?? $this->status);
    }

    public function isFollowUpOverdue(): bool
    {
        return $this->next_follow_up_at !== null
            && $this->next_follow_up_at->isPast()
            && ! $this->next_follow_up_at->isToday()
            && ! in_array($this->status, ['patient', 'inactive'], true);
    }

    public function canConvertToPatient(): bool
    {
        return $this->patient_id === null && in_array($this->status, ['lead', 'following_up'], true);
    }
}
