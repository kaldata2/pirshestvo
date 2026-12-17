<?php

namespace App\Filament\Resources\ContactMessages;

use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static ?string $slug = 'messages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 3;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'За преглед'; }
    public static function getNavigationLabel(): string { return 'Съобщения'; }
    public static function getModelLabel(): string { return 'съобщение'; }
    public static function getPluralModelLabel(): string { return 'Съобщения'; }

    public static function getNavigationBadge(): ?string
    {
        $n = ContactMessage::where('status', 'new')->count();

        return $n ? (string) $n : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Съобщение')->columns(2)->schema([
                TextInput::make('name')->label('Име')->disabled(),
                TextInput::make('email')->label('Имейл')->disabled(),
                TextInput::make('phone')->label('Телефон')->disabled(),
                Select::make('status')->label('Състояние')->options(['new' => 'Ново', 'done' => 'Отговорено'])->native(false)->required(),
                Textarea::make('message')->label('Текст')->disabled()->rows(6)->columnSpanFull(),
                Textarea::make('admin_notes')->label('Вътрешна бележка')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('name')->label('От')->searchable()->description(fn ($record) => $record->email),
            TextColumn::make('message')->label('Съобщение')->limit(120),
            TextColumn::make('created_at')->label('Получено')->dateTime('d.m.Y H:i')->sortable(),
            TextColumn::make('status')->label('Състояние')->badge()->formatStateUsing(fn ($state) => $state === 'new' ? 'Ново' : 'Отговорено')->color(fn ($state) => $state === 'new' ? 'warning' : 'success'),
        ])->recordActions([EditAction::make()->label('Отвори')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContactMessages::route('/'),
            'edit' => Pages\EditContactMessage::route('/{record}/edit'),
        ];
    }
}
