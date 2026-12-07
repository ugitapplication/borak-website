<?php

namespace App\Filament\Resources\JobApplications\Schemas;

use App\Enums\JobApplicationStatus;
use App\Models\JobApplication;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

/**
 * The applications inbox form.
 *
 * HR never creates or edits an application from here — visitors do,
 * from the public site. This form exists so HR can change the
 * follow-up status. The submission itself is shown read-only; the
 * full detail, including the CV download, lives on the view page.
 */
class JobApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Follow-up')
                    ->description('Change the status as the application is worked. New applications need a read and a CV download from HR.')
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(JobApplicationStatus::options())
                            ->required()
                            ->native(false)
                            ->helperText('New means nobody has read it yet. Mark it Reviewed once HR has read the application and downloaded the CV.'),
                    ]),
                Section::make('Submission')
                    ->description('Details the applicant typed. These are read-only — the submission is the record.')
                    ->schema([
                        TextInput::make('ref')
                            ->label('Reference')
                            ->disabled(),
                        TextInput::make('name')
                            ->label('Full name')
                            ->disabled(),
                        TextInput::make('email')
                            ->label('Email')
                            ->disabled(),
                        TextInput::make('phone')
                            ->label('Phone')
                            ->disabled(),
                        TextInput::make('current_role')
                            ->label('Current role')
                            ->disabled()
                            ->placeholder('Not given'),
                        TextInput::make('current_company')
                            ->label('Current company')
                            ->disabled()
                            ->placeholder('Not given'),
                        TextInput::make('experience_years')
                            ->label('Experience (years)')
                            ->disabled()
                            ->placeholder('Not given'),
                        TextInput::make('expected_salary')
                            ->label('Expected salary (BDT)')
                            ->disabled()
                            ->placeholder('Not given'),
                        TextInput::make('notice_period')
                            ->label('Notice period')
                            ->disabled()
                            ->placeholder('Not given'),
                        TextInput::make('profile_url')
                            ->label('LinkedIn / portfolio')
                            ->disabled()
                            ->placeholder('Not given'),
                        Textarea::make('cover_note')
                            ->label('Cover note')
                            ->rows(5)
                            ->disabled()
                            ->placeholder('No cover note')
                            ->columnSpanFull(),
                        Placeholder::make('cv')
                            ->label('CV')
                            ->content(fn (JobApplication $record): string => $record->cv_original_name.' ('.Number::fileSize($record->cv_size ?? 0).') — download it from the view page.'),
                    ])
                    ->columns(2),
            ]);
    }
}
