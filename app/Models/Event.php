<?php

namespace App\Models;

use App\Enums\FormFieldType;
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
 * @property Carbon|null $anonymize_at
 * @property bool $anonymize_notes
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
        'anonymize_at',
        'anonymize_notes',
    ];

    protected function casts(): array
    {
        return [
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'anonymize_at' => 'datetime',
            'anonymize_notes' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (empty($event->code)) {
                $event->code = self::generateUniqueCode();
            }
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
     * not marked as personal data. Values whose field no longer exists on the form are masked as
     * well. Empty values stay empty. Notes are masked if the event asks for it.
     *
     * @return int The number of anonymized registrations.
     */
    public function anonymizeRegistrations(): int
    {
        $keptFieldNames = $this->form?->fields
            ->reject(fn (FormField $field): bool => $field->is_personal_data || $field->type === FormFieldType::Description)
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

                if ($this->anonymize_notes && filled($registration->notes)) {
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
