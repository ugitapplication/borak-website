<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewPage extends ViewRecord
{
    protected static string $resource = PageResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Page details';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->authorize('update'),
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (Page $record): string => PageResource::getUrl('history', ['record' => $record]))
                ->authorize('view'),
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->url(fn (Page $record): string => route('admin.pages.preview', $record))
                ->openUrlInNewTab()
                ->authorize('view'),
        ];
    }
}
