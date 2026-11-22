<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Mortgage Calculator — a client-side instalment estimator. The visitor
 * enters every figure; nothing is stored and no Borak price, rate or
 * offer is baked in. The interest rate is labelled as the visitor's own
 * assumption. The calculation runs in the browser on submit; there is
 * no server call.
 */
final class MortgageCalculatorBlock extends Block
{
    public function type(): string
    {
        return 'mortgage_calculator';
    }

    public function label(): string
    {
        return 'Mortgage Calculator';
    }

    public function category(): string
    {
        return 'Real estate';
    }

    public function description(): string
    {
        return 'A client-side monthly instalment estimator. Visitors enter every figure.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedChartBar;
    }

    public function defaultConfig(): array
    {
        return [
            'heading' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:180'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Heading')
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : 'Mortgage calculator';
    }
}
