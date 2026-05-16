<?php

namespace App\Filament\SuperAdmin\Resources\CampaignTags;

use App\Filament\SuperAdmin\Resources\CampaignTags\Pages\CreateCampaignTag;
use App\Filament\SuperAdmin\Resources\CampaignTags\Pages\EditCampaignTag;
use App\Filament\SuperAdmin\Resources\CampaignTags\Pages\ListCampaignTags;
use App\Filament\SuperAdmin\Resources\CampaignTags\Schemas\CampaignTagForm;
use App\Filament\SuperAdmin\Resources\CampaignTags\Tables\CampaignTagsTable;
use App\Models\CampaignTag;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CampaignTagResource extends Resource
{
    protected static ?string $model = CampaignTag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return CampaignTagForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CampaignTagsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCampaignTags::route('/'),
            'create' => CreateCampaignTag::route('/create'),
            'edit' => EditCampaignTag::route('/{record}/edit'),
        ];
    }
}
