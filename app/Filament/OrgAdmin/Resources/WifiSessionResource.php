<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\WifiSessionResource\Pages\ListWifiSessions;
use App\Filament\OrgAdmin\Resources\WifiSessionResource\Pages\ViewWifiSession;
use App\Models\WifiSession;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WifiSessionResource extends Resource
{
    protected static ?string $model = WifiSession::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wifi';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return 'Analytics';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Session Details')
                ->columns(3)
                ->schema([
                    TextEntry::make('id')->copyable()->label('Session ID'),
                    TextEntry::make('login_method')->badge()
                        ->color(fn ($state) => match ($state) {
                            'member'            => 'success',
                            'returning_visitor' => 'info',
                            default             => 'gray',
                        }),
                    TextEntry::make('session_start')->dateTime(),
                    TextEntry::make('session_end')->dateTime()->placeholder('Active / No limit'),
                    TextEntry::make('member.full_name')->label('Member')->placeholder('Guest'),
                ]),

            Section::make('Device Information')
                ->columns(3)
                ->schema([
                    TextEntry::make('device_mac')->copyable()->placeholder('—'),
                    TextEntry::make('device_name')->placeholder('—'),
                    TextEntry::make('ip_address')->copyable()->placeholder('—'),
                    TextEntry::make('browser')->placeholder('—'),
                    TextEntry::make('operating_system')->placeholder('—'),
                    TextEntry::make('device_fingerprint')->copyable()->limit(20)->placeholder('—'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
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
                    ->searchable()
                    ->placeholder('Guest'),

                TextColumn::make('device_name')
                    ->placeholder('—'),

                TextColumn::make('ip_address')
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('browser')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('operating_system')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('session_end')
                    ->label('Expires')
                    ->dateTime()
                    ->placeholder('No limit')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('login_method')
                    ->options([
                        'guest'             => 'Guest',
                        'member'            => 'Member',
                        'returning_visitor' => 'Returning Visitor',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->defaultSort('session_start', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWifiSessions::route('/'),
            'view'  => ViewWifiSession::route('/{record}'),
        ];
    }
}
