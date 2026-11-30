<?php

namespace App\Support\Blocks\Types;

use App\Models\LeadershipGroup;
use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Leadership grid — renders currently published Person records.
 *
 * The block stores presentation only. Names, roles and photographs always
 * come from the leadership module, so a draft or deleted person can never be
 * surfaced by stale block configuration.
 */
final class LeadershipGridBlock extends Block
{
    public function type(): string
    {
        return 'leadership_grid';
    }

    public function label(): string
    {
        return 'Leadership grid';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'Published leadership records, filtered by group and limited to a fixed count.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedUserGroup;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Leadership',
            'intro' => null,
            'type' => 'all',
            'limit' => 4,
            'show_link' => true,
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['required', 'string', 'max:180'],
            'intro' => ['nullable', 'string', 'max:600'],
            'type' => ['required', 'string', Rule::in(['all', ...self::groupSlugs()])],
            'limit' => ['required', 'integer', 'min:1', 'max:12'],
            'show_link' => ['required', 'boolean'],
        ];
    }

    /**
     * Slugs of the groups an editor may filter by. Read live so a group
     * added in admin is selectable here without a deploy. When the table
     * does not exist yet (a fresh install before migrations, or a
     * contract test without a database) the block still validates and
     * renders its default: all published people.
     *
     * @return array<int, string>
     */
    private static function groupSlugs(): array
    {
        if (! Schema::hasTable('leadership_groups')) {
            return [];
        }

        return LeadershipGroup::query()->ordered()->pluck('slug')->all();
    }

    /**
     * @return array<string, string>
     */
    private static function groupOptions(): array
    {
        return ['all' => 'All published people'] + LeadershipGroup::query()
            ->ordered()
            ->pluck('name', 'slug')
            ->all();
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Textarea::make('intro')
                ->rows(2)
                ->maxLength(600)
                ->columnSpanFull(),
            Select::make('type')
                ->label('Leadership group')
                ->options(fn (): array => Schema::hasTable('leadership_groups')
                    ? self::groupOptions()
                    : ['all' => 'All published people'])
                ->default('all')
                ->native(false)
                ->required(),
            TextInput::make('limit')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(12)
                ->default(4)
                ->required(),
            Toggle::make('show_link')
                ->label('Link to the full leadership page')
                ->default(true),
        ];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : null;
    }
}
