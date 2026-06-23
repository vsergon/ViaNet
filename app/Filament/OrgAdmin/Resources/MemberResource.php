<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Filament\OrgAdmin\Resources\MemberResource\Pages\CreateMember;
use App\Filament\OrgAdmin\Resources\MemberResource\Pages\EditMember;
use App\Filament\OrgAdmin\Resources\MemberResource\Pages\ListMembers;
use App\Filament\OrgAdmin\Resources\MemberResource\Pages\ViewMember;
use App\Models\Member;
use App\Models\MemberGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MemberResource extends Resource
{
    protected static ?string $model = Member::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return 'Members';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Member Details')
                ->columns(2)
                ->schema([
                    TextInput::make('full_name')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('member_number')
                        ->required()
                        ->unique(
                            table: 'members',
                            column: 'member_number',
                            ignorable: fn ($record) => $record,
                            modifyRuleUsing: fn ($rule) => $rule->where(
                                'organization_id',
                                auth()->user()?->organization_id,
                            ),
                        )
                        ->maxLength(100),

                    TextInput::make('email')
                        ->email()
                        ->nullable()
                        ->maxLength(255),

                    TextInput::make('phone')
                        ->tel()
                        ->nullable()
                        ->maxLength(50),

                    Select::make('member_type')
                        ->options([
                            'standard'  => 'Standard',
                            'premium'   => 'Premium',
                            'vip'       => 'VIP',
                            'staff'     => 'Staff',
                            'temporary' => 'Temporary',
                        ]),

                    Select::make('status')
                        ->required()
                        ->options([
                            'active'    => 'Active',
                            'inactive'  => 'Inactive',
                            'suspended' => 'Suspended',
                        ]),
                ]),

            Section::make('Credentials')
                ->schema([
                    TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? bcrypt($state) : null)
                        ->dehydrated(fn ($state) => filled($state))
                        ->minLength(6)
                        ->helperText('Leave blank to keep existing password.'),
                ]),

            Section::make('Group')
                ->schema([
                    Select::make('member_group_id')
                        ->label('Member Group')
                        ->options(fn () => MemberGroup::query()
                            ->where('organization_id', auth()->user()?->organization_id)
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Member Details')
                ->columns(3)
                ->schema([
                    TextEntry::make('member_number')->copyable(),
                    TextEntry::make('full_name'),
                    TextEntry::make('status')->badge()->color(fn ($state) => match ($state) {
                        'active' => 'success', 'suspended' => 'danger', default => 'gray',
                    }),
                    TextEntry::make('email')->placeholder('—'),
                    TextEntry::make('phone')->placeholder('—'),
                    TextEntry::make('member_type')->badge()->placeholder('—'),
                    TextEntry::make('memberGroup.name')->label('Group')->placeholder('—'),
                    TextEntry::make('created_at')->dateTime(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member_number')
                    ->searchable()
                    ->copyable()
                    ->sortable(),

                TextColumn::make('full_name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('phone')
                    ->placeholder('—'),

                TextColumn::make('memberGroup.name')
                    ->label('Group')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                TextColumn::make('member_type')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'vip'     => 'warning',
                        'premium' => 'success',
                        'staff'   => 'info',
                        default   => 'gray',
                    })
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'active'    => 'success',
                        'inactive'  => 'gray',
                        'suspended' => 'danger',
                        default     => 'gray',
                    }),

                TextColumn::make('wifi_sessions_count')
                    ->counts('wifiSessions')
                    ->label('Sessions')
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

                SelectFilter::make('member_type')
                    ->options([
                        'standard'  => 'Standard',
                        'premium'   => 'Premium',
                        'vip'       => 'VIP',
                        'staff'     => 'Staff',
                        'temporary' => 'Temporary',
                    ]),

                SelectFilter::make('memberGroup')
                    ->relationship('memberGroup', 'name'),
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
            'index'  => ListMembers::route('/'),
            'create' => CreateMember::route('/create'),
            'view'   => ViewMember::route('/{record}'),
            'edit'   => EditMember::route('/{record}/edit'),
        ];
    }
}
