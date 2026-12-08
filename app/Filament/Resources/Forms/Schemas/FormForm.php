<?php

namespace App\Filament\Resources\Forms\Schemas;

use App\Enums\FormFieldType;
use App\Models\Form;
use App\Models\FormField;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class FormForm
{
    public static function configure(Schema $schema): Schema
    {
        $isFieldOfFormInUse = fn (?FormField $record): bool => $record?->form->isInUse() ?? false;

        return $schema
            ->components([
                Placeholder::make('in_use_hint')
                    ->label(__('Notice'))
                    ->content(__('This form is used by an event. Only the anonymization setting of its fields can be changed.'))
                    ->visible(fn (?Form $record) => $record?->isInUse() ?? false)
                    ->color('danger')
                    ->columnSpanFull(),
                TextInput::make('name')
                    ->required()
                    ->columnSpanFull()
                    ->maxLength(255)
                    ->disabled(fn (?Form $record) => $record?->isInUse() ?? false),
                Textarea::make('description')
                    ->label(__('Description'))
                    ->rows(3)
                    ->columnSpanFull()
                    ->disabled(fn (?Form $record) => $record?->isInUse() ?? false),
                Repeater::make('fields')
                    ->label(__('Fields'))
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->disabled($isFieldOfFormInUse)
                            ->required(fn ($get) => $get('type') !== FormFieldType::Description->value)
                            ->hidden(fn ($get) => $get('type') === FormFieldType::Description->value)
                            ->maxLength(255),
                        Select::make('type')
                            ->disabled($isFieldOfFormInUse)
                            ->options(collect(FormFieldType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()]))
                            ->required()
                            ->live(),
                        TagsInput::make('options')
                            ->disabled($isFieldOfFormInUse)
                            ->visible(fn ($get) => $get('type') === FormFieldType::Select->value)
                            ->placeholder(__('Add option')),
                        RichEditor::make('content')
                            ->disabled($isFieldOfFormInUse)
                            ->label(__('Content'))
                            ->visible(fn ($get) => $get('type') === FormFieldType::Description->value)
                            ->required(fn ($get) => $get('type') === FormFieldType::Description->value)
                            ->columnSpanFull(),
                        Toggle::make('is_required')
                            ->disabled($isFieldOfFormInUse)
                            ->label(__('Is required'))
                            ->default(true)
                            ->hidden(fn ($get) => $get('type') === FormFieldType::Description->value),
                        Toggle::make('must_be_true')
                            ->disabled($isFieldOfFormInUse)
                            ->label(__('Must be accepted?'))
                            ->visible(fn ($get) => $get('type') === FormFieldType::Boolean->value),
                        Toggle::make('keep_on_anonymization')
                            ->label(__('Keep when anonymizing'))
                            ->helperText(__('Without this, the value is replaced with ********** when the registrations of an event are anonymized. Only enable it for values that do not identify a person, e.g. a menu choice.'))
                            ->default(false)
                            ->hidden(fn ($get) => $get('type') === FormFieldType::Description->value),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->addable(fn (?Form $record) => ! ($record?->isInUse() ?? false))
                    ->deletable(fn (?Form $record) => ! ($record?->isInUse() ?? false))
                    ->reorderable(fn (?Form $record) => ! ($record?->isInUse() ?? false)),
            ]);
    }
}
