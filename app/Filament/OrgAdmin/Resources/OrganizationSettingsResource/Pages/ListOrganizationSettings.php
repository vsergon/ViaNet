<?php

namespace App\Filament\OrgAdmin\Resources\OrganizationSettingsResource\Pages;

use App\Filament\OrgAdmin\Resources\OrganizationSettingsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrganizationSettings extends ListRecords
{
    protected static string $resource = OrganizationSettingsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
