<?php

namespace App\Filament\Resources\ErrorLogs;

use App\Models\ErrorLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Дневник на грешките на сайта - в "За преглед" с брой на отворените. */
class ErrorLogResource extends Resource
{
    protected static ?string $model = ErrorLog::class;

    protected static ?string $slug = 'errors';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBugAnt;

    protected static ?int $navigationSort = 9;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'За преглед'; }
    public static function getNavigationLabel(): string { return 'Грешки'; }
    public static function getModelLabel(): string { return 'грешка'; }
    public static function getPluralModelLabel(): string { return 'Грешки'; }

    public static function getNavigationBadge(): ?string
    {
        $n = ErrorLog::where('status', 'open')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Грешка')->columns(2)->schema([
                Select::make('status')->label('Състояние')->options(['open' => 'Отворена', 'fixed' => 'Поправена'])->native(false)->required(),
                TextInput::make('count')->label('Колко пъти')->disabled(),
                TextInput::make('type')->label('Вид')->disabled()->columnSpanFull(),
                Textarea::make('message')->label('Съобщение')->disabled()->rows(3)->columnSpanFull(),
                TextInput::make('file')->label('Файл')->disabled(),
                TextInput::make('line')->label('Ред')->disabled(),
                TextInput::make('url')->label('Адрес')->disabled()->columnSpanFull(),
                Textarea::make('trace')->label('Следа')->disabled()->rows(14)->columnSpanFull()->extraInputAttributes(['style' => 'font-family:monospace;font-size:12px']),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('last_seen_at', 'desc')->columns([
            TextColumn::make('message')->label('Грешка')->limit(140)->searchable()->description(fn ($record) => $record->file.':'.$record->line),
            TextColumn::make('url')->label('Адрес')->limit(60)->placeholder('-'),
            TextColumn::make('count')->label('Пъти')->sortable(),
            TextColumn::make('last_seen_at')->label('Последно')->dateTime('d.m.Y H:i')->sortable(),
            TextColumn::make('status')->label('Състояние')->badge()->formatStateUsing(fn ($state) => $state === 'open' ? 'Отворена' : 'Поправена')->color(fn ($state) => $state === 'open' ? 'danger' : 'success'),
        ])
            ->filters([SelectFilter::make('status')->label('Състояние')->options(['open' => 'Отворена', 'fixed' => 'Поправена'])->default('open')])
            ->recordActions([
                Action::make('fixed')->label('Поправена')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn ($record) => $record->status === 'open')->action(fn ($record) => $record->update(['status' => 'fixed'])),
                EditAction::make()->label('Отвори'),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListErrorLogs::route('/'),
            'edit' => Pages\EditErrorLog::route('/{record}/edit'),
        ];
    }
}
