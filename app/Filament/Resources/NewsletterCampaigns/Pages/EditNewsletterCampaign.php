<?php

namespace App\Filament\Resources\NewsletterCampaigns\Pages;

use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use Filament\Resources\Pages\EditRecord;

class EditNewsletterCampaign extends EditRecord
{
    protected static string $resource = NewsletterCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return method_exists(NewsletterCampaignResource::class, 'editActions') ? NewsletterCampaignResource::editActions($this) : [\Filament\Actions\DeleteAction::make()];
    }
}
