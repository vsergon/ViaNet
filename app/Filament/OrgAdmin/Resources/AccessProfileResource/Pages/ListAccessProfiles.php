<?php

namespace App\Filament\OrgAdmin\Resources\AccessProfileResource\Pages;

use App\Filament\OrgAdmin\Resources\AccessProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAccessProfiles extends ListRecords
{
    protected static string $resource = AccessProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
