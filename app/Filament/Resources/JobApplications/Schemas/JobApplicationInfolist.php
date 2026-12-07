<?php

namespace App\Filament\Resources\JobApplications\Schemas;

use App\Enums\JobApplicationStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

class JobApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Application')
                    ->schema([
                        TextEntry::make('ref')
                            ->label('Reference')
                            ->copyable(),
                        TextEntry::make('job.title')
                            ->label('Role')
                            ->placeholder('General application'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (JobApplicationStatus $state): string => $state->label())
                            ->color(fn (JobApplicationStatus $state): string => match ($state) {
                                JobApplicationStatus::New => 'warning',
                                JobApplicationStatus::Reviewed => 'success',
                            }),
                        TextEntry::make('created_at')
                            ->label('Received')
                            ->dateTime(timezone: config('publishing.timezone')),
                    ])
                    ->columns(2),
                Section::make('Candidate')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Full name'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->copyable(),
                        TextEntry::make('phone')
                            ->label('Phone')
                            ->copyable(),
                        TextEntry::make('current_role')
                            ->label('Current role')
                            ->placeholder('Not given'),
                        TextEntry::make('current_company')
                            ->label('Current company')
                            ->placeholder('Not given'),
                        TextEntry::make('experience_years')
                            ->label('Experience')
                            ->formatStateUsing(fn (mixed $state): ?string => $state === null ? null : (string) (float) $state)
                            ->suffix(' years')
                            ->placeholder('Not given'),
                        TextEntry::make('expected_salary')
                            ->label('Expected salary')
                            ->formatStateUsing(fn (?int $state): ?string => $state !== null ? '৳'.number_format($state) : null)
                            ->placeholder('Not given'),
                        TextEntry::make('notice_period')
                            ->label('Notice period')
                            ->placeholder('Not given'),
                        TextEntry::make('profile_url')
                            ->label('LinkedIn / portfolio')
                            ->copyable()
                            ->placeholder('Not given'),
                        TextEntry::make('cover_note')
                            ->label('Cover note')
                            ->placeholder('No cover note')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('CV')
                    ->description('The CV lives on the local disk, never in the database. Download it from the button above — the file is only reachable from the admin.')
                    ->schema([
                        TextEntry::make('cv_original_name')
                            ->label('File'),
                        TextEntry::make('cv_size')
                            ->label('Size')
                            ->formatStateUsing(fn (?int $state): string => $state !== null ? Number::fileSize($state) : '—'),
                    ])
                    ->columns(2),
                Section::make('Review')
                    ->schema([
                        TextEntry::make('reviewer.name')
                            ->label('Reviewed by')
                            ->placeholder('Not reviewed yet'),
                        TextEntry::make('reviewed_at')
                            ->label('Reviewed at')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not reviewed yet'),
                    ])
                    ->columns(2),
            ]);
    }
}
