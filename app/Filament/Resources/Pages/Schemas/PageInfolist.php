<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Models\Page;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class PageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page')
                    ->schema([
                        TextEntry::make('title'),
                        TextEntry::make('slug')
                            ->label('Public URL')
                            ->formatStateUsing(fn (Page $record): string => url('/'.$record->slug))
                            ->copyable(),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (PageStatus $state): string => $state->label())
                            ->color(fn (PageStatus $state): string => match ($state) {
                                PageStatus::Published => 'success',
                                PageStatus::Scheduled => 'warning',
                                PageStatus::Changed => 'warning',
                                PageStatus::Draft => 'gray',
                                default => 'gray',
                            }),
                        TextEntry::make('template')
                            ->formatStateUsing(fn (?string $state): string => config('pages.templates.'.$state, $state ?? 'Default')),
                        TextEntry::make('published_at')
                            ->label('Publication time')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not scheduled'),
                        TextEntry::make('excerpt')
                            ->placeholder('No summary')
                            ->columnSpanFull(),
                        TextEntry::make('requires_review')
                            ->label('Requires review')
                            ->formatStateUsing(fn (?bool $state): string => $state ? 'Yes — a reviewer must approve it before it can go live' : 'No'),
                    ])
                    ->columns(2),
                Section::make('Content')
                    ->schema([
                        // Isolated render, never raw HTML: the page is
                        // shown exactly as visitors see it inside an
                        // iframe pointed at the same draft-aware embed
                        // route the Preview tab uses. Injecting the
                        // rendered blocks straight into the admin let
                        // public-page elements escape their layout —
                        // the Landmarks progress fill is absolutely
                        // positioned against a Tailwind `relative`
                        // track that has no `relative` utility in the
                        // admin document, so it fell back to the
                        // viewport and painted a solid brand-blue
                        // block over the sidebar and left column.
                        // An iframe cannot paint over admin chrome.
                        View::make('filament.resources.pages.pages.view-page-content')
                            ->viewData(fn (View $view): array => [
                                'previewUrl' => $view->getRecord() instanceof Page
                                    ? route('admin.pages.preview', ['page' => $view->getRecord(), 'embed' => 1])
                                    : null,
                            ]),
                    ]),
                Section::make('SEO')
                    ->schema([
                        TextEntry::make('meta_title')
                            ->label('Meta title')
                            ->placeholder('Uses the page title'),
                        TextEntry::make('meta_description')
                            ->label('Meta description')
                            ->placeholder('Uses the excerpt'),
                        TextEntry::make('canonical_url')
                            ->label('Canonical URL')
                            ->placeholder('Uses the page public URL'),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Section::make('Publication history')
                    ->schema([
                        RepeatableEntry::make('publicationEvents')
                            ->hiddenLabel()
                            ->placeholder('No publication events yet')
                            ->schema([
                                TextEntry::make('event')
                                    ->badge()
                                    ->formatStateUsing(fn (PublicationEventType $state): string => $state->label())
                                    ->color(fn (PublicationEventType $state): string => $state->color()),
                                TextEntry::make('scheduled_for')
                                    ->label('Scheduled for')
                                    ->dateTime(timezone: config('publishing.timezone'))
                                    ->placeholder('—'),
                                TextEntry::make('actor.name')
                                    ->label('By')
                                    ->placeholder('Scheduler'),
                                TextEntry::make('created_at')
                                    ->label('Recorded')
                                    ->dateTime(timezone: config('publishing.timezone')),
                                TextEntry::make('remarks')
                                    ->hiddenLabel()
                                    ->columnSpanFull(),
                            ])
                            ->columns(4),
                    ])
                    ->collapsible()
                    ->collapsed(),
                Section::make('Audit')
                    ->schema([
                        TextEntry::make('creator.name')
                            ->label('Created by')
                            ->placeholder('System'),
                        TextEntry::make('updater.name')
                            ->label('Last updated by')
                            ->placeholder('System'),
                        TextEntry::make('created_at')
                            ->dateTime(),
                        TextEntry::make('updated_at')
                            ->dateTime(),
                    ])
                    ->columns(2)
                    ->collapsible(),
            ]);
    }
}
