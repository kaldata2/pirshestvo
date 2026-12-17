<?php

namespace App\Filament\Resources\ErrorLogs\Pages;

use App\Filament\Resources\ErrorLogs\ErrorLogResource;
use Filament\Resources\Pages\EditRecord;

class EditErrorLog extends EditRecord
{
    protected static string $resource = ErrorLogResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }
}
