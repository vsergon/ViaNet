<?php

namespace App\Filament\OrgAdmin\Resources\VoucherResource\Pages;

use App\Filament\OrgAdmin\Resources\VoucherResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateVoucher extends CreateRecord
{
    protected static string $resource = VoucherResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['generated_by'] = auth()->user()->name;
        
        return $data;
    }
}
