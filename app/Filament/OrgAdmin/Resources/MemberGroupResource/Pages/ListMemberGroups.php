<?php

namespace App\Filament\OrgAdmin\Resources\MemberGroupResource\Pages;

use App\Filament\OrgAdmin\Resources\MemberGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMemberGroups extends ListRecords
{
    protected static string $resource = MemberGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

