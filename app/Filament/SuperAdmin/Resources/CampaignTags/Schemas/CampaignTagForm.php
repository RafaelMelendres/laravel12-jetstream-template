<?php

namespace App\Filament\SuperAdmin\Resources\CampaignTags\Schemas;

use App\Models\Team;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * SuperAdmin view of a CampaignTag form. The SuperAdmin can issue tags
 * for ANY team (including Matriz for platform-wide tags) and optionally
 * bind a tag to a specific Affiliate user.
 */
class CampaignTagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('team_id')
                    ->label('Team (tenant)')
                    ->options(fn () => Team::query()
                        ->withoutGlobalScope('current_team')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->required(),

                TextInput::make('code')
                    ->label('Código (slug da URL)')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Aparece como /signup/{código}. Use kebab-case.'),

                TextInput::make('campaign_label')
                    ->label('Rótulo da campanha')
                    ->maxLength(255),

                Select::make('bound_to_user_id')
                    ->label('Afiliado vinculado (opcional)')
                    ->options(fn () => User::query()
                        ->where('is_affiliate', true)
                        ->pluck('email', 'id')
                        ->all())
                    ->searchable(),

                DateTimePicker::make('expires_at')
                    ->label('Expira em (opcional)')
                    ->seconds(false),
            ]);
    }
}
