<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Models\NewsletterSubscriber;
use App\Support\Lang;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'email';

    public static function getNavigationGroup(): ?string { return 'Маркетинг'; }
    public static function getNavigationLabel(): string { return 'Абонати за бюлетин'; }
    public static function getModelLabel(): string { return 'абонат'; }
    public static function getPluralModelLabel(): string { return 'абонати за бюлетин'; }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Абонат')->columns(2)->schema([
                TextInput::make('email')->label('Имейл')->email()->required()->unique(ignoreRecord: true),
                Select::make('locale')->label('Език')->options(collect(Lang::all())->map(fn ($l) => $l['name']))->default('bg')->native(false),
                TextInput::make('token')->default(fn () => Str::random(40))->hidden()->dehydrated(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->label('Имейл')->searchable(),
                TextColumn::make('locale')->label('Език')->formatStateUsing(fn ($state) => Lang::all()[$state]['name'] ?? $state),
                TextColumn::make('source')->label('Откъде')->placeholder('-'),
                TextColumn::make('created_at')->label('Записан')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('unsubscribed_at')->label('Отписан')->dateTime('d.m.Y')->placeholder('-'),
            ])
            ->filters([TernaryFilter::make('unsubscribed_at')->label('Отписани')->nullable()])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNewsletterSubscribers::route('/'),
            'create' => Pages\CreateNewsletterSubscriber::route('/create'),
            'edit' => Pages\EditNewsletterSubscriber::route('/{record}/edit'),
        ];
    }
}
