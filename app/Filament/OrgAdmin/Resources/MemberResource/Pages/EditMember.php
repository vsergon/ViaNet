<?php

namespace App\Filament\OrgAdmin\Resources\MemberResource\Pages;

use App\Filament\OrgAdmin\Resources\MemberResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMember extends EditRecord
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

