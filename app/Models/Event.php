<?php

namespace App\Models;

use App\Enums\AnonymizationPeriod;
use Carbon\Carbon;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property string $name
 * @property string $code
 * @property Carbon|null $registration_opens_at
 * @property Carbon|null $registration_closes_at
 * @property AnonymizationPeriod $anonymization_period
 * @property Carbon|null $anonymize_at
 * @property Form|null $form
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected $fillable = [
        'form_id',
        'name',
        'code',
        'registration_opens_at',
        'registration_closes_at',
        'anonymization_period',
    ];

    protected function casts(): array
    {
        return [
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'anonymization_period' => AnonymizationPeriod::class,
            'anonymize_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (empty($event->code)) {
                $event->code = self::generateUniqueCode();
            }
        });

        static::saving(function (Event $event) {
            $event->anonymize_at = $event->registration_closes_at
                ?->copy()
                ->addDays(($event->anonymization_period ?? AnonymizationPeriod::Default)->value);
        });
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = strtolower(Str::random(6));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /** @return HasMany<Registration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function isRegistrationOpen(): bool
    {
        $now = now();

        if (
            $this->registration_opens_at && $now->lt($this->registration_opens_at) ||
            $this->registration_closes_at && $now->gt($this->registration_closes_at)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Irreversibly masks the personal data of every registration that is not anonymized yet.
     *
     * Every filled value is replaced with the anonymized placeholder, except the values of fields
     * marked to be kept. Values whose field no longer exists on the form are masked as well, and
     * so are the notes. Empty values stay empty.
     *
     * @return int The number of anonymized registrations.
     */
    public function anonymizeRegistrations(): int
    {
        $keptFieldNames = $this->form?->fields
            ->filter(fn (FormField $field): bool => $field->keep_on_anonymization)
            ->pluck('name')
            ->all() ?? [];

        $anonymizedCount = 0;

        $this->registrations()
            ->whereNull('anonymized_at')
            ->lazyById()
            ->each(function (Registration $registration) use ($keptFieldNames, &$anonymizedCount): void {
                $registration->data = collect($registration->data ?? [])
                    ->map(fn (mixed $value, int|string $name): mixed => blank($value) || in_array((string) $name, $keptFieldNames, true)
                        ? $value
                        : Registration::ANONYMIZED_VALUE)
                    ->all();
                $registration->anonymized_at = now();

                if (filled($registration->notes)) {
                    $registration->notes = Registration::ANONYMIZED_VALUE;
                }

                $registration->save();
                $anonymizedCount++;
            });

        return $anonymizedCount;
    }

    public function getRegistrationUrl(): string
    {
        return url("/r/{$this->code}");
    }
}
