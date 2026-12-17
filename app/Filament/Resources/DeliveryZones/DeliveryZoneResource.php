<?php

namespace App\Filament\Resources\DeliveryZones;

use App\Filament\Support\Fields;
use App\Models\DeliveryZone;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DeliveryZoneResource extends Resource
{
    protected static ?string $model = DeliveryZone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    /** Само за администратор - редакторът не го вижда. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string { return 'Сайт и настройки'; }
    public static function getNavigationLabel(): string { return 'Зони за доставка'; }
    public static function getModelLabel(): string { return 'зона за доставка'; }
    public static function getPluralModelLabel(): string { return 'Зони за доставка'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->tr('name', 'bg'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Име на зоната')->schema([
                Fields::translated('zone', ['name' => ['Име (напр. "София - център")', 'text']]),
            ]),
            Section::make('2. Докъде стига зоната')->description('Зоните са кръгове около кухнята (точката е в Настройки > Поръчки). Адресът на клиента се проверява по картата и попада в най-малкия кръг, който го съдържа. Без радиус зоната се избира само ръчно.')->schema([
                TextInput::make('radius_km')->label('До колко км от кухнята (по права линия)')->numeric()->step(0.5)->suffix('км')->placeholder('напр. 5'),
            ]),
            Section::make('3. Цени')->columns(2)->schema([
                Fields::money('fee_cents', 'Цена на доставката')->required(),
                Fields::money('free_from_cents', 'Безплатна доставка над')->helperText('Празно - никога безплатна.'),
                Fields::money('min_order_cents', 'Минимална поръчка'),
                TextInput::make('sort_order')->label('Подредба')->numeric()->default(0),
                Toggle::make('is_active')->label('Активна')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Зона')->state(fn ($record) => $record->tr('name', 'bg')),
                TextColumn::make('radius_km')->label('До')->formatStateUsing(fn ($state) => $state ? rtrim(rtrim(number_format($state, 1, ',', ''), '0'), ',').' км' : '-'),
                TextColumn::make('fee_cents')->label('Доставка')->formatStateUsing(fn ($state) => Money::format($state, 'bg')),
                TextColumn::make('free_from_cents')->label('Безплатна над')->formatStateUsing(fn ($state) => $state ? Money::format($state, 'bg') : '-'),
                TextColumn::make('min_order_cents')->label('Мин. поръчка')->formatStateUsing(fn ($state) => Money::format($state, 'bg')),
                ToggleColumn::make('is_active')->label('Активна'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveryZones::route('/'),
            'create' => Pages\CreateDeliveryZone::route('/create'),
            'edit' => Pages\EditDeliveryZone::route('/{record}/edit'),
        ];
    }
}
