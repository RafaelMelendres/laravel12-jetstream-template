<?php

namespace App\Filament\Gestor\Resources\CampaignTags\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Gestor view of a CampaignTag form. The Gestor only sees and edits tags
 * for their own team (enforced by BelongsToCurrentTeam global scope on
 * the CampaignTag model — the team_id is auto-stamped on creation). No
 * Affiliate binding from this panel.
 */
class CampaignTagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Código (slug da URL)')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Aparece como /signup/{código}. Use kebab-case.'),

                TextInput::make('campaign_label')
                    ->label('Rótulo da campanha')
                    ->maxLength(255),

                DateTimePicker::make('expires_at')
                    ->label('Expira em (opcional)')
                    ->seconds(false),
            ]);
    }
}
