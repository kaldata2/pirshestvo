<?php

namespace App\Filament\Resources\EventInquiries\Pages;

use App\Filament\Resources\EventInquiries\EventInquiryResource;
use Filament\Resources\Pages\EditRecord;

class EditEventInquiry extends EditRecord
{
    protected static string $resource = EventInquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }
}
