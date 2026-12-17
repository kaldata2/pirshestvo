<?php

namespace App\Filament\Resources\GiftVouchers;

use App\Filament\Support\Fields;
use App\Models\GiftVoucher;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Подаръчни ваучери: купени от сайта или въведени тук (например продадени на място). */
class GiftVoucherResource extends Resource
{
    protected static ?string $model = GiftVoucher::class;

    protected static ?string $slug = 'vouchers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 4;

    protected static bool $hasTitleCaseModelLabel = false;

    public const STATUSES = ['pending' => 'Чака плащане', 'active' => 'Активен', 'used' => 'Използван', 'cancelled' => 'Отказан'];

    public static function getNavigationGroup(): ?string { return 'Маркетинг'; }
    public static function getNavigationLabel(): string { return 'Подаръчни ваучери'; }
    public static function getModelLabel(): string { return 'ваучер'; }
    public static function getPluralModelLabel(): string { return 'Подаръчни ваучери'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->code; }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Ваучер')->columns(2)->schema([
                TextInput::make('code')->label('Код')->disabled()->dehydrated(false)->placeholder('Прави се сам')->visibleOn('edit'),
                Fields::money('amount_cents', 'Стойност')->required()->disabledOn('edit'),
                Fields::money('balance_cents', 'Остатък')->visibleOn('edit'),
                Select::make('status')->label('Състояние')->options(self::STATUSES)->default('active')->native(false)->required(),
                DatePicker::make('expires_at')->label('Важи до')->native(false)->displayFormat('d.m.Y')->default(now()->addMonths(12)),
            ]),
            Section::make('2. Купувач и получател')->columns(2)->schema([
                TextInput::make('buyer_name')->label('Купувач')->required(),
                TextInput::make('buyer_email')->label('Имейл на купувача')->email()->required(),
                TextInput::make('recipient_name')->label('Получател'),
                TextInput::make('recipient_email')->label('Имейл на получателя')->email(),
                Select::make('locale')->label('Език на писмото')->options(collect(\App\Support\Lang::all())->map(fn ($l) => $l['name']))->default('bg')->native(false),
                Textarea::make('message')->label('Пожелание')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('code')->label('Код')->searchable()->weight('bold')->description(fn ($record) => $record->recipient_name ?: $record->buyer_name),
            TextColumn::make('amount_cents')->label('Стойност')->formatStateUsing(fn ($state, $record) => Money::format($state, 'bg'))
                ->description(fn ($record) => $record->balance_cents !== $record->amount_cents ? 'Остатък '.Money::format($record->balance_cents, 'bg') : null),
            TextColumn::make('status')->label('Състояние')->badge()->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                ->color(fn ($state) => match ($state) { 'active' => 'success', 'pending' => 'warning', default => 'gray' }),
            TextColumn::make('expires_at')->label('Важи до')->date('d.m.Y')->placeholder('-'),
        ])->recordActions([
            Action::make('resend')->label('Прати пак')->icon(Heroicon::OutlinedEnvelope)->color('gray')
                ->visible(fn ($record) => $record->status === 'active')
                ->requiresConfirmation()->modalHeading('Прати ваучера пак по имейл?')
                ->action(function ($record) {
                    $record->send();
                    Notification::make()->title('Ваучерът е изпратен')->success()->send();
                }),
            EditAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGiftVouchers::route('/'),
            'create' => Pages\CreateGiftVoucher::route('/create'),
            'edit' => Pages\EditGiftVoucher::route('/{record}/edit'),
        ];
    }
}
