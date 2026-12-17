<?php

namespace App\Filament\Resources\EventInquiries\Pages;

use App\Filament\Resources\EventInquiries\EventInquiryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEventInquiry extends CreateRecord
{
    protected static string $resource = EventInquiryResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
