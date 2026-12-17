<?php

namespace App\Filament\Resources\Packages;

use App\Filament\Support\Fields;
use App\Models\Package;
use App\Models\Product;
use App\Support\Lang;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Готови менюта „за N души“: позиции с предложено ястие и възможни замени. */
class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'Меню и продукти'; }
    public static function getNavigationLabel(): string { return 'Готови менюта'; }
    public static function getModelLabel(): string { return 'готово меню'; }
    public static function getPluralModelLabel(): string { return 'Готови менюта'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->tr('name', 'bg'); }

    /** Преводите на кратко поле в позицията: по едно поле за всеки език освен основния. */
    private static function otherLangs(string $field, string $label): Fieldset
    {
        $inputs = [];
        foreach (Lang::all() as $code => $lang) {
            if ($code !== Lang::default()) {
                $inputs[] = TextInput::make("$field.$code")->label($lang['name'])->maxLength(160);
            }
        }

        return Fieldset::make($label.' - преводи')->columns(3)->schema($inputs);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Име и описание')->description('Например "Меню Класик". Попълнете български, другите езици може и по-късно.')->schema([
                Fields::translated('pkg', [
                    'name' => ['Име', 'text'],
                    'short' => ['Кратко описание (в картата)', 'text'],
                    'description' => ['Подробно описание', 'textarea'],
                ]),
                FileUpload::make('image')->label('Снимка')->image()->disk('public')->directory(Fields::datedDir('packages'))->imageEditor(),
            ]),
            Section::make('2. Цена и брой хора')->columns(2)->schema([
                Fields::money('price_per_person_cents', 'Цена на човек')->required()->helperText('С предложените ястия. Замените могат да добавят доплащане.'),
                TextInput::make('persons')->label('Предложен брой хора')->numeric()->required()->default(20),
                TextInput::make('min_persons')->label('Най-малко хора')->numeric()->required()->default(10),
                TextInput::make('max_persons')->label('Най-много хора')->numeric()->required()->default(300),
                TextInput::make('lead_hours')->label('Поръчка поне толкова часа предварително')->numeric()->default(48)->suffix('ч'),
                TextInput::make('slug')->label('Адрес (на латиница)')->unique(ignoreRecord: true)
                    ->helperText('Празно - прави се от името.')
                    ->dehydrateStateUsing(fn ($state, $get) => Str::slug($state ?: Str::ascii($get('name.bg') ?? ''))),
            ]),
            Section::make('3. Позиции в менюто')->description('Всяка позиция е една част от менюто (например "Студено предястие"). Отбележете кое ястие е предложено; другите са замени, които клиентът може да избере - с доплащане на човек или без.')->schema([
                Repeater::make('slots')->hiddenLabel()->relationship()->orderColumn('sort_order')->reorderable()->collapsible()
                    ->addActionLabel('Добави позиция')
                    ->itemLabel(fn (array $state) => $state['name']['bg'] ?? null)
                    ->schema([
                        TextInput::make('name.bg')->label('Позиция')->placeholder('Студено предястие')->required()->maxLength(120),
                        TextInput::make('note.bg')->label('Количество или бележка')->placeholder('3 хапки на човек')->maxLength(160),
                        self::otherLangs('name', 'Позиция'),
                        self::otherLangs('note', 'Бележка'),
                        Repeater::make('options')->label('Ястия за избор')->relationship()->orderColumn('sort_order')->reorderable()
                            ->addActionLabel('Добави ястие')->columns(3)->minItems(1)
                            ->schema([
                                Select::make('product_id')->label('Ястие')->required()->searchable()
                                    ->options(fn () => Product::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'bg')])),
                                Fields::money('extra_cents', 'Доплащане на човек')->default(0),
                                Toggle::make('is_default')->label('Предложено')->inline(false),
                            ]),
                    ]),
            ]),
            Section::make('4. Показване')->columns(3)->schema([
                Toggle::make('is_active')->label('Показва се на сайта')->default(true),
                Toggle::make('is_featured')->label('На началната страница'),
                TextInput::make('sort_order')->label('Подредба')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->square()->imageSize(48),
                TextColumn::make('name')->label('Меню')->state(fn ($record) => $record->tr('name', 'bg'))
                    ->description(fn ($record) => $record->slots()->count().' позиции, '.$record->min_persons.'-'.$record->max_persons.' души')->wrap(),
                TextColumn::make('price_per_person_cents')->label('На човек')->formatStateUsing(fn ($state) => Money::format($state, 'bg')),
                ToggleColumn::make('is_active')->label('На сайта'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackages::route('/'),
            'create' => Pages\CreatePackage::route('/create'),
            'edit' => Pages\EditPackage::route('/{record}/edit'),
        ];
    }
}
