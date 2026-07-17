<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\OrganizationSettingsResource\Pages\CreateOrganizationSettings;
use App\Filament\OrgAdmin\Resources\OrganizationSettingsResource\Pages\EditOrganizationSettings;
use App\Filament\OrgAdmin\Resources\OrganizationSettingsResource\Pages\ListOrganizationSettings;
use App\Models\OrganizationSetting;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrganizationSettingsResource extends Resource
{
    protected static ?string $model = OrganizationSetting::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Portal Settings';

    protected static ?string $pluralModelLabel = 'Portal Settings';

    protected static ?string $modelLabel = 'Portal Setting';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return 'Portal';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return ! OrganizationSetting::withoutGlobalScopes()
            ->where('organization_id', auth()->user()?->organization_id)
            ->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Authentication & Access')
                ->description('Configure how guests and members access the portal.')
                ->columns(2)
                ->schema([
                    Select::make('portal_mode')
                        ->label('Portal Mode')
                        ->required()
                        ->options([
                            'open'       => 'Open — Guest access allowed',
                            'restricted' => 'Restricted — Members only',
                            'hybrid'     => 'Hybrid — Guest and Members',
                            'payment'    => 'Payment — Voucher purchase required',
                        ])
                        ->live(),

                    Select::make('authentication_mode')
                        ->label('Authentication Mode')
                        ->required()
                        ->options([
                            'guest_only'    => 'Guest Only',
                            'member_only'   => 'Members Only',
                            'ad_only'       => 'Ad Only',
                            'member_login'  => 'Member Login',
                            'ad_plus_login' => 'Ad + Login',
                            'payment'       => 'Payment Only',
                            'payment_plus_ad' => 'Payment + Ad (Discount)',
                        ]),

                    TextInput::make('session_duration_minutes')
                        ->label('Session Duration (minutes)')
                        ->numeric()
                        ->minValue(1)
                        ->nullable()
                        ->placeholder('Unlimited'),

                    TextInput::make('returning_visitor_grace_minutes')
                        ->label('Returning Visitor Grace (minutes)')
                        ->numeric()
                        ->minValue(0)
                        ->nullable()
                        ->placeholder('Disabled'),
                ]),

            Section::make('Advertisements')
                ->columns(2)
                ->schema([
                    Toggle::make('ad_enabled')
                        ->label('Enable Advertisements'),

                    Toggle::make('ad_required')
                        ->label('Require Ad for Guest Access'),
                ]),

            Section::make('Analytics')
                ->schema([
                    Toggle::make('analytics_enabled')
                        ->label('Enable Analytics Tracking'),
                ]),

            Section::make('Branding')
                ->columns(2)
                ->schema([
                    FileUpload::make('logo')
                        ->label('Portal Logo')
                        ->disk('public')
                        ->directory(fn () => 'organizations/'.auth()->user()?->organization_id.'/branding')
                        ->image()
                        ->imageEditor()
                        ->maxSize(2048)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                        ->helperText('Recommended: transparent PNG or SVG. Max 2 MB.'),

                    FileUpload::make('banner')
                        ->label('Portal Banner')
                        ->disk('public')
                        ->directory(fn () => 'organizations/'.auth()->user()?->organization_id.'/branding')
                        ->image()
                        ->imageEditor()
                        ->maxSize(5120)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->helperText('Recommended: wide image for the captive portal header. Max 5 MB.'),

                    ColorPicker::make('primary_color')
                        ->label('Primary Color'),

                    ColorPicker::make('secondary_color')
                        ->label('Secondary Color'),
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

                TextColumn::make('portal_mode')
                    ->label('Portal Mode')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'open'       => 'success',
                        'hybrid'     => 'info',
                        'restricted' => 'warning',
                        'payment'    => 'primary',
                        default      => 'gray',
                    }),

                TextColumn::make('authentication_mode')
                    ->label('Auth Mode')
                    ->badge()
                    ->color('info'),

                TextColumn::make('session_duration_minutes')
                    ->label('Session (min)')
                    ->placeholder('Unlimited'),

                TextColumn::make('returning_visitor_grace_minutes')
                    ->label('Grace (min)')
                    ->placeholder('Off'),

                IconColumn::make('ad_enabled')
                    ->boolean()
                    ->label('Ads'),

                IconColumn::make('ad_required')
                    ->boolean()
                    ->label('Ad Required'),

                IconColumn::make('analytics_enabled')
                    ->boolean()
                    ->label('Analytics'),
            ])
            ->actions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizationSettings::route('/'),
            'create' => CreateOrganizationSettings::route('/create'),
            'edit'  => EditOrganizationSettings::route('/{record}/edit'),
        ];
    }
}
