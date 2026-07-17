<?php

namespace App\Filament\OrgAdmin\Resources\AccessProfileResource\Pages;

use App\Filament\OrgAdmin\Resources\AccessProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAccessProfile extends EditRecord
{
    protected static string $resource = AccessProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
