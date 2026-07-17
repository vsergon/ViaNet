<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\OrganizationResource\Pages\CreateOrganization;
use App\Filament\SuperAdmin\Resources\OrganizationResource\Pages\EditOrganization;
use App\Filament\SuperAdmin\Resources\OrganizationResource\Pages\ListOrganizations;
use App\Filament\SuperAdmin\Resources\OrganizationResource\Pages\ViewOrganization;
use App\Models\Organization;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return 'Platform';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Organization Details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    FileUpload::make('logo')
                        ->label('Organization Logo')
                        ->disk('public')
                        ->directory('organizations/profile-logos')
                        ->image()
                        ->imageEditor()
                        ->maxSize(2048)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                        ->columnSpanFull(),

                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255)
                        ->alphaDash(),

                    Select::make('status')
                        ->required()
                        ->options([
                            'active'    => 'Active',
                            'inactive'  => 'Inactive',
                            'suspended' => 'Suspended',
                        ]),

                    Select::make('category')
                        ->options([
                            'hotel'      => 'Hotel',
                            'restaurant' => 'Restaurant',
                            'cafe'       => 'Café',
                            'mall'       => 'Shopping Mall',
                            'office'     => 'Office',
                            'school'     => 'School',
                            'hospital'   => 'Hospital',
                            'transport'  => 'Transport',
                            'other'      => 'Other',
                        ]),

                    Select::make('subscription_plan')
                        ->options([
                            'free'       => 'Free',
                            'starter'    => 'Starter',
                            'pro'        => 'Pro',
                            'enterprise' => 'Enterprise',
                        ]),
                ]),

            Section::make('Contact Information')
                ->columns(2)
                ->schema([
                    TextInput::make('email')
                        ->email()
                        ->maxLength(255),

                    TextInput::make('phone')
                        ->tel()
                        ->maxLength(50),

                    TextInput::make('website')
                        ->url()
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Organization Details')
                ->columns(3)
                ->schema([
                    ImageEntry::make('logo')
                        ->disk('public')
                        ->label('Logo')
                        ->columnSpanFull(),
                    TextEntry::make('name'),
                    TextEntry::make('slug'),
                    TextEntry::make('status')->badge()->color(fn ($state) => match ($state) {
                        'active' => 'success', 'suspended' => 'danger', default => 'gray',
                    }),
                    TextEntry::make('category')->badge()->color('info'),
                    TextEntry::make('subscription_plan')->badge(),
                    TextEntry::make('created_at')->dateTime(),
                ]),

            Section::make('Contact')
                ->columns(3)
                ->schema([
                    TextEntry::make('email')->placeholder('—'),
                    TextEntry::make('phone')->placeholder('—'),
                    TextEntry::make('website')->placeholder('—'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo')
                    ->disk('public')
                    ->label('Logo')
                    ->square()
                    ->toggleable(),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->searchable()
                    ->copyable()
                    ->color('gray'),

                TextColumn::make('category')
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('subscription_plan')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'enterprise' => 'success',
                        'pro'        => 'info',
                        'starter'    => 'warning',
                        default      => 'gray',
                    }),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'active'    => 'success',
                        'inactive'  => 'gray',
                        'suspended' => 'danger',
                        default     => 'gray',
                    }),

                TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Users')
                    ->sortable(),

                TextColumn::make('members_count')
                    ->counts('members')
                    ->label('Members')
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
                        'suspended' => 'Suspended',
                    ]),

                SelectFilter::make('subscription_plan')
                    ->options([
                        'free'       => 'Free',
                        'starter'    => 'Starter',
                        'pro'        => 'Pro',
                        'enterprise' => 'Enterprise',
                    ]),

                SelectFilter::make('category')
                    ->options([
                        'hotel'      => 'Hotel',
                        'restaurant' => 'Restaurant',
                        'cafe'       => 'Café',
                        'mall'       => 'Shopping Mall',
                        'office'     => 'Office',
                        'other'      => 'Other',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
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
            'index'  => ListOrganizations::route('/'),
            'create' => CreateOrganization::route('/create'),
            'view'   => ViewOrganization::route('/{record}'),
            'edit'   => EditOrganization::route('/{record}/edit'),
        ];
    }
}
