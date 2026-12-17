<?php

namespace App\Filament\Resources\GiftVouchers\Pages;

use App\Filament\Resources\GiftVouchers\GiftVoucherResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGiftVoucher extends CreateRecord
{
    protected static string $resource = GiftVoucherResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['balance_cents'] = $data['amount_cents'];
        $data['paid_at'] = $data['status'] === 'active' ? now() : null;

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->getRecord()->status === 'active') {
            $this->getRecord()->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
