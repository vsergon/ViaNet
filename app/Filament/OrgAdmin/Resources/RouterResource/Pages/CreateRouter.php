<?php

namespace App\Filament\OrgAdmin\Resources\RouterResource\Pages;

use App\Filament\OrgAdmin\Resources\RouterResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateRouter extends CreateRecord
{
    protected static string $resource = RouterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Encrypt password before saving
        if (isset($data['password'])) {
            $data['password_encrypted'] = encrypt($data['password']);
            unset($data['password']);
        }

        return $data;
    }
}
