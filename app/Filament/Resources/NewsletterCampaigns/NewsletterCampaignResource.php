<?php

namespace App\Filament\Resources\NewsletterCampaigns;

use App\Filament\Support\Fields;
use App\Jobs\SendCampaign;
use App\Mail\CampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

/** Бюлетини: писмо до потвърдените абонати, всеки на своя език. */
class NewsletterCampaignResource extends Resource
{
    protected static ?string $model = NewsletterCampaign::class;

    protected static ?string $slug = 'campaigns';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationGroup(): ?string { return 'Маркетинг'; }
    public static function getNavigationLabel(): string { return 'Бюлетини'; }
    public static function getModelLabel(): string { return 'бюлетин'; }
    public static function getPluralModelLabel(): string { return 'Бюлетини'; }
    public static function getRecordTitle(?Model $record): ?string { return $record?->tr('subject', 'bg'); }

    public static function audience(): int
    {
        return NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Писмо')->description('Празен ред разделя абзаците. Ред с "## " отпред е подзаглавие. Ред като [Към менюто](https://pirshestvo.bg/menu) става бутон. Празен превод - абонатът получава българския текст.')->schema([
                Fields::translated('campaign', ['subject' => ['Тема', 'text'], 'body' => ['Текст', 'textarea']]),
            ]),
        ])->disabled(fn ($record) => $record && $record->status !== 'draft');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('subject')->label('Тема')->state(fn ($record) => $record->tr('subject', 'bg')),
            TextColumn::make('status')->label('Състояние')->badge()
                ->formatStateUsing(fn ($state, $record) => match ($state) { 'sent' => 'Изпратен', 'sending' => 'Изпраща се', default => 'Чернова' }.($state !== 'draft' ? ' ('.$record->sent_count.')' : ''))
                ->color(fn ($state) => match ($state) { 'sent' => 'success', 'sending' => 'warning', default => 'gray' }),
            TextColumn::make('sent_at')->label('Изпратен на')->dateTime('d.m.Y H:i')->placeholder('-'),
        ])->recordActions([EditAction::make()->label(fn ($record) => $record->status === 'draft' ? 'Редактирай' : 'Отвори')]);
    }

    /** Бутоните горе в редакцията: проба до мен и изпращане до всички. */
    public static function editActions($page): array
    {
        return [
            Action::make('test')->label('Проба до мен')->icon(Heroicon::OutlinedEnvelope)->color('gray')
                ->action(function () use ($page) {
                    $page->save(false);
                    Mail::to(auth()->user()->email)->locale('bg')->send(new CampaignMail($page->getRecord()->fresh()));
                    Notification::make()->title('Пробата е изпратена до '.auth()->user()->email)->success()->send();
                }),
            Action::make('send')->label('Изпрати на абонатите')->icon(Heroicon::OutlinedPaperAirplane)->color('primary')
                ->visible(fn () => $page->getRecord()->status === 'draft')
                ->requiresConfirmation()
                ->modalHeading('Изпращане на бюлетина')
                ->modalDescription(fn () => 'Писмото тръгва до '.self::audience().' потвърдени абоната, всеки на своя език. Това не може да се спре по средата.')
                ->modalSubmitActionLabel('Изпрати')
                ->action(function () use ($page) {
                    $page->save(false);
                    $record = $page->getRecord()->fresh();
                    $record->update(['status' => 'sending', 'sent_count' => 0]);
                    SendCampaign::dispatch($record->id);
                    Notification::make()->title('Бюлетинът се изпраща - до няколко минути тръгва до всички')->success()->send();
                    $page->redirect(static::getUrl('index'));
                }),
            \Filament\Actions\DeleteAction::make()->visible(fn () => $page->getRecord()->status === 'draft'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNewsletterCampaigns::route('/'),
            'create' => Pages\CreateNewsletterCampaign::route('/create'),
            'edit' => Pages\EditNewsletterCampaign::route('/{record}/edit'),
        ];
    }
}
