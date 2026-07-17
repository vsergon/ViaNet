<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\VoucherResource\Pages;
use App\Models\AccessProfile;
use App\Models\Voucher;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;

class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static string|\UnitEnum|null $navigationGroup = 'Access';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Voucher Information')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->default(fn () => Voucher::generateCode())
                            ->label('Voucher Code')
                            ->helperText('Leave blank to auto-generate'),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Voucher Name')
                            ->helperText('Display name for customers (e.g., "1 Hour Pass")'),
                        Forms\Components\Textarea::make('description')
                            ->nullable()
                            ->label('Description')
                            ->helperText('Detailed description for customers')
                            ->rows(2),
                        Forms\Components\Select::make('access_profile_id')
                            ->options(fn () => AccessProfile::query()
                                ->where('organization_id', auth()->user()?->organization_id)
                                ->where('status', 'active')
                                ->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->label('Access Profile')
                            ->helperText('Select the access profile for this voucher'),
                        Forms\Components\TextInput::make('duration_minutes')
                            ->required()
                            ->numeric()
                            ->default(60)
                            ->label('Duration (Minutes)')
                            ->helperText('How long the voucher is valid for'),
                        Forms\Components\TextInput::make('data_limit_mb')
                            ->numeric()
                            ->nullable()
                            ->label('Data Limit (MB)')
                            ->helperText('Optional data limit in megabytes'),
                        Forms\Components\TextInput::make('device_limit')
                            ->required()
                            ->numeric()
                            ->default(1)
                            ->label('Device Limit')
                            ->helperText('Maximum number of devices that can use this voucher'),
                        Forms\Components\DateTimePicker::make('expires_at')
                            ->nullable()
                            ->label('Expires At')
                            ->helperText('When the voucher expires (optional)'),
                    ])
                    ->columns(2),
                Section::make('Pricing Settings')
                    ->schema([
                        Forms\Components\Toggle::make('is_paid_voucher')
                            ->label('Paid Voucher')
                            ->default(false)
                            ->reactive()
                            ->helperText('Enable to make this voucher purchasable via payment'),
                        Forms\Components\TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->label('Price')
                            ->prefix(function (callable $get) {
                                return $get('currency') ?? 'KES';
                            })
                            ->visible(function (callable $get) {
                                return $get('is_paid_voucher');
                            })
                            ->helperText('Price customers will pay'),
                        Forms\Components\Select::make('currency')
                            ->options([
                                'KES' => 'KES (Kenyan Shilling)',
                                'USD' => 'USD (US Dollar)',
                                'EUR' => 'EUR (Euro)',
                                'GBP' => 'GBP (British Pound)',
                            ])
                            ->default('KES')
                            ->label('Currency')
                            ->visible(function (callable $get) {
                                return $get('is_paid_voucher');
                            }),
                        Forms\Components\TextInput::make('discount_percentage')
                            ->numeric()
                            ->nullable()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->label('Discount')
                            ->visible(function (callable $get) {
                                return $get('is_paid_voucher');
                            })
                            ->helperText('Optional discount percentage'),
                        Forms\Components\Toggle::make('allows_ad_discount')
                            ->label('Allow Ad Discount')
                            ->default(false)
                            ->visible(function (callable $get) {
                                return $get('is_paid_voucher');
                            })
                            ->reactive()
                            ->helperText('Allow customers to watch an ad for additional discount'),
                        Forms\Components\TextInput::make('ad_discount_percentage')
                            ->numeric()
                            ->nullable()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->label('Ad Discount')
                            ->visible(function (callable $get) {
                                return $get('is_paid_voucher') && $get('allows_ad_discount');
                            })
                            ->helperText('Additional discount when customer watches an ad'),
                        Forms\Components\Toggle::make('is_active_for_purchase')
                            ->label('Active for Purchase')
                            ->default(true)
                            ->visible(function (callable $get) {
                                return $get('is_paid_voucher');
                            })
                            ->helperText('Show this voucher in the purchase portal'),
                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(0)
                            ->label('Sort Order')
                            ->visible(function (callable $get) {
                                return $get('is_paid_voucher');
                            })
                            ->helperText('Lower numbers appear first in the list'),
                    ])
                    ->columns(2)
                    ->visible(function (callable $get) {
                        return $get('is_paid_voucher');
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Name'),
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('is_paid_voucher')
                    ->boolean()
                    ->label('Paid')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('formatted_price')
                    ->label('Price')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('accessProfile.name')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->sortable()
                    ->formatStateUsing(fn (int $state): string => $state . ' min'),
                Tables\Columns\TextColumn::make('data_limit_mb')
                    ->sortable()
                    ->toggleable()
                    ->formatStateUsing(fn (?int $state): string => $state ? $state . ' MB' : 'Unlimited'),
                Tables\Columns\TextColumn::make('device_limit')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'used',
                        'danger' => 'expired',
                        'gray' => 'revoked',
                    ])
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('used_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'used' => 'Used',
                        'expired' => 'Expired',
                        'revoked' => 'Revoked',
                    ]),
                Tables\Filters\Filter::make('active')
                    ->query(fn ($query) => $query->active())
                    ->label('Active Only'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Voucher $record) => $record->isActive())
                    ->action(function (Voucher $record) {
                        $record->markAsRevoked();
                        \Filament\Notifications\Notification::make()
                            ->title('Voucher Revoked')
                            ->body('The voucher has been revoked successfully.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('revoke')
                        ->label('Revoke Selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                if ($record->isActive()) {
                                    $record->markAsRevoked();
                                }
                            }
                            \Filament\Notifications\Notification::make()
                                ->title('Vouchers Revoked')
                                ->body(count($records) . ' vouchers have been revoked.')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVouchers::route('/'),
            'create' => Pages\CreateVoucher::route('/create'),
            'edit' => Pages\EditVoucher::route('/{record}/edit'),
        ];
    }
}
