<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\PlatformSettingsResource\Pages\EditPlatformSettings;
use App\Filament\SuperAdmin\Resources\PlatformSettingsResource\Pages\ListPlatformSettings;
use App\Models\OrganizationSetting;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlatformSettingsResource extends Resource
{
    protected static ?string $model = OrganizationSetting::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Portal Settings';

    protected static ?string $pluralModelLabel = 'Portal Settings';

    protected static ?string $modelLabel = 'Portal Setting';

    protected static ?int $navigationSort = 4;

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
            Section::make('Portal Access')
                ->columns(2)
                ->schema([
                    Select::make('portal_mode')
                        ->label('Portal Mode')
                        ->options([
                            'open'       => 'Open (Guest)',
                            'restricted' => 'Restricted (Members Only)',
                            'hybrid'     => 'Hybrid (Guest + Members)',
                        ])
                        ->required(),

                    Select::make('authentication_mode')
                        ->label('Authentication Mode')
                        ->options([
                            'guest_only'    => 'Guest Only',
                            'member_only'   => 'Members Only',
                            'ad_only'       => 'Ad Only',
                            'member_login'  => 'Member Login',
                            'ad_plus_login' => 'Ad + Login',
                        ])
                        ->required(),

                    TextInput::make('session_duration_minutes')
                        ->label('Session Duration (minutes)')
                        ->numeric()
                        ->minValue(1)
                        ->placeholder('Unlimited'),

                    TextInput::make('returning_visitor_grace_minutes')
                        ->label('Returning Visitor Grace (minutes)')
                        ->numeric()
                        ->minValue(0)
                        ->placeholder('Disabled'),
                ]),

            Section::make('Advertisement Settings')
                ->columns(2)
                ->schema([
                    Toggle::make('ad_enabled')
                        ->label('Enable Advertisements'),

                    Toggle::make('ad_required')
                        ->label('Ad Required for Guest Access'),
                ]),

            Section::make('Branding')
                ->columns(2)
                ->schema([
                    ColorPicker::make('primary_color')
                        ->label('Primary Color'),

                    ColorPicker::make('secondary_color')
                        ->label('Secondary Color'),
                ]),

            Section::make('Analytics')
                ->schema([
                    Toggle::make('analytics_enabled')
                        ->label('Enable Analytics'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('organization.name')
                    ->label('Organization')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('portal_mode')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'open'       => 'success',
                        'hybrid'     => 'info',
                        'restricted' => 'warning',
                        default      => 'gray',
                    }),

                TextColumn::make('authentication_mode')
                    ->badge()
                    ->color('info'),

                IconColumn::make('ad_enabled')
                    ->boolean()
                    ->label('Ads'),

                IconColumn::make('ad_required')
                    ->boolean()
                    ->label('Ad Required'),

                TextColumn::make('session_duration_minutes')
                    ->label('Session (min)')
                    ->placeholder('Unlimited'),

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
            'index' => ListPlatformSettings::route('/'),
            'edit'  => EditPlatformSettings::route('/{record}/edit'),
        ];
    }
}
