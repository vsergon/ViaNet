<?php

namespace App\Filament\OrgAdmin\Resources\VoucherResource\Pages;

use App\Filament\OrgAdmin\Resources\VoucherResource;
use App\Models\AccessProfile;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;

class ListVouchers extends ListRecords
{
    protected static string $resource = VoucherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generateBulk')
                ->label('Generate Bulk Vouchers')
                ->icon('heroicon-o-document-plus')
                ->form([
                    \Filament\Forms\Components\TextInput::make('count')
                        ->required()
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(1000)
                        ->default(10)
                        ->label('Number of Vouchers'),
                    \Filament\Forms\Components\TextInput::make('duration_minutes')
                        ->required()
                        ->numeric()
                        ->default(60)
                        ->label('Duration (Minutes)'),
                    \Filament\Forms\Components\TextInput::make('data_limit_mb')
                        ->numeric()
                        ->nullable()
                        ->label('Data Limit (MB)'),
                    \Filament\Forms\Components\TextInput::make('device_limit')
                        ->required()
                        ->numeric()
                        ->default(1)
                        ->label('Device Limit'),
                    \Filament\Forms\Components\Select::make('access_profile_id')
                        ->options(fn () => AccessProfile::query()
                            ->where('organization_id', auth()->user()?->organization_id)
                            ->where('status', 'active')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->label('Access Profile'),
                    \Filament\Forms\Components\TextInput::make('expires_after_hours')
                        ->numeric()
                        ->nullable()
                        ->label('Expires After (Hours)'),
                ])
                ->action(function (array $data) {
                    $voucherService = app(\App\Services\VoucherService::class);
                    $organization = auth()->user()->organization;
                    
                    $vouchers = $voucherService->generateBulkVouchers(
                        organization: $organization,
                        count: $data['count'],
                        durationMinutes: $data['duration_minutes'],
                        dataLimitMb: $data['data_limit_mb'] ?? null,
                        deviceLimit: $data['device_limit'],
                        accessProfile: AccessProfile::query()
                            ->where('organization_id', $organization->getKey())
                            ->find($data['access_profile_id'] ?? null),
                        expiresAfterHours: $data['expires_after_hours'] ?? null,
                        generatedBy: auth()->user()->name,
                    );

                    \Filament\Notifications\Notification::make()
                        ->title('Vouchers Generated')
                        ->body(new HtmlString("Successfully generated <strong>" . count($vouchers) . "</strong> vouchers."))
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
