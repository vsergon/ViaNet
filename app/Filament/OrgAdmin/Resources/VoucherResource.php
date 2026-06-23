<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\VoucherResource\Pages;
use App\Models\Voucher;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Illuminate\Support\HtmlString;

class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static $navigationGroup = 'Access';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Voucher Information')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->default(fn () => Voucher::generateCode())
                            ->label('Voucher Code')
                            ->helperText('Leave blank to auto-generate'),
                        Forms\Components\Select::make('access_profile_id')
                            ->relationship('accessProfile', 'name')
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
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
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
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-x-circle')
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
                Action::make('print')
                    ->label('Print')
                    ->icon('heroicon-printer')
                    ->color('info')
                    ->url(fn (Voucher $record) => route('vouchers.print', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('revoke')
                        ->label('Revoke Selected')
                        ->icon('heroicon-x-circle')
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
