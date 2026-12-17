<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Support\Fields;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'Меню и продукти'; }
    public static function getNavigationLabel(): string { return 'Категории'; }
    public static function getModelLabel(): string { return 'категория'; }
    public static function getPluralModelLabel(): string { return 'категории'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->tr('name', 'bg'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Име и описание')->schema([
                Fields::translated('cat', ['name' => ['Име', 'text'], 'description' => ['Кратко описание', 'textarea']]),
            ]),
            Section::make('2. Адрес, снимка и подредба')->columns(2)->schema([
                TextInput::make('slug')->label('Адрес (на латиница)')->required()->unique(ignoreRecord: true)
                    ->helperText('Пример: kanapeta. Ако е празно, се попълва от името.')
                    ->dehydrateStateUsing(fn ($state, $get) => Str::slug($state ?: Str::ascii($get('name.bg') ?? ''))),
                TextInput::make('sort_order')->label('Подредба')->numeric()->default(0)->helperText('По-малкото число е по-напред.'),
                FileUpload::make('image')->label('Снимка')->image()->disk('public')->directory(Fields::datedDir('categories'))->imageEditor(),
                Toggle::make('is_active')->label('Показва се на сайта')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Име')->formatStateUsing(fn ($record) => $record->tr('name', 'bg'))->searchable(),
                TextColumn::make('products_count')->label('Продукти')->counts('products'),
                IconColumn::make('is_active')->label('Активна')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
