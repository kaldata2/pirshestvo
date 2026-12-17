<?php

namespace App\Filament\Resources\DeliveryZones\Pages;

use App\Filament\Resources\DeliveryZones\DeliveryZoneResource;
use Filament\Resources\Pages\ListRecords;

class ListDeliveryZones extends ListRecords
{
    protected static string $resource = DeliveryZoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('map')->label('Виж картата в сайта')->color('gray')->url(fn () => lr('delivery'))->openUrlInNewTab(),
            \Filament\Actions\CreateAction::make(),
        ];
    }
}
