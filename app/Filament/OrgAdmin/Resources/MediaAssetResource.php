<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\MediaAssetResource\Pages\CreateMediaAsset;
use App\Filament\OrgAdmin\Resources\MediaAssetResource\Pages\ListMediaAssets;
use App\Models\MediaAsset;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'file_name';

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return 'Portal';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Asset Details')
                ->columns(2)
                ->schema([
                    TextInput::make('file_name')
                        ->required()
                        ->maxLength(255),

                    FileUpload::make('file_path')
                        ->required()
                        ->label('File')
                        ->disk('public')
                        ->directory(fn () => 'organizations/'.auth()->user()?->organization_id.'/media')
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                            'video/mp4',
                            'video/webm',
                            'text/html',
                            'application/pdf',
                        ])
                        ->maxSize(20480)
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),

                    Select::make('file_type')
                        ->required()
                        ->options([
                            'image/jpeg' => 'JPEG Image',
                            'image/png'  => 'PNG Image',
                            'image/gif'  => 'GIF Image',
                            'image/webp' => 'WebP Image',
                            'video/mp4'  => 'MP4 Video',
                            'video/webm' => 'WebM Video',
                            'text/html'  => 'HTML',
                        ]),

                    TextInput::make('file_size')
                        ->label('File Size (bytes)')
                        ->numeric()
                        ->default(0),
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

                TextColumn::make('file_name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('file_type')
                    ->badge()
                    ->color(fn ($state) => str_starts_with((string) $state, 'video') ? 'danger' : 'info'),

                TextColumn::make('file_size')
                    ->label('Size')
                    ->formatStateUsing(function ($state): string {
                        if ($state >= 1_048_576) {
                            return round($state / 1_048_576, 1).' MB';
                        }
                        if ($state >= 1024) {
                            return round($state / 1024, 1).' KB';
                        }

                        return $state.' B';
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('file_type')
                    ->options([
                        'image/jpeg' => 'JPEG',
                        'image/png'  => 'PNG',
                        'video/mp4'  => 'MP4',
                        'text/html'  => 'HTML',
                    ]),
            ])
            ->actions([
                DeleteAction::make(),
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
            'index'  => ListMediaAssets::route('/'),
            'create' => CreateMediaAsset::route('/create'),
        ];
    }
}
