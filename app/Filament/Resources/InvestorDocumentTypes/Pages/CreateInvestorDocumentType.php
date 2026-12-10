<?php

namespace App\Filament\Resources\InvestorDocumentTypes\Pages;

use App\Filament\Resources\InvestorDocumentTypes\InvestorDocumentTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInvestorDocumentType extends CreateRecord
{
    protected static string $resource = InvestorDocumentTypeResource::class;

    public static bool $formActionsAreSticky = true;
}
