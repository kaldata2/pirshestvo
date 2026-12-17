<?php

namespace App\Filament\Resources\GalleryAlbums\Pages;

use App\Filament\Resources\GalleryAlbums\GalleryAlbumResource;
use Filament\Resources\Pages\EditRecord;

class EditGalleryAlbum extends EditRecord
{
    protected static string $resource = GalleryAlbumResource::class;

    protected function getHeaderActions(): array
    {
        return method_exists(GalleryAlbumResource::class, 'editActions') ? GalleryAlbumResource::editActions($this) : [\Filament\Actions\DeleteAction::make()];
    }
}
