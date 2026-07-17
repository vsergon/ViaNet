<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\AdvertisementResource\Pages\CreateAdvertisement;
use App\Filament\OrgAdmin\Resources\AdvertisementResource\Pages\EditAdvertisement;
use App\Filament\OrgAdmin\Resources\AdvertisementResource\Pages\ListAdvertisements;
use App\Models\Advertisement;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdvertisementResource extends Resource
{
    protected static ?string $model = Advertisement::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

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
            Section::make('Advertisement Details')
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Textarea::make('description')
                        ->rows(3)
                        ->columnSpanFull(),

                    Select::make('media_type')
                        ->required()
                        ->options([
                            'image' => 'Image',
                            'video' => 'Video',
                            'html'  => 'HTML',
                        ]),

                    Select::make('status')
                        ->required()
                        ->options([
                            'active'   => 'Active',
                            'inactive' => 'Inactive',
                            'draft'    => 'Draft',
                        ]),

                    FileUpload::make('file_path')
                        ->required()
                        ->label('Ad Media')
                        ->disk('public')
                        ->directory(fn () => 'organizations/'.auth()->user()?->organization_id.'/advertisements')
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                            'video/mp4',
                            'video/webm',
                            'text/html',
                        ])
                        ->maxSize(51200)
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),

                    TextInput::make('duration_seconds')
                        ->label('Duration (seconds)')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->suffix('sec'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('file_path')
                    ->disk('public')
                    ->label('Preview')
                    ->square()
                    ->toggleable(),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('media_type')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'video' => 'danger',
                        'html'  => 'warning',
                        default => 'info',
                    }),

                TextColumn::make('duration_seconds')
                    ->label('Duration')
                    ->formatStateUsing(fn ($state) => $state ? "{$state}s" : '—'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'active'   => 'success',
                        'draft'    => 'warning',
                        'inactive' => 'gray',
                        default    => 'gray',
                    }),

                TextColumn::make('ad_impressions_count')
                    ->counts('adImpressions')
                    ->label('Impressions')
                    ->sortable(),

                TextColumn::make('ad_clicks_count')
                    ->counts('adClicks')
                    ->label('Clicks')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active'   => 'Active',
                        'inactive' => 'Inactive',
                        'draft'    => 'Draft',
                    ]),

                SelectFilter::make('media_type')
                    ->options([
                        'image' => 'Image',
                        'video' => 'Video',
                        'html'  => 'HTML',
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
            'index'  => ListAdvertisements::route('/'),
            'create' => CreateAdvertisement::route('/create'),
            'edit'   => EditAdvertisement::route('/{record}/edit'),
        ];
    }
}
