<?php

namespace App\Filament\Resources\EventInquiries\Pages;

use App\Filament\Resources\EventInquiries\EventInquiryResource;
use Filament\Resources\Pages\ListRecords;

class ListEventInquiries extends ListRecords
{
    protected static string $resource = EventInquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()];
    }
}
