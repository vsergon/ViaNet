<?php

namespace App\Filament\OrgAdmin\Resources;

use App\Enums\NoticeCategory;
use App\Enums\NoticePriority;
use App\Filament\OrgAdmin\Resources\NoticeResource\Pages\CreateNotice;
use App\Filament\OrgAdmin\Resources\NoticeResource\Pages\EditNotice;
use App\Filament\OrgAdmin\Resources\NoticeResource\Pages\ListNotices;
use App\Models\Notice;
use Filament\Forms;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class NoticeResource extends Resource
{
    protected static ?string $model = Notice::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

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
        return $schema
            ->schema([
                Section::make('Notice Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('category')
                            ->required()
                            ->options(collect(NoticeCategory::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                            ->default(NoticeCategory::GENERAL->value),

                        Forms\Components\Select::make('priority')
                            ->required()
                            ->options(collect(NoticePriority::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                            ->default(NoticePriority::NORMAL->value),

                        Forms\Components\Select::make('status')
                            ->required()
                            ->options([
                                'draft' => 'Draft',
                                'published' => 'Published',
                                'archived' => 'Archived',
                            ])
                            ->default('draft'),
                    ]),

                Section::make('Content')
                    ->schema([
                        Forms\Components\RichEditor::make('content')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Scheduling')
                    ->description('Set when this notice should be published and when it should expire.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\DateTimePicker::make('publish_at')
                            ->label('Publish At')
                            ->helperText('Leave empty to publish immediately')
                            ->minutesStep(15),

                        Forms\Components\DateTimePicker::make('expire_at')
                            ->label('Expire At')
                            ->helperText('Leave empty for no expiration')
                            ->minutesStep(15),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        NoticeCategory::ALERT->value => 'danger',
                        NoticeCategory::MAINTENANCE->value => 'warning',
                        NoticeCategory::ANNOUNCEMENT->value => 'info',
                        NoticeCategory::PROMOTION->value => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('priority')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        NoticePriority::URGENT->value => 'danger',
                        NoticePriority::HIGH->value => 'warning',
                        NoticePriority::NORMAL->value => 'info',
                        NoticePriority::LOW->value => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'published' => 'success',
                        'draft' => 'warning',
                        'archived' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('publish_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('expire_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options(collect(NoticeCategory::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),

                Tables\Filters\SelectFilter::make('priority')
                    ->options(collect(NoticePriority::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),

                Tables\Filters\Filter::make('published')
                    ->query(fn ($query) => $query->published()),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('publish_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotices::route('/'),
            'create' => CreateNotice::route('/create'),
            'edit' => EditNotice::route('/{record}/edit'),
        ];
    }
}
