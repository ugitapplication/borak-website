<?php

namespace App\Support\Blocks\Types;

use App\Models\Project;
use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Project Grid — renders published projects chosen by the author. Project
 * data itself is never copied into the block; the block stores only IDs and
 * display options. Unpublished or deleted projects drop out at query time.
 */
final class ProjectGridBlock extends Block
{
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
        return 'A responsive grid of hand-picked published projects.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedViewColumns;
    }

    public function defaultConfig(): array
    {
        return [
            'project_ids' => [],
            'columns' => 3,
            'limit' => 6,
            'show_excerpt' => true,
        ];
    }

    public function rules(): array
    {
        return [
            'project_ids' => ['required', 'array', 'min:1', 'max:12'],
            'project_ids.*' => ['integer', Rule::exists('projects', 'id')->whereNull('deleted_at')],
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'limit' => ['required', 'integer', 'min:1', 'max:12'],
            'show_excerpt' => ['boolean'],
        ];
    }

    public function formSchema(): array
    {
        return [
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
                ->columnSpanFull(),
            Select::make('columns')
                ->label('Columns')
                ->options([2 => '2 columns', 3 => '3 columns', 4 => '4 columns'])
                ->default(3)
                ->native(false)
                ->required(),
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
        ];
    }

    public function summary(array $config): ?string
    {
        $count = count((array) ($config['project_ids'] ?? []));

        return $count > 0 ? $count.' project'.($count === 1 ? '' : 's') : null;
    }

    protected function assertSemantics(array $config): void
    {
        $ids = array_map('intval', (array) ($config['project_ids'] ?? []));

        if (count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'A Project Grid block lists the same project more than once.',
            ]);
        }
    }
}
