<?php

namespace App\Filament\Resources\Coupons;

use App\Models\Coupon;
use App\Support\Labels;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use App\Filament\Support\Fields;
use Illuminate\Support\Str;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 1;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationGroup(): ?string { return 'Маркетинг'; }
    public static function getNavigationLabel(): string { return 'Кодове за отстъпка'; }
    public static function getModelLabel(): string { return 'код за отстъпка'; }
    public static function getPluralModelLabel(): string { return 'Кодове за отстъпка'; }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Код и отстъпка')->columns(2)->schema([
                TextInput::make('code')->label('Код')->required()->unique(ignoreRecord: true)->default(fn () => Str::upper(Str::random(8)))
                    ->dehydrateStateUsing(fn ($state) => Str::upper(trim($state))),
                Select::make('type')->label('Вид')->options(Labels::COUPON_TYPES)->required()->native(false)->live()->default('percent'),
                // При фиксирана отстъпка полето е в евро, а в базата се пази в центове.
                TextInput::make('value')->label('Отстъпка')->inputMode('decimal')
                    ->suffix(fn ($get) => $get('type') === 'fixed' ? '€' : '%')->hidden(fn ($get) => $get('type') === 'delivery')
                    ->formatStateUsing(fn ($state, $record) => $record?->type === 'fixed' && $state !== null ? rtrim(rtrim(number_format($state / 100, 2, ',', ''), '0'), ',') : $state)
                    ->dehydrateStateUsing(fn ($state, $get) => $get('type') === 'fixed' ? \App\Support\Money::toCents($state) : (int) $state),
                Fields::money('min_order_cents', 'Минимална поръчка'),
                TextInput::make('note')->label('Бележка (за вас)')->columnSpanFull(),
            ]),
            Section::make('2. Условия')->columns(2)->schema([
                DateTimePicker::make('starts_at')->label('Важи от'),
                DateTimePicker::make('ends_at')->label('Важи до'),
                TextInput::make('max_uses')->label('Най-много използвания')->numeric()->helperText('Празно - без ограничение.'),
                Toggle::make('first_order_only')->label('Само за първа поръчка'),
                Toggle::make('is_active')->label('Активен')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Код')->searchable()->weight('bold')->description(fn ($record) => $record->note),
                TextColumn::make('value')->label('Отстъпка')->formatStateUsing(fn ($record) => match ($record->type) {
                    'percent' => $record->value.' %', 'fixed' => Money::format($record->value, 'bg'), default => 'Безплатна доставка' }),
                TextColumn::make('used_count')->label('Използван')->formatStateUsing(fn ($record) => $record->used_count.($record->max_uses ? ' от '.$record->max_uses : '')),
                TextColumn::make('ends_at')->label('Важи до')->dateTime('d.m.Y H:i')->placeholder('Без край'),
                ToggleColumn::make('is_active')->label('Активен'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoupons::route('/'),
            'create' => Pages\CreateCoupon::route('/create'),
            'edit' => Pages\EditCoupon::route('/{record}/edit'),
        ];
    }
}
