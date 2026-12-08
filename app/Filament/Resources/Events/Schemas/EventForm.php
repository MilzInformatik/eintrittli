<?php

namespace App\Filament\Resources\Events\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
                            ->after('registration_opens_at'),
                    ])
                    ->columnSpanFull()
                    ->columns(2),
                Section::make(__('Anonymization'))
                    ->description(__('From this date on, the values of fields marked as personal data are replaced with ********** in all registrations every night. This cannot be undone.'))
                    ->schema([
                        DatePicker::make('anonymize_at')
                            ->label(__('Anonymize on'))
                            ->native(false)
                            ->displayFormat('d.m.Y')
                            ->after('registration_closes_at'),
                        Toggle::make('anonymize_notes')
                            ->label(__('Also anonymize notes'))
                            ->inline(false),
                    ])
                    ->columnSpanFull()
                    ->columns(2),
            ]);
    }
}
