<?php

namespace App\Filament\Resources\Orders;

use App\Models\Order;
use App\Support\Labels;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 1;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationGroup(): ?string { return 'За преглед'; }
    public static function getNavigationLabel(): string { return 'Поръчки'; }
    public static function getModelLabel(): string { return 'поръчка'; }
    public static function getPluralModelLabel(): string { return 'Поръчки'; }

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', 'new')->count();

        return $n ? (string) $n : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Поръчани продукти')->schema([
                \Filament\Forms\Components\ViewField::make('items_view')->hiddenLabel()->view('filament.order-items'),
            ]),
            Section::make('Състояние')->columns(2)->schema([
                Select::make('status')->label('Състояние')->options(Labels::ORDER_STATUS)->required()->native(false),
                Select::make('payment_status')->label('Плащане')->options(Labels::PAYMENT_STATUS)->required()->native(false),
                TextInput::make('payment_method')->label('Начин на плащане')->formatStateUsing(fn ($state) => Labels::PAYMENT_METHOD[$state] ?? $state)->disabled()->dehydrated(false),
                TextInput::make('payment_ref')->label('Номер на плащането')->disabled()->dehydrated(false),
            ]),
            Section::make('Клиент и доставка')->columns(2)->schema([
                TextInput::make('name')->label('Име')->required(),
                TextInput::make('phone')->label('Телефон')->tel()->required(),
                TextInput::make('email')->label('Имейл')->email()->required(),
                TextInput::make('address')->label('Адрес'),
                DatePicker::make('delivery_date')->label('Дата на доставка')->required(),
                TextInput::make('delivery_slot')->label('Час')->required(),
                Textarea::make('notes')->label('Бележка от клиента')->disabled()->dehydrated(false)->columnSpanFull(),
                Textarea::make('admin_notes')->label('Вътрешна бележка')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('№')->searchable()
                    ->description(fn ($record) => $record->created_at->format('d.m.Y H:i')),
                TextColumn::make('name')->label('Клиент')->searchable()->description(fn ($record) => $record->phone),
                TextColumn::make('delivery_date')->label('Доставка')->date('d.m.Y')->sortable()->description(fn ($record) => $record->delivery_slot),
                TextColumn::make('total_cents')->label('Сума')->formatStateUsing(fn ($state) => Money::format($state, 'bg'))->description(fn ($record) => $record->voucher_cents ? 'Ваучер '.$record->voucher_code.': -'.Money::format($record->voucher_cents, 'bg') : null)->sortable(),
                TextColumn::make('status')->label('Състояние')->badge()->formatStateUsing(fn ($state) => Labels::ORDER_STATUS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'new' => 'warning', 'cancelled' => 'danger', 'done' => 'success', default => 'info' }),
                TextColumn::make('payment_status')->label('Плащане')->badge()->formatStateUsing(fn ($state) => Labels::PAYMENT_STATUS[$state] ?? $state)
                    ->color(fn ($state) => $state === 'paid' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Състояние')->options(Labels::ORDER_STATUS),
            ])
            ->recordActions([EditAction::make()->label('Отвори')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
