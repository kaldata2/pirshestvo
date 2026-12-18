<?php

namespace App\Filament\Resources\Reviews;

use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Отзиви от клиенти: пишат се от сайта или се въвеждат тук; на сайта излизат само одобрените. */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $slug = 'reviews';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 4;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'За преглед'; }
    public static function getNavigationLabel(): string { return 'Отзиви'; }
    public static function getModelLabel(): string { return 'отзив'; }
    public static function getPluralModelLabel(): string { return 'Отзиви'; }

    public static function getNavigationBadge(): ?string
    {
        $n = Review::where('is_approved', false)->count();

        return $n ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Отзив')->description('Въвеждайте само истински отзиви от клиенти - измислените са забранени от закона.')->columns(2)->schema([
                TextInput::make('name')->label('Име')->required()->maxLength(120),
                TextInput::make('event')->label('Повод')->maxLength(120),
                Select::make('rating')->label('Оценка')->options([5 => '5 звезди', 4 => '4 звезди', 3 => '3 звезди', 2 => '2 звезди', 1 => '1 звезда'])->default(5)->native(false)->required(),
                TextInput::make('email')->label('Имейл (не се показва)')->email(),
                Textarea::make('text')->label('Текст')->required()->rows(5)->columnSpanFull(),
                Toggle::make('is_approved')->label('Показва се на сайта')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('name')->label('От')->searchable()->description(fn ($record) => trim(str_repeat('★', $record->rating).' '.($record->event ?? '').($record->order_id ? ' · поръчка #'.$record->order?->number : ''))),
            TextColumn::make('text')->label('Отзив')->limit(140),
            TextColumn::make('created_at')->label('Получен')->dateTime('d.m.Y H:i')->sortable(),
            ToggleColumn::make('is_approved')->label('На сайта'),
        ])->recordActions([
            Action::make('approve')->label('Одобри')->icon(Heroicon::OutlinedCheck)->color('success')
                ->visible(fn ($record) => ! $record->is_approved)->action(fn ($record) => $record->update(['is_approved' => true])),
            EditAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReviews::route('/'),
            'create' => Pages\CreateReview::route('/create'),
            'edit' => Pages\EditReview::route('/{record}/edit'),
        ];
    }
}
