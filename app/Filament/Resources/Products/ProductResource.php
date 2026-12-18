<?php

namespace App\Filament\Resources\Products;

use App\Filament\Support\Fields;
use App\Models\Product;
use App\Support\Labels;
use App\Support\Money;
use BackedEnum;
use App\Jobs\EnhanceProductPhoto;
use App\Support\Ai;
use App\Support\ProductAi;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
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
    public static function getPluralModelLabel(): string { return 'Продукти'; }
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
                // Бутоните са точно под полетата, които попълват.
                Actions::make([
                    Action::make('aiDescribe')->label('Описание, състав и алергени с AI')->icon(Heroicon::OutlinedSparkles)
                        ->disabled(fn () => ! Ai::hasText())->tooltip(fn () => Ai::hasText() ? null : 'Въведете ключ за Claude в Настройки > Изкуствен интелект')
                        ->action(function ($livewire) {
                            // Четем и пишем направо в данните на формата - работи и за полетата в скритите раздели за език.
                            $name = trim((string) data_get($livewire->data, 'name.bg'));
                            if ($name === '') {
                                Notification::make()->warning()->title('Първо напишете името на български')->seconds(10)->send();

                                return;
                            }
                            try {
                                $r = ProductAi::describe($name, data_get($livewire->data, 'description.bg'));
                            } catch (\Throwable $e) {
                                report($e);
                                Notification::make()->danger()->title('Не стана')->body(mb_substr($e->getMessage(), 0, 200))->persistent()->send();

                                return;
                            }
                            foreach (['short', 'description', 'ingredients'] as $f) {
                                $r[$f] !== '' && data_set($livewire->data, $f.'.bg', $r[$f]);
                            }
                            data_set($livewire->data, 'allergens', $r['allergens']);
                            data_set($livewire->data, 'diets', $r['diets']);
                            Notification::make()->success()->title('Попълнено - прегледайте и запазете')->body('Алергените са предложение: проверете ги по вашата рецепта.')->seconds(12)->send();
                        }),
                    Action::make('aiTranslate')->label('Преведи на всички езици')->icon(Heroicon::OutlinedLanguage)
                        ->disabled(fn () => ! Ai::hasText())->tooltip(fn () => Ai::hasText() ? null : 'Въведете ключ за Claude в Настройки > Изкуствен интелект')
                        ->action(function ($livewire) {
                            $bg = [];
                            foreach (ProductAi::TEXT_FIELDS as $f) {
                                $bg[$f] = (string) data_get($livewire->data, $f.'.bg');
                            }
                            try {
                                $t = ProductAi::translate($bg);
                            } catch (\Throwable $e) {
                                report($e);
                                Notification::make()->danger()->title('Не стана')->body(mb_substr($e->getMessage(), 0, 200))->persistent()->send();

                                return;
                            }
                            $n = 0;
                            foreach ($t as $field => $langs) {
                                foreach ($langs as $code => $text) {
                                    data_set($livewire->data, $field.'.'.$code, $text);
                                    $n++;
                                }
                            }
                            Notification::make()->{$n ? 'success' : 'warning'}()->seconds(12)
                                ->title($n ? 'Преведени текстове: '.$n.' - прегледайте езиците и запазете' : 'Няма превод - опитайте пак')->send();
                        }),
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
                Actions::make([
                    self::photoAction('retouch', 'Подобри снимките с AI', 'Като от фотограф: светлина, цветове, острота, почистени трохи и петна. Храната, чинията и фонът остават същите.'),
                    self::photoAction('studio', 'Студийни снимки с AI', 'Снимка като от каталог: същата храна, но на нова маса, покривка и фон, с мека светлина и подредба като от професионален фотограф.'),
                    Action::make('restorePhotos')->label('Върни оригиналите')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                        ->visible(fn (?Product $record) => (bool) $record?->images()->whereNotNull('original_path')->exists())
                        ->requiresConfirmation()
                        ->action(function (Product $record, $livewire) {
                            foreach ($record->images()->whereNotNull('original_path')->get() as $img) {
                                $ai = $img->path;
                                $img->path = $img->original_path;
                                $img->original_path = null;
                                $img->saveQuietly();
                                $ai !== $img->path && \Illuminate\Support\Facades\Storage::disk('public')->delete($ai);
                            }
                            Notification::make()->success()->title('Оригиналните снимки са върнати')->send();
                            $livewire->redirect(static::getUrl('edit', ['record' => $record]));
                        }),
                ])->visible(fn (?Product $record) => (bool) $record?->exists),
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

    private static function photoAction(string $mode, string $label, string $help): Action
    {
        return Action::make('photos_'.$mode)->label($label)->icon(Heroicon::OutlinedSparkles)
            ->disabled(fn () => ! Ai::hasImages())->tooltip(fn () => Ai::hasImages() ? null : 'Въведете ключ за OpenAI в Настройки > Изкуствен интелект')
            ->requiresConfirmation()->modalHeading($label)
            ->modalDescription($help.' Отнема 1-2 минути на снимка и се плаща на OpenAI за всяка. Първо запазете новите снимки. Ще получите известие в камбанката.')
            ->schema($mode === 'studio' ? [
                \Filament\Forms\Components\Select::make('style')->label('Стил (един за всички продукти)')->native(false)
                    ->options(EnhanceProductPhoto::styleOptions())->default(EnhanceProductPhoto::style())->required()
                    ->helperText('Изборът се запомня и важи за всички следващи студийни снимки, за да изглежда менюто като един каталог.'),
            ] : [])
            ->action(function (Product $record, array $data) use ($mode) {
                if ($mode === 'studio' && isset(EnhanceProductPhoto::STYLES[$data['style'] ?? ''])) {
                    \App\Models\Setting::put('ai.photo_style', $data['style']);
                }
                $n = 0;
                foreach ($record->images as $img) {
                    EnhanceProductPhoto::dispatch($img->id, $mode, auth()->id());
                    $n++;
                }
                Notification::make()->{$n ? 'success' : 'warning'}()->title($n ? 'Започнах: '.$n.' снимки' : 'Продуктът няма запазени снимки')->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->with(['images', 'category']))
            ->columns([
                ImageColumn::make('images.path')->label('')->disk('public')->limit(1)->square()->imageSize(48),
                TextColumn::make('name')->label('Продукт')->state(fn ($record) => $record->tr('name', 'bg'))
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
