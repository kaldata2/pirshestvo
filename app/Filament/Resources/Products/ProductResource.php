<?php

namespace App\Filament\Resources\Products;

use App\Filament\Support\Fields;
use App\Models\Product;
use App\Support\Labels;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static ?int $navigationSort = 1;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'Меню и продукти'; }
    public static function getNavigationLabel(): string { return 'Продукти'; }
    public static function getModelLabel(): string { return 'продукт'; }
    public static function getPluralModelLabel(): string { return 'продукти'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->tr('name', 'bg'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Име и описание')->description('Попълнете български, другите езици може и по-късно.')->schema([
                Fields::translated('prod', [
                    'name' => ['Име', 'text'],
                    'short' => ['Кратко описание (в картата)', 'text'],
                    'description' => ['Подробно описание', 'textarea'],
                    'ingredients' => ['Състав', 'textarea'],
                ]),
            ]),
            Section::make('2. Цена и количество')->columns(2)->schema([
                Fields::money('price_cents', 'Цена')->required(),
                Fields::money('compare_at_cents', 'Стара цена (при намаление)')->helperText('Ако е попълнена и по-висока, продуктът се показва с намаление.'),
                TextInput::make('pieces')->label('Брой хапки/парчета')->numeric(),
                TextInput::make('weight_g')->label('Грамаж')->numeric()->suffix('г'),
                TextInput::make('serves_min')->label('За колко души - от')->numeric(),
                TextInput::make('serves_max')->label('За колко души - до')->numeric(),
                TextInput::make('min_qty')->label('Минимално количество')->numeric()->default(1),
                TextInput::make('lead_hours')->label('Поръчка поне толкова часа предварително')->numeric()->default(24)->suffix('ч'),
            ]),
            Section::make('3. Снимки')->schema([
                Repeater::make('images')->hiddenLabel()->relationship()->orderColumn('sort_order')->reorderable()->grid(3)
                    ->addActionLabel('Добави снимка')
                    ->schema([
                        FileUpload::make('path')->hiddenLabel()->image()->disk('public')->directory(Fields::datedDir('products'))->imageEditor()->required(),
                    ]),
            ]),
            Section::make('4. Алергени и хранене')->columns(2)->schema([
                CheckboxList::make('allergens')->label('Алергени')->options(Labels::ALLERGENS)->columns(2),
                CheckboxList::make('diets')->label('Отличителни знаци')->options(Labels::DIETS),
            ]),
            Section::make('5. Категория и показване')->columns(2)->schema([
                Select::make('category_id')->label('Категория')->relationship('category', 'slug')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->tr('name', 'bg'))->preload()->required(),
                TextInput::make('slug')->label('Адрес (на латиница)')->unique(ignoreRecord: true)
                    ->helperText('Ако е празно, се попълва от името.')
                    ->dehydrateStateUsing(fn ($state, $get) => Str::slug($state ?: Str::ascii($get('name.bg') ?? ''))),
                TextInput::make('sku')->label('Код'),
                TextInput::make('sort_order')->label('Подредба')->numeric()->default(0),
                Toggle::make('is_active')->label('Показва се на сайта')->default(true),
                Toggle::make('is_featured')->label('На началната страница'),
                Toggle::make('is_new')->label('Знак "Ново"'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->with(['images', 'category']))
            ->columns([
                ImageColumn::make('images.path')->label('')->disk('public')->limit(1)->square()->imageSize(48),
                TextColumn::make('name')->label('Продукт')->formatStateUsing(fn ($record) => $record->tr('name', 'bg'))
                    ->description(fn ($record) => $record->category?->tr('name', 'bg'))
                    ->searchable(query: fn ($query, $search) => $query->where('name->bg', 'like', "%$search%")),
                TextColumn::make('price_cents')->label('Цена')->sortable()
                    ->formatStateUsing(fn ($record) => Money::format($record->price_cents, 'bg'))
                    ->description(fn ($record) => $record->isOnSale() ? 'беше '.Money::format($record->compare_at_cents, 'bg') : null),
                ToggleColumn::make('is_featured')->label('Начална'),
                ToggleColumn::make('is_active')->label('Активен'),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Категория')->relationship('category', 'slug')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->tr('name', 'bg')),
                TernaryFilter::make('is_active')->label('Активен'),
            ])
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()->label('Копирай')
                    ->mutateRecordDataUsing(fn (array $data) => [...$data, 'slug' => $data['slug'].'-'.Str::lower(Str::random(4)), 'is_active' => false]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
