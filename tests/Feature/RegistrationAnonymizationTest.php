<?php

use App\Enums\AnonymizationPeriod;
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
    FormField::factory()->for($this->form)->create(['name' => 'Name', 'sort_order' => 0]);
    FormField::factory()->for($this->form)->select(['Vegi', 'Fleisch'])->keptOnAnonymization()->create(['name' => 'Menü', 'sort_order' => 1]);
});

function registrationFor(Event $event): Registration
{
    return Registration::factory()->for($event)->create([
        'data' => ['Name' => 'Anna Muster', 'Menü' => 'Vegi', 'Entfernt' => 'alt', 'Leer' => null],
        'notes' => 'Ruft wegen Allergie an',
    ]);
}

function eventClosedDaysAgo(Form $form, int $days, AnonymizationPeriod $period = AnonymizationPeriod::ThirtyDays): Event
{
    return Event::factory()->for($form)->create([
        'registration_closes_at' => now()->subDays($days),
        'anonymization_period' => $period,
    ]);
}

it('anonymizes the registrations once the period after registration closes has passed', function () {
    $due = registrationFor(eventClosedDaysAgo($this->form, 31));
    $dueAfterAWeek = registrationFor(eventClosedDaysAgo($this->form, 8, AnonymizationPeriod::SevenDays));
    $notDue = registrationFor(eventClosedDaysAgo($this->form, 29));

    $this->artisan('registrations:anonymize')->assertSuccessful();

    foreach ([$due, $dueAfterAWeek] as $registration) {
        expect($registration->fresh())
            ->data->toBe(['Name' => '**********', 'Menü' => 'Vegi', 'Entfernt' => '**********', 'Leer' => null])
            ->notes->toBe('**********')
            ->anonymized_at->not->toBeNull();
    }

    expect($notDue->fresh())
        ->data->toMatchArray(['Name' => 'Anna Muster'])
        ->anonymized_at->toBeNull();
});

it('anonymizes late registrations on the next run without touching earlier ones', function () {
    $event = eventClosedDaysAgo($this->form, 31);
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

    expect($registration->fresh()->data)->toMatchArray(['Name' => '**********', 'Menü' => 'Vegi']);
});

it('hides the anonymize action from members', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Member]));
    $event = Event::factory()->for($this->form)->create();

    Livewire::test(ListEvents::class)
        ->assertActionHidden(TestAction::make('anonymize')->table($event));
});

it('lets the anonymization setting change on a form that is in use', function () {
    Event::factory()->for($this->form)->create();
    $nameField = $this->form->fields->firstWhere('name', 'Name');

    $component = Livewire::test(EditForm::class, ['record' => $this->form->getKey()]);
    $itemKey = collect($component->get('data.fields'))->search(fn (array $item): bool => $item['name'] === 'Name');

    $component
        ->set("data.fields.{$itemKey}.keep_on_anonymization", true)
        ->set("data.fields.{$itemKey}.name", 'Umbenannt')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($nameField->fresh())
        ->keep_on_anonymization->toBeTrue()
        ->name->toBe('Name')
        ->and($this->form->fields()->count())->toBe(2);
});

it('keeps anonymized fields masked when an anonymized registration is edited', function () {
    $this->form->fields->firstWhere('name', 'Name')->update(['is_required' => true]);
    $event = eventClosedDaysAgo($this->form, 31);
    $registration = registrationFor($event);
    $event->anonymizeRegistrations();

    Livewire::test(EditRegistration::class, ['record' => $registration->getKey()])
        ->assertFormFieldDisabled('data.Name')
        ->assertFormFieldDisabled('notes')
        ->fillForm(['data.Menü' => 'Fleisch'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($registration->fresh())
        ->data->toMatchArray(['Name' => '**********', 'Menü' => 'Fleisch'])
        ->notes->toBe('**********');
});

it('shows masked values as they are in the table and export', function (FormFieldType $type) {
    expect(RegistrationExportColumn::formatFieldValue(Registration::ANONYMIZED_VALUE, $type))->toBe('**********');
})->with([FormFieldType::Boolean, FormFieldType::Date]);

it('requires a closing date and derives the anonymization date from the chosen period', function () {
    $event = Event::factory()->for($this->form)->create();

    Livewire::test(EditEvent::class, ['record' => $event->getKey()])
        ->fillForm(['registration_closes_at' => null])
        ->call('save')
        ->assertHasFormErrors(['registration_closes_at' => 'required']);

    Livewire::test(EditEvent::class, ['record' => $event->getKey()])
        ->fillForm([
            'registration_closes_at' => '2026-06-01 18:00:00',
            'anonymization_period' => AnonymizationPeriod::SevenDays->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($event->fresh())
        ->anonymization_period->toBe(AnonymizationPeriod::SevenDays)
        ->anonymize_at->toDateTimeString()->toBe('2026-06-08 18:00:00');
});
