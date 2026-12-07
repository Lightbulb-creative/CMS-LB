<?php

declare(strict_types=1);

namespace Cms\Core\Filament\Resources;

use BackedEnum;
use Cms\Core\Filament\Resources\ActivityLogResource\Pages\ListActivityLogs;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Bezpieczeństwo i System';

    protected static ?string $navigationLabel = 'Dziennik zdarzeń (Audit Log)';

    protected static ?string $modelLabel = 'Zdarzenie audytu';

    protected static ?string $pluralModelLabel = 'Dziennik zdarzeń';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Kiedy')->dateTime('d.m.Y H:i:s')->sortable(),
                TextColumn::make('log_name')->label('Obszar')->badge(),
                TextColumn::make('description')->label('Zdarzenie')->searchable(),
                TextColumn::make('causer.name')->label('Kto')->placeholder('System / Gość'),
                TextColumn::make('subject_type')
                    ->label('Obiekt')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '—'),
                TextColumn::make('subject_id')->label('ID')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label('Obszar')
                    ->options([
                        'cms_auth' => 'Logowanie / Passkeys',
                        'cms_pages' => 'Strony',
                        'cms_posts' => 'Aktualności',
                        'cms_events' => 'Wydarzenia',
                        'cms_alerts' => 'Alerty',
                        'cms_redirects' => 'Przekierowania',
                        'cms_users' => 'Użytkownicy',
                    ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
