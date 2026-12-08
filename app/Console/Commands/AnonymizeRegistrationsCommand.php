<?php

namespace App\Console\Commands;

use App\Models\Event;
use Illuminate\Console\Command;

class AnonymizeRegistrationsCommand extends Command
{
    protected $signature = 'registrations:anonymize';

    protected $description = 'Anonymize the registrations of every event whose anonymization date has passed';

    public function handle(): int
    {
        Event::query()
            ->whereNotNull('anonymize_at')
            ->where('anonymize_at', '<=', now())
            ->with('form.fields')
            ->each(function (Event $event): void {
                $anonymizedCount = $event->anonymizeRegistrations();

                if ($anonymizedCount > 0) {
                    $this->components->info("{$event->name}: {$anonymizedCount} registrations anonymized.");
                }
            });

        return self::SUCCESS;
    }
}
