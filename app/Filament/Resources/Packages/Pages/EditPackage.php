<?php

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Packages\PackageResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPackage extends EditRecord
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')->label('Отвори в сайта')->color('gray')->url(fn () => lr('package', $this->record->slug))->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
