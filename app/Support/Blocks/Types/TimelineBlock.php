<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Timeline — the company's history as a vertical list of dated
 * milestones. Milestones come from the company profile unless the editor
 * lists their own; with neither, the section renders nothing.
 */
final class TimelineBlock extends Block
{
    public function type(): string
    {
        return 'timeline';
    }

    public function label(): string
    {
        return 'Timeline';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'A vertical timeline of company milestones, from the company profile or listed here.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedClock;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Our history.',
            'intro' => null,
            'items' => [],
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['required', 'string', 'max:180'],
            'intro' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array', 'max:20'],
            'items.*.year' => ['required', 'string', 'max:12'],
            'items.*.title' => ['required', 'string', 'max:120'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
        ];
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
                ->maxLength(500)
                ->columnSpanFull(),
            Repeater::make('items')
                ->label('Milestones')
                ->helperText('Leave empty to use the milestones from the company profile.')
                ->schema([
                    TextInput::make('year')
                        ->required()
                        ->maxLength(12)
                        ->placeholder('1991'),
                    TextInput::make('title')
                        ->required()
                        ->maxLength(120),
                    Textarea::make('description')
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->defaultItems(0)
                ->maxItems(20)
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        return [];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : null;
    }
}
