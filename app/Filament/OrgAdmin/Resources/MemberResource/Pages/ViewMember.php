<?php

namespace App\Filament\OrgAdmin\Resources\MemberResource\Pages;

use App\Filament\OrgAdmin\Resources\MemberResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMember extends ViewRecord
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}

