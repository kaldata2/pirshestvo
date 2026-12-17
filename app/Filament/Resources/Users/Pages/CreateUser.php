<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    /** Ролята се записва изрично (не е масово попълваема). Собствената роля не се сменя. */
    protected function afterCreate(): void
    {
        $role = $this->data['role'] ?? 'customer';
        if ($this->record->id !== auth()->id() && array_key_exists($role, \App\Models\User::ROLES)) {
            $this->record->forceFill(['role' => $role])->save();
        }
    }
}
