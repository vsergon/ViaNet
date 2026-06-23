<?php

namespace App\Filament\OrgAdmin\Resources\AdvertisementResource\Pages;

use App\Filament\OrgAdmin\Resources\AdvertisementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdvertisement extends EditRecord
{
    protected static string $resource = AdvertisementResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

