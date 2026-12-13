<?php

namespace App\Filament\Resources\PopupNotices\Pages;

use App\Filament\Resources\PopupNotices\PopupNoticeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPopupNotices extends ListRecords
{
    protected static string $resource = PopupNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
