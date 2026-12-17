<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\Action::make('forgetDevices')->label('Забрави запомнените устройства')->color('gray')->requiresConfirmation()
            ->action(function () {
                $n = \App\Support\TrustedDevices::forget($this->record);
                \Filament\Notifications\Notification::make()->title('Забравени устройства: '.$n)->success()->send();
            }), \Filament\Actions\DeleteAction::make()->hidden(fn ($record) => $record->id === auth()->id())];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    /** Ролята се записва изрично (не е масово попълваема). Собствената роля не се сменя. */
    protected function afterSave(): void
    {
        $role = $this->data['role'] ?? 'customer';
        if ($this->record->id !== auth()->id() && array_key_exists($role, \App\Models\User::ROLES)) {
            $this->record->forceFill(['role' => $role])->save();
        }
    }
}
