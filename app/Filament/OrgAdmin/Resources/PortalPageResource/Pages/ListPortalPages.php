<?php

namespace App\Filament\OrgAdmin\Resources\PortalPageResource\Pages;

use App\Filament\OrgAdmin\Resources\PortalPageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPortalPages extends ListRecords
{
    protected static string $resource = PortalPageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

