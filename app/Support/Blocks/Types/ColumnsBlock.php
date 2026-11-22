<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Columns — a container block whose direct children must be Column
 * blocks (at most four). The column count is an author choice; the
 * renderer lays the columns out in a static grid.
 */
final class ColumnsBlock extends Block
{
    public function type(): string
    {
        return 'columns';
    }

    public function label(): string
    {
        return 'Columns';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'A row of two to four columns. Each column is a Column block.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedViewColumns;
    }

    public function isContainer(): bool
    {
        return true;
    }

    public function allowedChildTypes(): array
    {
        return ['column'];
    }

    public function maxChildCount(): int
    {
        return 4;
    }

    public function defaultConfig(): array
    {
        return [
            'columns' => 2,
            'gap' => 'medium',
        ];
    }

    public function rules(): array
    {
        return [
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'gap' => ['required', 'string', Rule::in(['small', 'medium', 'large'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('columns')
                ->label('Number of columns')
                ->options([2 => '2 columns', 3 => '3 columns', 4 => '4 columns'])
                ->default(2)
                ->native(false)
                ->required(),
            Select::make('gap')
                ->label('Gap between columns')
                ->options(['small' => 'Small gap', 'medium' => 'Medium gap', 'large' => 'Large gap'])
                ->default('medium')
                ->native(false)
                ->required(),
        ];
    }

    public function summary(array $config): ?string
    {
        return (int) ($config['columns'] ?? 2).' columns';
    }
}
