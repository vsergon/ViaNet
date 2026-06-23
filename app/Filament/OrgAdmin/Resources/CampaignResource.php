<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\CampaignResource\Pages\CreateCampaign;
use App\Filament\OrgAdmin\Resources\CampaignResource\Pages\EditCampaign;
use App\Filament\OrgAdmin\Resources\CampaignResource\Pages\ListCampaigns;
use App\Models\Advertisement;
use App\Models\Campaign;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return 'Advertising';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Campaign Details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    DatePicker::make('start_date')
                        ->nullable(),

                    DatePicker::make('end_date')
                        ->nullable()
                        ->afterOrEqual('start_date'),

                    Select::make('status')
                        ->required()
                        ->options([
                            'active'    => 'Active',
                            'inactive'  => 'Inactive',
                            'scheduled' => 'Scheduled',
                            'ended'     => 'Ended',
                        ]),
                ]),

            Section::make('Advertisements')
                ->schema([
                    Select::make('advertisements')
                        ->label('Linked Advertisements')
                        ->relationship('advertisements', 'title')
                        ->multiple()
                        ->preload()
                        ->searchable()
                        ->options(fn () => Advertisement::query()
                            ->where('organization_id', auth()->user()?->organization_id)
                            ->where('status', 'active')
                            ->pluck('title', 'id')),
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

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'active'    => 'success',
                        'scheduled' => 'info',
                        'ended'     => 'gray',
                        'inactive'  => 'gray',
                        default     => 'gray',
                    }),

                TextColumn::make('start_date')
                    ->date()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('end_date')
                    ->date()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('advertisements_count')
                    ->counts('advertisements')
                    ->label('Ads')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active'    => 'Active',
                        'inactive'  => 'Inactive',
                        'scheduled' => 'Scheduled',
                        'ended'     => 'Ended',
                    ]),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListCampaigns::route('/'),
            'create' => CreateCampaign::route('/create'),
            'edit'   => EditCampaign::route('/{record}/edit'),
        ];
    }
}
