<?php

namespace App\Filament\Resources\Navigation\Schemas;

use App\Filament\Blocks\Components\MediaPickerField;
use App\Models\NavigationItem;
use App\Rules\ValidNavigationParent;
use App\Rules\ValidPublicPreviewableFile;
use App\Support\Navigation\NavigationParentOptions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;

class NavigationItemForm
{
    /**
     * The tree editor passes $withOrderField as false: drag owns the
     * order there, so the number field is hidden. The flat create and
     * edit pages keep the default true and are unchanged.
     */
    public static function configure(Schema $schema, bool $withOrderField = true): Schema
    {
        return $schema
            ->components([
                Section::make('Link')
                    ->description('Choose a CMS page, a custom URL or a file. An item links to exactly one destination.')
                    ->schema([
                        TextInput::make('label')
                            ->required()
                            ->maxLength(100)
                            ->autofocus()
                            ->helperText('Shown in the menu. Keep it short.'),
                        Select::make('link_type')
                            ->label('Link type')
                            ->options([
                                'page' => 'CMS page',
                                'url' => 'Custom URL',
                                'file' => 'File',
                            ])
                            ->default('page')
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === 'page') {
                                    $set('url', null);
                                    $set('media_id', null);
                                } elseif ($state === 'url') {
                                    $set('page_id', null);
                                    $set('media_id', null);
                                } else {
                                    $set('page_id', null);
                                    $set('url', null);
                                    $set('target', NavigationItem::TARGET_BLANK);
                                }
                            }),
                        Select::make('page_id')
                            ->label('CMS page')
                            ->relationship(
                                name: 'page',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->orderBy('title'),
                            )
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required(fn (Get $get): bool => $get('link_type') === 'page')
                            ->visible(fn (Get $get): bool => $get('link_type') === 'page')
                            ->exists(
                                table: 'pages',
                                column: 'id',
                                modifyRuleUsing: fn (Exists $rule): Exists => $rule->whereNull('deleted_at'),
                            )
                            ->helperText('Draft or unpublished pages stay hidden from the public menu until they are published.')
                            ->columnSpanFull(),
                        TextInput::make('url')
                            ->label('Custom URL')
                            ->maxLength(2048)
                            ->required(fn (Get $get): bool => $get('link_type') === 'url')
                            ->visible(fn (Get $get): bool => $get('link_type') === 'url')
                            ->placeholder('/projects or https://example.com/page')
                            ->helperText('Enter a site path starting with "/" (for example /projects) or a full http:// / https:// URL.')
                            ->columnSpanFull(),
                        MediaPickerField::make('media_id')
                            ->label('File')
                            ->files()
                            ->required(fn (Get $get): bool => $get('link_type') === 'file')
                            ->visible(fn (Get $get): bool => $get('link_type') === 'file')
                            ->rule(new ValidPublicPreviewableFile)
                            ->helperText('Choose a PDF or an image from the Media Library, or upload one here. Visitors see it in a new tab — PDFs and images preview in the browser.')
                            ->columnSpanFull(),
                        Select::make('target')
                            ->label('Open in')
                            ->options(NavigationItem::targets())
                            ->default(NavigationItem::TARGET_SELF)
                            ->required()
                            ->native(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive items never appear on the public site.'),
                    ])
                    ->columns(2),
                Section::make('Placement')
                    ->description('Location, hierarchy, and order. Each location is rendered independently.')
                    ->schema([
                        Select::make('location')
                            ->options(NavigationItem::locations())
                            ->default(NavigationItem::LOCATION_HEADER)
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('parent_id', null);
                            })
                            ->helperText('Header and footer menus are kept separate.'),
                        Select::make('parent_id')
                            ->label('Parent item')
                            ->options(fn (Get $get, ?NavigationItem $record): array => NavigationParentOptions::for($get('location'), $record))
                            ->searchable()
                            ->native(false)
                            ->placeholder('Top level')
                            ->rule(fn (Get $get, ?NavigationItem $record): ValidNavigationParent => new ValidNavigationParent($record, $get('location')))
                            ->helperText('Optional. Menus support at most two submenu levels.'),
                        TextInput::make('sort_order')
                            ->label('Order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->visible($withOrderField)
                            ->helperText('Lower numbers appear first. You can also drag rows in the list.'),
                    ])
                    ->columns(2),
            ]);
    }
}
