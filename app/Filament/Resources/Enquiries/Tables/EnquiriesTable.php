<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Enums\EnquiryPurpose;
use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable(),
                TextColumn::make('project.name')
                    ->label('Project')
                    ->placeholder('General')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('purpose')
                    ->label('Purpose')
                    ->badge()
                    ->formatStateUsing(fn (EnquiryPurpose $state): string => $state->label()),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (EnquiryStatus $state): string => $state->label())
                    ->color(fn (EnquiryStatus $state): string => match ($state) {
                        EnquiryStatus::New => 'warning',
                        EnquiryStatus::Contacted => 'info',
                        EnquiryStatus::Converted => 'success',
                        EnquiryStatus::Closed => 'gray',
                    })
                    ->sortable(),
                IconColumn::make('email_sent_at')
                    ->label('Email sent')
                    ->boolean()
                    ->getStateUsing(fn (Enquiry $record): bool => $record->email_sent_at !== null),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(EnquiryStatus::options()),
                SelectFilter::make('purpose')
                    ->label('Purpose')
                    ->options(EnquiryPurpose::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (Enquiry $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (Enquiry $record): bool => ! $record->trashed()),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (Enquiry $record): bool => $record->trashed()),
                ]),
            ]);
    }
}
