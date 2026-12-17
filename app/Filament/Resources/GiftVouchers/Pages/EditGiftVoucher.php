<?php

namespace App\Filament\Resources\GiftVouchers\Pages;

use App\Filament\Resources\GiftVouchers\GiftVoucherResource;
use Filament\Resources\Pages\EditRecord;

class EditGiftVoucher extends EditRecord
{
    protected static string $resource = GiftVoucherResource::class;

    protected function getHeaderActions(): array
    {
        return method_exists(GiftVoucherResource::class, 'editActions') ? GiftVoucherResource::editActions($this) : [\Filament\Actions\DeleteAction::make()];
    }
}
