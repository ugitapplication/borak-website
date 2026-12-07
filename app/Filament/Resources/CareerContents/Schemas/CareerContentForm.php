<?php

namespace App\Filament\Resources\CareerContents\Schemas;

use App\Enums\CareerContentType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * The form HR uses to write the Careers page copy: Principles,
 * Benefits rows, and FAQ answers.
 *
 * The table ships empty and each public section stays hidden until
 * at least one active row of its type exists, so no invented text
 * ever renders.
 */
class CareerContentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Content')
                    ->description('The copy visitors read on the Careers page.')
                    ->schema([
                        Select::make('type')
                            ->label('Section')
                            ->options(CareerContentType::options())
                            ->required()
                            ->native(false)
                            ->helperText('Principles appear in the dark accordion, Benefits in the payslip, and FAQs at the bottom of the Careers page.'),
                        TextInput::make('title')
                            ->label('Heading')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->helperText('For a Principle this is the accordion heading. For a Benefit it is the row label. For an FAQ it is the question.'),
                        Textarea::make('body')
                            ->label('Text')
                            ->rows(6)
                            ->maxLength(2000)
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Plain text. For a Principle, write the answer visitors read when they open the accordion. For a Benefit, one short line. For an FAQ, the answer.'),
                        TextInput::make('sort_order')
                            ->label('Order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        Toggle::make('is_active')
                            ->label('Show on the Careers page')
                            ->default(true)
                            ->helperText('Hidden rows stay in the admin but never appear on the public page.'),
                    ])
                    ->columns(2),
            ]);
    }
}
