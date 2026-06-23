<?php

namespace App\Filament\OrgAdmin\Widgets;

use App\Filament\OrgAdmin\Resources\WifiSessionResource;
use App\Models\WifiSession;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentSessionsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Recent WiFi Sessions';

    public function table(Table $table): Table
    {
        $orgId = auth()->user()?->organization_id;

        return $table
            ->query(
                WifiSession::withoutGlobalScopes()
                    ->where('organization_id', $orgId)
                    ->latest('session_start')
                    ->limit(15)
            )
            ->columns([
                TextColumn::make('session_start')
                    ->label('Started')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('login_method')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'member'            => 'success',
                        'returning_visitor' => 'info',
                        default             => 'gray',
                    }),

                TextColumn::make('member.full_name')
                    ->label('Member')
                    ->placeholder('Guest'),

                TextColumn::make('ip_address')
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('browser')
                    ->placeholder('—'),

                TextColumn::make('operating_system')
                    ->placeholder('—'),
            ]);
    }
}

