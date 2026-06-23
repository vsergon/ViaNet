<?php

namespace App\Filament\OrgAdmin\Resources\PortalPageResource\Pages;

use App\Filament\OrgAdmin\Resources\PortalPageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPortalPage extends EditRecord
{
    protected static string $resource = PortalPageResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

