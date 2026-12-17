<?php

namespace App\Filament\Resources\Users;

use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Потребители и роли. Само администратор има достъп. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string { return 'Сайт и настройки'; }
    public static function getNavigationLabel(): string { return 'Потребители и роли'; }
    public static function getModelLabel(): string { return 'потребител'; }
    public static function getPluralModelLabel(): string { return 'потребители'; }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Данни')->columns(2)->schema([
                TextInput::make('name')->label('Име')->required()->maxLength(120),
                TextInput::make('email')->label('Имейл')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('phone')->label('Телефон')->tel(),
            ]),
            Section::make('2. Роля и парола')->columns(2)->schema([
                Select::make('role')->label('Роля')->options(User::ROLES)->required()->native(false)->default('customer')
                    ->helperText('Администратор: всичко. Редактор: продукти, поръчки, запитвания и маркетинг, без потребители и настройки. Клиент: само профил на сайта.')
                    ->disabled(fn ($record) => $record?->id === auth()->id())
                    ->dehydrated(false)
                    ->afterStateHydrated(fn ($component, $record) => $component->state($record?->role ?? 'customer')),
                TextInput::make('password')->label('Парола')->password()->revealable()->minLength(10)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText('При редакция оставете празно, за да не се сменя.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Име')->searchable()->description(fn ($record) => $record->email),
                TextColumn::make('phone')->label('Телефон')->placeholder('-'),
                TextColumn::make('role')->label('Роля')->badge()->formatStateUsing(fn ($state) => User::ROLES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'admin' => 'danger', 'editor' => 'warning', default => 'gray' }),
                TextColumn::make('orders_count')->label('Поръчки')->counts('orders'),
                TextColumn::make('created_at')->label('Регистриран')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('role')->label('Роля')->options(User::ROLES)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
