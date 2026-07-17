<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\PortalPageResource\Pages\CreatePortalPage;
use App\Filament\OrgAdmin\Resources\PortalPageResource\Pages\EditPortalPage;
use App\Filament\OrgAdmin\Resources\PortalPageResource\Pages\ListPortalPages;
use App\Models\PortalPage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PortalPageResource extends Resource
{
    protected static ?string $model = PortalPage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'page_name';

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
            Section::make('Page Details')
                ->columns(2)
                ->schema([
                    TextInput::make('page_name')
                        ->required()
                        ->maxLength(255),

                    Select::make('page_type')
                        ->required()
                        ->options([
                            'splash'  => 'Splash / Landing',
                            'terms'   => 'Terms of Service',
                            'success' => 'Success / Access Granted',
                            'ad'      => 'Advertisement View',
                            'login'   => 'Member Login',
                            'custom'  => 'Custom',
                        ]),

                    Select::make('status')
                        ->required()
                        ->options([
                            'active'   => 'Active',
                            'inactive' => 'Inactive',
                            'draft'    => 'Draft',
                        ]),
                ]),

            Section::make('Page Content')
                ->description('Structured content used by the organization portal.')
                ->columns(2)
                ->schema([
                    TextInput::make('content.headline')
                        ->label('Headline')
                        ->maxLength(160)
                        ->columnSpanFull(),

                    Textarea::make('content.subtitle')
                        ->label('Subtitle')
                        ->rows(3)
                        ->maxLength(500)
                        ->columnSpanFull(),

                    RichEditor::make('content.body')
                        ->label('Body Content')
                        ->columnSpanFull(),

                    TextInput::make('content.primary_button_text')
                        ->label('Primary Button Text')
                        ->maxLength(80),

                    TextInput::make('content.support_text')
                        ->label('Support Text')
                        ->maxLength(160),

                    FileUpload::make('content.background_image')
                        ->label('Background Image')
                        ->disk('public')
                        ->directory(fn () => 'organizations/'.auth()->user()?->organization_id.'/portal-pages')
                        ->image()
                        ->imageEditor()
                        ->maxSize(5120)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('page_name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('page_type')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'terms'   => 'warning',
                        'success' => 'success',
                        'splash'  => 'info',
                        'login'   => 'primary',
                        default   => 'gray',
                    }),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'active'   => 'success',
                        'draft'    => 'warning',
                        'inactive' => 'gray',
                        default    => 'gray',
                    }),

                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('page_type')
                    ->options([
                        'splash'  => 'Splash',
                        'terms'   => 'Terms',
                        'success' => 'Success',
                        'ad'      => 'Ad',
                        'login'   => 'Login',
                        'custom'  => 'Custom',
                    ]),

                SelectFilter::make('status')
                    ->options([
                        'active'   => 'Active',
                        'draft'    => 'Draft',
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
            'index'  => ListPortalPages::route('/'),
            'create' => CreatePortalPage::route('/create'),
            'edit'   => EditPortalPage::route('/{record}/edit'),
        ];
    }
}
