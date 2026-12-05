<?php

namespace App\Support\Blocks\Types;

use App\Models\Project;
use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Project Grid — the Featured Projects section. Renders published projects
 * as a dark mosaic gallery with status filtering. Project data itself is
 * never copied into the block; the block stores only display options and,
 * in manual source mode, the chosen project IDs. Unpublished or deleted
 * projects drop out at query time.
 *
 * Source modes:
 *   - manual: the author hand-picks projects (project_ids, config order).
 *   - featured: published projects flagged is_featured, in display order.
 *
 * The legacy `columns` key stays in the defaults so stored configurations
 * keep validating; the section layout itself is fixed by design.
 */
final class ProjectGridBlock extends Block
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_FEATURED = 'featured';

    /**
     * The category filter chips on the homepage Featured section (ERA
     * port, Phase 3). The three slugs are the plan's scope decision;
     * the chip labels and slugs themselves always resolve from the
     * ProjectCategory rows in the CMS — a category that does not
     * exist renders no chip. Never hard-code a category name here.
     */
    public const FILTER_CATEGORY_SLUGS = ['residential', 'commercial', 'hospitality'];

    public function type(): string
    {
        return 'project_grid';
    }

    public function label(): string
    {
        return 'Project Grid';
    }

    public function category(): string
    {
        return 'Projects';
    }

    public function description(): string
    {
        return 'A gallery of featured or hand-picked published projects.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedViewColumns;
    }

    public function defaultConfig(): array
    {
        return [
            'source' => self::SOURCE_MANUAL,
            'eyebrow' => null,
            'heading' => null,
            'project_ids' => [],
            'columns' => 3,
            'limit' => 6,
            'show_excerpt' => true,
            'show_view_all' => true,
            'view_all_label' => 'View all projects',
            'view_all_url' => '/projects',
        ];
    }

    public function rules(): array
    {
        return [
            'source' => ['required', 'string', Rule::in([self::SOURCE_MANUAL, self::SOURCE_FEATURED])],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['nullable', 'string', 'max:180'],
            'project_ids' => ['required_if:source,manual', 'nullable', 'array', 'max:12'],
            'project_ids.*' => ['integer', Rule::exists('projects', 'id')->whereNull('deleted_at')],
            'columns' => ['nullable', 'integer', Rule::in([2, 3, 4])],
            'limit' => ['required', 'integer', 'min:1', 'max:12'],
            'show_excerpt' => ['boolean'],
            'show_view_all' => ['boolean'],
            'view_all_label' => ['nullable', 'string', 'max:60'],
            'view_all_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('source')
                ->label('Project source')
                ->options([
                    self::SOURCE_FEATURED => 'Featured projects (automatic)',
                    self::SOURCE_MANUAL => 'Hand-picked projects',
                ])
                ->default(self::SOURCE_MANUAL)
                ->native(false)
                ->required()
                ->live()
                ->helperText('Featured mode shows published projects flagged as featured, in their display order.'),
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->maxLength(120)
                ->placeholder('Featured projects'),
            TextInput::make('heading')
                ->label('Heading')
                ->maxLength(180)
                ->placeholder('Signature developments'),
            Select::make('project_ids')
                ->label('Projects')
                ->multiple()
                ->searchable()
                ->getSearchResultsUsing(function (string $search): array {
                    return Project::query()
                        ->published()
                        ->where('name', 'like', '%'.$search.'%')
                        ->orderBy('name')
                        ->limit(50)
                        ->pluck('name', 'id')
                        ->all();
                })
                ->getOptionLabelsUsing(fn (array $values): array => Project::query()
                    ->whereIn('id', $values)
                    ->pluck('name', 'id')
                    ->all())
                ->helperText('Only published projects can be selected.')
                ->visible(fn (Get $get): bool => $get('source') !== self::SOURCE_FEATURED)
                ->columnSpanFull(),
            TextInput::make('limit')
                ->label('Maximum projects')
                ->numeric()
                ->minValue(1)
                ->maxValue(12)
                ->default(6)
                ->required(),
            Toggle::make('show_excerpt')
                ->label('Show project summary')
                ->default(true),
            Toggle::make('show_view_all')
                ->label('Show “view all” link')
                ->default(true)
                ->live(),
            TextInput::make('view_all_label')
                ->label('“View all” label')
                ->maxLength(60)
                ->default('View all projects')
                ->visible(fn (Get $get): bool => (bool) $get('show_view_all')),
            TextInput::make('view_all_url')
                ->label('“View all” link')
                ->maxLength(255)
                ->default('/projects')
                ->visible(fn (Get $get): bool => (bool) $get('show_view_all')),
        ];
    }

    public function summary(array $config): ?string
    {
        if (($config['source'] ?? self::SOURCE_MANUAL) === self::SOURCE_FEATURED) {
            return 'Featured projects';
        }

        $count = count((array) ($config['project_ids'] ?? []));

        return $count > 0 ? $count.' project'.($count === 1 ? '' : 's') : null;
    }

    protected function assertSemantics(array $config): void
    {
        $ids = array_map('intval', (array) ($config['project_ids'] ?? []));

        if (($config['source'] ?? self::SOURCE_MANUAL) === self::SOURCE_MANUAL && $ids === []) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'A Project Grid block in manual mode must list at least one project.',
            ]);
        }

        if (count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'A Project Grid block lists the same project more than once.',
            ]);
        }
    }
}
