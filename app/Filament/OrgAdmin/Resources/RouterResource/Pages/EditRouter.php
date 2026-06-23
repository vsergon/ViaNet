<?php

namespace App\Filament\OrgAdmin\Resources\RouterResource\Pages;

use App\Filament\OrgAdmin\Resources\RouterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRouter extends EditRecord
{
    protected static string $resource = RouterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Encrypt password if it's being changed
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password_encrypted'] = encrypt($data['password']);
            unset($data['password']);
        }

        return $data;
    }
}
