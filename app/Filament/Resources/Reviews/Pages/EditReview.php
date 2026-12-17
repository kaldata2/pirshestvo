<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Filament\Resources\Reviews\ReviewResource;
use Filament\Resources\Pages\EditRecord;

class EditReview extends EditRecord
{
    protected static string $resource = ReviewResource::class;

    protected function getHeaderActions(): array
    {
        return method_exists(ReviewResource::class, 'editActions') ? ReviewResource::editActions($this) : [\Filament\Actions\DeleteAction::make()];
    }
}
