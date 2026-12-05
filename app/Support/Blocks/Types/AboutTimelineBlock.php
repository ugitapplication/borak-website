<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Timeline — About (ERA). Our Journey: the company's verified
 * milestones as a timeline whose progress line is scroll-linked — the
 * fill grows as the visitor scrolls through the section, and each
 * year marker reveals in turn. Milestones come from the block's items,
 * falling back to the company profile, like the generic Timeline.
 *
 * Config shape is identical to the generic Timeline block, so an
 * existing About timeline converts by type change only.
 */
final class AboutTimelineBlock extends Block
{
    public function type(): string
    {
        return 'about-timeline';
    }

    public function label(): string
    {
        return 'Timeline — About (ERA)';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'The About page journey: verified milestones on a scroll-linked progress line.';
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
