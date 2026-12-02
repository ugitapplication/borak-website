<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Support\Pages\PageContentRenderer;
use App\Support\Projects\ProjectSpecifications;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('slug')
                            ->label('Public URL')
                            ->formatStateUsing(fn (Project $record): string => url('/projects/'.$record->slug))
                            ->copyable(),
                        TextEntry::make('code')
                            ->label('Project code')
                            ->placeholder('—'),
                        TextEntry::make('category.name')
                            ->label('Category')
                            ->placeholder('—'),
                        TextEntry::make('project_status')
                            ->label('Project status')
                            ->badge()
                            ->formatStateUsing(fn (ProjectStatus $state): string => $state->label())
                            ->color(fn (ProjectStatus $state): string => match ($state) {
                                ProjectStatus::Completed => 'success',
                                ProjectStatus::OnHold => 'warning',
                                ProjectStatus::Ongoing => 'info',
                                ProjectStatus::Upcoming => 'gray',
                            }),
                        TextEntry::make('publication_status')
                            ->label('Publication')
                            ->badge()
                            ->formatStateUsing(fn (PublicationStatus $state): string => $state->label())
                            ->color(fn (PublicationStatus $state): string => match ($state) {
                                PublicationStatus::Published => 'success',
                                PublicationStatus::Scheduled => 'warning',
                                PublicationStatus::Changed => 'warning',
                                PublicationStatus::Draft => 'gray',
                                default => 'gray',
                            }),
                        TextEntry::make('published_at')
                            ->label('Publication time')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not scheduled'),
                        TextEntry::make('is_featured')
                            ->label('Featured')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                            ->color(fn (bool $state): string => $state ? 'warning' : 'gray'),
                        TextEntry::make('display_order')
                            ->label('Display order'),
                    ])
                    ->columns(2),
                Section::make('Descriptions')
                    ->schema([
                        TextEntry::make('short_description')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('detailed_description')
                            ->hiddenLabel()
                            ->formatStateUsing(fn (Project $record): HtmlString => new HtmlString(
                                filled($record->detailed_description)
                                    ? PageContentRenderer::sanitizer()->sanitize((string) $record->detailed_description)
                                    : '',
                            ))
                            ->html()
                            ->placeholder('No description yet')
                            ->columnSpanFull(),
                    ]),
                Section::make('Project details')
                    ->schema([
                        TextEntry::make('address')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('city')
                            ->placeholder('—'),
                        TextEntry::make('area')
                            ->placeholder('—'),
                        TextEntry::make('postal_code')
                            ->label('Postal code')
                            ->placeholder('—'),
                        TextEntry::make('coordinates')
                            ->label('Coordinates')
                            ->state(fn (Project $record): ?string => $record->hasCoordinates()
                                ? $record->latitude.', '.$record->longitude
                                : null)
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('land_area_value')
                            ->label('Land area')
                            ->formatStateUsing(fn (?string $state, Project $record): string => self::landArea($state, $record))
                            ->placeholder('—'),
                        TextEntry::make('building_count')
                            ->label('Buildings')
                            ->placeholder('—'),
                        TextEntry::make('floor_count')
                            ->label('Floors')
                            ->placeholder('—'),
                        TextEntry::make('floor_label')
                            ->label('Floor label')
                            ->placeholder('—'),
                        TextEntry::make('basement_count')
                            ->label('Basements')
                            ->placeholder('—'),
                        TextEntry::make('total_units')
                            ->label('Total units')
                            ->placeholder('—'),
                        TextEntry::make('parking_info')
                            ->label('Parking')
                            ->placeholder('—'),
                        TextEntry::make('parking_spaces')
                            ->label('Parking spaces')
                            ->placeholder('—'),
                        TextEntry::make('construction_started_at')
                            ->label('Construction start')
                            ->date()
                            ->placeholder('—'),
                        TextEntry::make('expected_completion_at')
                            ->label('Expected completion')
                            ->date()
                            ->placeholder('—'),
                        TextEntry::make('actual_completion_at')
                            ->label('Actual completion')
                            ->date()
                            ->placeholder('—'),
                        TextEntry::make('architect')
                            ->placeholder('—'),
                        TextEntry::make('rajuk_approval_ref')
                            ->label('RAJUK approval ref')
                            ->placeholder('—'),
                    ])
                    ->columns(3),
                Section::make('Specifications')
                    ->schema([
                        TextEntry::make('specifications')
                            ->hiddenLabel()
                            ->state(fn (Project $record): string => self::specificationsHtml(
                                ProjectSpecifications::forDisplay($record->specifications),
                            ))
                            ->html()
                            ->placeholder('No additional specifications yet')
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
                Section::make('Amenities')
                    ->schema([
                        TextEntry::make('amenities')
                            ->hiddenLabel()
                            ->state(fn (Project $record): ?string => $record->amenities()->pluck('name')->implode(', ') ?: null)
                            ->placeholder('No amenities assigned')
                            ->columnSpanFull(),
                    ]),
                Section::make('Media')
                    ->schema([
                        TextEntry::make('cover')
                            ->label('Cover image')
                            ->state(fn (Project $record): string => $record->coverReference?->media?->title
                                ?: $record->coverReference?->media?->original_name
                                ?: '—'),
                        TextEntry::make('gallery_count')
                            ->label('Gallery images')
                            ->state(fn (Project $record): int => $record->galleryReferences()->count()),
                        TextEntry::make('floor_plan_count')
                            ->label('Floor plans')
                            ->state(fn (Project $record): int => $record->floorPlanReferences()->count()),
                        TextEntry::make('brochure_count')
                            ->label('Brochures')
                            ->state(fn (Project $record): int => $record->brochureReferences()->count()),
                        TextEntry::make('document_count')
                            ->label('Documents')
                            ->state(fn (Project $record): int => $record->documentReferences()->count()),
                    ])
                    ->columns(2),
                Section::make('SEO')
                    ->schema([
                        TextEntry::make('seo_title')
                            ->label('SEO title')
                            ->placeholder('Uses the project name'),
                        TextEntry::make('seo_description')
                            ->label('SEO description')
                            ->placeholder('Uses the short description'),
                        TextEntry::make('canonical_url')
                            ->label('Canonical URL')
                            ->placeholder('Uses the project public URL')
                            ->columnSpanFull(),
                        TextEntry::make('internal_source_note')
                            ->label('Internal source note')
                            ->placeholder('No source recorded')
                            ->columnSpanFull(),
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

    private static function landArea(?string $value, Project $record): string
    {
        if (blank($value)) {
            return '';
        }

        $unit = $record->land_area_unit instanceof LandAreaUnit
            ? $record->land_area_unit->label()
            : (string) $record->land_area_unit;

        return trim($value.' '.$unit);
    }

    /**
     * @param  list<array{group: string, items: list<array{label: string, value: string}>}>  $groups
     */
    private static function specificationsHtml(array $groups): string
    {
        if ($groups === []) {
            return '';
        }

        $html = '';

        foreach ($groups as $group) {
            $html .= '<p><strong>'.e($group['group']).'</strong></p><dl>';

            foreach ($group['items'] as $item) {
                $html .= '<dt>'.e($item['label']).'</dt><dd>'.e($item['value']).'</dd>';
            }

            $html .= '</dl>';
        }

        return $html;
    }
}
