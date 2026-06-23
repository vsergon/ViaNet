<?php

namespace App\Filament\OrgAdmin\Resources\MemberGroupResource\Pages;

use App\Filament\OrgAdmin\Resources\MemberGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMemberGroup extends EditRecord
{
    protected static string $resource = MemberGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

