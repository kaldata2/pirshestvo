<?php

namespace App\Filament\Resources\EventInquiries;

use App\Filament\Support\Fields;
use App\Models\EventInquiry;
use App\Support\Labels;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EventInquiryResource extends Resource
{
    protected static ?string $model = EventInquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'За преглед'; }
    public static function getNavigationLabel(): string { return 'Запитвания за събития'; }
    public static function getModelLabel(): string { return 'запитване'; }
    public static function getPluralModelLabel(): string { return 'Запитвания за събития'; }

    public static function getNavigationBadge(): ?string
    {
        $n = EventInquiry::where('status', 'new')->count();

        return $n ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Събитие')->columns(2)->schema([
                Select::make('event_type')->label('Вид събитие')->options(Labels::EVENT_TYPES)->required()->native(false),
                Select::make('service_style')->label('Вид обслужване')->options(Labels::SERVICE_STYLES)->native(false),
                TextInput::make('guests')->label('Гости')->numeric()->required(),
                Fields::money('budget_per_guest_cents', 'Бюджет на човек'),
                DatePicker::make('event_date')->label('Дата'),
                TimePicker::make('event_time')->label('Час'),
                TextInput::make('venue')->label('Място')->columnSpanFull(),
                Fields::money('estimate_cents', 'Ориентировъчна сума от калкулатора')->disabled()->dehydrated(false),
            ]),
            Section::make('2. Клиент')->columns(2)->schema([
                TextInput::make('name')->label('Име')->required(),
                TextInput::make('company')->label('Фирма'),
                TextInput::make('phone')->label('Телефон')->tel()->required(),
                TextInput::make('email')->label('Имейл')->email()->required(),
                Textarea::make('message')->label('Съобщение')->columnSpanFull(),
            ]),
            Section::make('3. Обработка')->columns(2)->schema([
                Select::make('status')->label('Състояние')->options(Labels::INQUIRY_STATUS)->required()->native(false),
                Textarea::make('admin_notes')->label('Вътрешна бележка')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Клиент')->searchable()->description(fn ($record) => $record->phone),
                TextColumn::make('event_type')->label('Събитие')->formatStateUsing(fn ($state) => Labels::EVENT_TYPES[$state] ?? $state)
                    ->description(fn ($record) => $record->guests.' гости'),
                TextColumn::make('event_date')->label('Дата')->date('d.m.Y')->sortable(),
                TextColumn::make('estimate_cents')->label('Ориентировъчно')->formatStateUsing(fn ($state) => $state ? Money::format($state, 'bg') : '-'),
                TextColumn::make('status')->label('Състояние')->badge()->formatStateUsing(fn ($state) => Labels::INQUIRY_STATUS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'new' => 'warning', 'declined' => 'danger', 'accepted', 'done' => 'success', default => 'info' }),
            ])
            ->filters([SelectFilter::make('status')->label('Състояние')->options(Labels::INQUIRY_STATUS)])
            ->recordActions([EditAction::make()->label('Отвори')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEventInquiries::route('/'),
            'create' => Pages\CreateEventInquiry::route('/create'),
            'edit' => Pages\EditEventInquiry::route('/{record}/edit'),
        ];
    }
}
