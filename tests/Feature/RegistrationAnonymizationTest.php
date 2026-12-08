<?php

use App\Enums\FormFieldType;
use App\Enums\UserRole;
use App\Filament\Exports\RegistrationExportColumn;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Models\Event;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Registration;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    $this->form = Form::factory()->create();
    FormField::factory()->for($this->form)->personalData()->create(['name' => 'Name', 'sort_order' => 0]);
    FormField::factory()->for($this->form)->select(['Vegi', 'Fleisch'])->create(['name' => 'Menü', 'sort_order' => 1]);
});

function registrationFor(Event $event): Registration
{
    return Registration::factory()->for($event)->create([
        'data' => ['Name' => 'Anna Muster', 'Menü' => 'Vegi', 'Entfernt' => 'alt', 'Leer' => null],
        'notes' => 'Ruft wegen Allergie an',
    ]);
}

it('anonymizes the registrations of due events only', function () {
    $dueEvent = Event::factory()->for($this->form)->create(['anonymize_at' => now()->subDay()]);
    $dueEventWithNotes = Event::factory()->for($this->form)->create(['anonymize_at' => now()->subDay(), 'anonymize_notes' => true]);
    $futureEvent = Event::factory()->for($this->form)->create(['anonymize_at' => now()->addDay()]);
    $eventWithoutDate = Event::factory()->for($this->form)->create();

    $anonymized = registrationFor($dueEvent);
    $anonymizedWithNotes = registrationFor($dueEventWithNotes);
    $untouched = [registrationFor($futureEvent), registrationFor($eventWithoutDate)];

    $this->artisan('registrations:anonymize')->assertSuccessful();

    $maskedData = ['Name' => '**********', 'Menü' => 'Vegi', 'Entfernt' => '**********', 'Leer' => null];

    expect($anonymized->fresh())
        ->data->toBe($maskedData)
        ->notes->toBe('Ruft wegen Allergie an')
        ->anonymized_at->not->toBeNull()
        ->and($anonymizedWithNotes->fresh())
        ->data->toBe($maskedData)
        ->notes->toBe('**********');

    foreach ($untouched as $registration) {
        expect($registration->fresh())
            ->data->toMatchArray(['Name' => 'Anna Muster'])
            ->anonymized_at->toBeNull();
    }
});

it('anonymizes late registrations on the next run without touching earlier ones', function () {
    $event = Event::factory()->for($this->form)->create(['anonymize_at' => now()->subDay()]);
    $earlier = registrationFor($event);

    $this->artisan('registrations:anonymize');
    $firstAnonymizedAt = $earlier->fresh()->anonymized_at;

    $this->travel(1)->day();
    $late = registrationFor($event);
    $this->artisan('registrations:anonymize');

    expect($earlier->fresh()->anonymized_at->equalTo($firstAnonymizedAt))->toBeTrue()
        ->and($late->fresh()->data)->toMatchArray(['Name' => '**********', 'Menü' => 'Vegi']);
});

it('anonymizes an event right away from the events table', function () {
    $event = Event::factory()->for($this->form)->create();
    $registration = registrationFor($event);

    Livewire::test(ListEvents::class)
        ->callAction(TestAction::make('anonymize')->table($event))
        ->assertNotified();

    expect($event->fresh()->anonymize_at)->not->toBeNull()
        ->and($registration->fresh()->data)->toMatchArray(['Name' => '**********', 'Menü' => 'Vegi']);
});

it('hides the anonymize action from members', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Member]));
    $event = Event::factory()->for($this->form)->create();

    Livewire::test(ListEvents::class)
        ->assertActionHidden(TestAction::make('anonymize')->table($event));
});

it('lets the personal data flag change on a form that is in use', function () {
    Event::factory()->for($this->form)->create();
    $menuField = $this->form->fields->firstWhere('name', 'Menü');

    $component = Livewire::test(EditForm::class, ['record' => $this->form->getKey()]);
    $itemKey = collect($component->get('data.fields'))->search(fn (array $item): bool => $item['name'] === 'Menü');

    $component
        ->set("data.fields.{$itemKey}.is_personal_data", true)
        ->set("data.fields.{$itemKey}.name", 'Umbenannt')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($menuField->fresh())
        ->is_personal_data->toBeTrue()
        ->name->toBe('Menü')
        ->and($this->form->fields()->count())->toBe(2);
});

it('keeps anonymized fields masked when an anonymized registration is edited', function () {
    $this->form->fields->firstWhere('name', 'Name')->update(['is_required' => true]);
    $event = Event::factory()->for($this->form)->create(['anonymize_at' => now()->subDay()]);
    $registration = registrationFor($event);
    $event->anonymizeRegistrations();

    Livewire::test(EditRegistration::class, ['record' => $registration->getKey()])
        ->assertFormFieldDisabled('data.Name')
        ->fillForm(['data.Menü' => 'Fleisch'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($registration->fresh()->data)->toMatchArray(['Name' => '**********', 'Menü' => 'Fleisch']);
});

it('shows masked values as they are in the table and export', function (FormFieldType $type) {
    expect(RegistrationExportColumn::formatFieldValue(Registration::ANONYMIZED_VALUE, $type))->toBe('**********');
})->with([FormFieldType::Boolean, FormFieldType::Date]);

it('requires the anonymization date to be after the registration closes', function (?string $closesAt, bool $isValid) {
    $event = Event::factory()->for($this->form)->create(['registration_closes_at' => $closesAt]);

    $component = Livewire::test(EditEvent::class, ['record' => $event->getKey()])
        ->fillForm(['anonymize_at' => '2026-06-01'])
        ->call('save');

    if ($isValid) {
        $component->assertHasNoFormErrors();
        expect($event->fresh()->anonymize_at->toDateString())->toBe('2026-06-01');
    } else {
        $component->assertHasFormErrors(['anonymize_at' => 'after']);
    }
})->with([
    'closes before' => ['2026-05-01 18:00:00', true],
    'closes after' => ['2026-07-01 18:00:00', false],
    'never closes' => [null, true],
]);
