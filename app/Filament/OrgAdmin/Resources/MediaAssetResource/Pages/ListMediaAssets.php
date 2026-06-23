<?php

namespace App\Filament\OrgAdmin\Resources\MediaAssetResource\Pages;

use App\Filament\OrgAdmin\Resources\MediaAssetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMediaAssets extends ListRecords
{
    protected static string $resource = MediaAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

