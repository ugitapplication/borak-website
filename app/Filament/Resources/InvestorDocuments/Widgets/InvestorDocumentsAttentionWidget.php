<?php

namespace App\Filament\Resources\InvestorDocuments\Widgets;

use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Models\InvestorDocument;
use Filament\Widgets\Widget;

/**
 * Quiet banner above the Investor Documents list while any row is
 * missing its fiscal year or its file: the two things Finance still
 * has to fix before the public page is clean. Hidden when nothing
 * needs attention.
 */
class InvestorDocumentsAttentionWidget extends Widget
{
    protected string $view = 'filament.resources.investor-documents.widgets.investor-documents-attention';

    protected int|string|array $columnSpan = 'full';

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return InvestorDocument::query()->needsAttention()->exists();
    }

    protected function getViewData(): array
    {
        return [
            'attentionCount' => InvestorDocument::query()->needsAttention()->count(),
            'attentionUrl' => InvestorDocumentResource::getUrl('index', [
                // List pages bind the table filters to the `filters`
                // query key (Livewire #[Url(as: 'filters')]), not
                // `tableFilters`: that key is silently ignored.
                'filters' => ['needs_attention' => ['value' => true]],
            ]),
        ];
    }
}
