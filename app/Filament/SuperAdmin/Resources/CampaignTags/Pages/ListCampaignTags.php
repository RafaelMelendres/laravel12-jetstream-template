<?php

namespace App\Filament\SuperAdmin\Resources\CampaignTags\Pages;

use App\Filament\SuperAdmin\Resources\CampaignTags\CampaignTagResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampaignTags extends ListRecords
{
    protected static string $resource = CampaignTagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
