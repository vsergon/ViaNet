<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\AccessProfileResource\Pages\CreateAccessProfile;
use App\Filament\OrgAdmin\Resources\AccessProfileResource\Pages\EditAccessProfile;
use App\Filament\OrgAdmin\Resources\AccessProfileResource\Pages\ListAccessProfiles;
use App\Models\AccessProfile;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AccessProfileResource extends Resource
{
    protected static ?string $model = AccessProfile::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string|\UnitEnum|null $navigationGroup = 'Access';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Access Profile')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->unique(
                            table: 'access_profiles',
                            column: 'name',
                            ignorable: fn ($record) => $record,
                            modifyRuleUsing: fn ($rule) => $rule->where(
                                'organization_id',
                                auth()->user()?->organization_id,
                            ),
                        )
                        ->columnSpanFull(),

                    TextInput::make('download_limit')
                        ->label('Download Limit')
                        ->numeric()
                        ->minValue(0)
                        ->suffix('Kbps')
                        ->nullable(),

                    TextInput::make('upload_limit')
                        ->label('Upload Limit')
                        ->numeric()
                        ->minValue(0)
                        ->suffix('Kbps')
                        ->nullable(),

                    TextInput::make('session_limit')
                        ->label('Session Limit')
                        ->numeric()
                        ->minValue(1)
                        ->suffix('minutes')
                        ->nullable(),

                    Select::make('status')
                        ->required()
                        ->options([
                            'active' => 'Active',
                            'inactive' => 'Inactive',
                        ])
                        ->default('active'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('download_limit')
                    ->label('Down')
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state} Kbps" : 'Unlimited')
                    ->sortable(),

                TextColumn::make('upload_limit')
                    ->label('Up')
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state} Kbps" : 'Unlimited')
                    ->sortable(),

                TextColumn::make('session_limit')
                    ->label('Session')
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state} min" : 'Unlimited')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccessProfiles::route('/'),
            'create' => CreateAccessProfile::route('/create'),
            'edit' => EditAccessProfile::route('/{record}/edit'),
        ];
    }
}
