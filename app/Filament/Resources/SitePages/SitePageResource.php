<?php

namespace App\Filament\Resources\SitePages;

use App\Filament\Support\Fields;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Текстови страници: общи условия, поверителност, бисквитки, за нас... */
class SitePageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $slug = 'pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 3;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'Сайт и настройки'; }
    public static function getNavigationLabel(): string { return 'Страници'; }
    public static function getModelLabel(): string { return 'страница'; }
    public static function getPluralModelLabel(): string { return 'страници'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->tr('title', 'bg'); }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Текст')->description('Празен ред разделя абзаците. Ред, започващ с "## ", е подзаглавие.')->schema([
                Fields::translated('page', ['title' => ['Заглавие', 'text'], 'body' => ['Текст', 'textarea']]),
            ]),
            Section::make('2. Адрес и показване')->columns(2)->schema([
                TextInput::make('slug')->label('Адрес (на латиница)')->required()->unique(ignoreRecord: true)->alphaDash(),
                TextInput::make('sort_order')->label('Подредба')->numeric()->default(0),
                Toggle::make('in_footer')->label('Връзка в долната част')->default(true),
                Toggle::make('is_active')->label('Показва се на сайта')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('title')->label('Страница')->formatStateUsing(fn ($record) => $record->tr('title', 'bg'))->description(fn ($record) => '/page/'.$record->slug),
            ToggleColumn::make('in_footer')->label('В долната част'),
            ToggleColumn::make('is_active')->label('Активна'),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSitePages::route('/'),
            'create' => Pages\CreateSitePage::route('/create'),
            'edit' => Pages\EditSitePage::route('/{record}/edit'),
        ];
    }
}
