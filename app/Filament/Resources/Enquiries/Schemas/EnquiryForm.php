<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * The enquiry inbox form.
 *
 * Admins never create enquiries from here — visitors do, from the public
 * site. This form exists so the sales team can correct a detail and,
 * above all, change the follow-up status. The visitor's message, phone
 * and email are shown read-only in the infolist; only the status and the
 * handler are editable here.
 */
class EnquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Follow-up')
                    ->description('Change the status as the enquiry is worked. New enquiries need a reply from the sales team.')
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(EnquiryStatus::options())
                            ->required()
                            ->native(false)
                            ->helperText('New means nobody has replied yet. Mark it Contacted once the visitor has been called or emailed.'),
                        Select::make('project_id')
                            ->label('Project')
                            ->relationship(
                                name: 'project',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->helperText('The project the visitor asked about, if any. Leave blank for a general enquiry.'),
                    ])
                    ->columns(2),
                Section::make('Visitor')
                    ->description('Details the visitor typed. These are shown here for follow-up; edit them only to correct an obvious mistake.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('phone')
                            ->label('Phone')
                            ->required()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255)
                            ->nullable(),
                        Textarea::make('message')
                            ->label('Message')
                            ->rows(5)
                            ->maxLength(2000)
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
