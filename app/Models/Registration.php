<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $event_id
 * @property array<string, mixed> $data
 * @property string $confirmation_code
 * @property string $registration_group_id
 * @property string|null $notes
 * @property Carbon|null $anonymized_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Event $event
 */
class Registration extends Model
{
    /** Replaces personal values when a registration is anonymized. */
    public const string ANONYMIZED_VALUE = '**********';

    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    protected $fillable = [
        'event_id',
        'data',
        'confirmation_code',
        'registration_group_id',
        'notes',
        'anonymized_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'anonymized_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Registration $registration) {
            if (empty($registration->confirmation_code)) {
                $registration->confirmation_code = strtoupper(Str::random(8));
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }
}
