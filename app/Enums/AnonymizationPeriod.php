<?php

namespace App\Enums;

/**
 * How many days after registration closes the registrations of an event are anonymized.
 */
enum AnonymizationPeriod: int
{
    case SevenDays = 7;
    case ThirtyDays = 30;
    case NinetyDays = 90;

    public const self Default = self::ThirtyDays;

    public function label(): string
    {
        return trans_choice(':count day|:count days', $this->value, ['count' => $this->value]);
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $period): array => [$period->value => $period->label()])
            ->all();
    }
}
