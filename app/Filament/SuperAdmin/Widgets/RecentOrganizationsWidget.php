<?php

namespace App\Filament\SuperAdmin\Widgets;

use App\Filament\SuperAdmin\Resources\OrganizationResource;
use App\Models\Organization;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentOrganizationsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Recently Registered Organizations';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Organization::withoutGlobalScopes()
                    ->latest()
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('slug')->color('gray'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'active' => 'success', 'suspended' => 'danger', default => 'gray',
                    }),
                TextColumn::make('subscription_plan')->badge(),
                TextColumn::make('members_count')
                    ->counts('members')
                    ->label('Members'),
                TextColumn::make('created_at')->dateTime()->label('Registered'),
            ]);
    }
}

