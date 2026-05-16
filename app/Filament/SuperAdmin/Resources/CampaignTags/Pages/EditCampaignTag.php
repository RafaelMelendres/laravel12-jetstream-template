<?php

namespace App\Filament\SuperAdmin\Resources\CampaignTags\Pages;

use App\Filament\SuperAdmin\Resources\CampaignTags\CampaignTagResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampaignTag extends EditRecord
{
    protected static string $resource = CampaignTagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
