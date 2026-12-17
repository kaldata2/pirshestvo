<?php

namespace App\Filament\Resources\GalleryAlbums;

use App\Filament\Support\Fields;
use App\Models\GalleryAlbum;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Галерия: всяко събитие е албум със снимки. */
class GalleryAlbumResource extends Resource
{
    protected static ?string $model = GalleryAlbum::class;

    protected static ?string $slug = 'gallery';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 3;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'Маркетинг'; }
    public static function getNavigationLabel(): string { return 'Галерия'; }
    public static function getModelLabel(): string { return 'събитие в галерията'; }
    public static function getPluralModelLabel(): string { return 'Галерия'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->tr('title', 'bg'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Събитие')->description('Например: Сватба в Банско, фирмено парти за 120 души.')->schema([
                Fields::translated('album', ['title' => ['Заглавие', 'text'], 'description' => ['Кратко описание', 'textarea']]),
            ]),
            Section::make('2. Снимки')->description('Първата снимка е корицата. Снимките се смаляват сами.')->schema([
                Repeater::make('photos')->hiddenLabel()->relationship()->orderColumn('sort_order')->reorderable()->grid(3)
                    ->addActionLabel('Добави снимка')
                    ->schema([
                        FileUpload::make('path')->hiddenLabel()->image()->disk('public')->directory(Fields::datedDir('gallery'))->imageEditor()->required(),
                        TextInput::make('alt.bg')->label('Какво има на снимката')->maxLength(200),
                    ]),
            ]),
            Section::make('3. Показване')->columns(2)->schema([
                TextInput::make('slug')->label('Адрес (на латиница)')->helperText('Празно - прави се сам от заглавието.')->unique(ignoreRecord: true)->alphaDash()
                    ->dehydrateStateUsing(fn ($state, $get) => $state ?: Str::slug(Str::transliterate((string) ($get('title.bg') ?? ''))) ?: Str::random(8)),
                DatePicker::make('event_date')->label('Дата на събитието')->native(false)->displayFormat('d.m.Y'),
                TextInput::make('sort_order')->label('Подредба')->numeric()->default(0),
                Toggle::make('is_active')->label('Показва се на сайта')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('event_date', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('photos')->withCount('photos'))
            ->columns([
                ImageColumn::make('photos.path')->label('')->disk('public')->limit(1)->square()->imageSize(48),
                TextColumn::make('title')->label('Събитие')->state(fn ($record) => $record->tr('title', 'bg'))->description(fn ($record) => $record->photos_count.' снимки'),
                TextColumn::make('event_date')->label('Дата')->date('d.m.Y')->sortable(),
                ToggleColumn::make('is_active')->label('На сайта'),
            ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGalleryAlbums::route('/'),
            'create' => Pages\CreateGalleryAlbum::route('/create'),
            'edit' => Pages\EditGalleryAlbum::route('/{record}/edit'),
        ];
    }
}
