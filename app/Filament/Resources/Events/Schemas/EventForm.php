<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Enums\AnonymizationPeriod;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->columnSpanFull()
                    ->maxLength(255),
                Select::make('form_id')
                    ->relationship('form', 'name')
                    ->preload()
                    ->searchable()
                    ->required()
                    ->columnSpanFull()
                    ->native(false),
                Section::make(__('Registration Window'))
                    ->schema([
                        DateTimePicker::make('registration_opens_at')
                            ->label(__('Opens at'))
                            ->native(false)
                            ->before('registration_closes_at'),
                        DateTimePicker::make('registration_closes_at')
                            ->label(__('Closes at'))
                            ->native(false)
                            ->required()
                            ->after('registration_opens_at'),
                    ])
                    ->columnSpanFull()
                    ->columns(2),
                Section::make(__('Anonymization'))
                    ->description(__('After this period, every value of the registrations is replaced with **********, except fields marked to be kept. Notes are anonymized as well. This cannot be undone.'))
                    ->schema([
                        Select::make('anonymization_period')
                            ->label(__('Anonymize after registration closes'))
                            ->options(AnonymizationPeriod::options())
                            ->default(AnonymizationPeriod::Default->value)
                            ->selectablePlaceholder(false)
                            ->required()
                            ->native(false),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
