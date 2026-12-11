<?php

namespace App\Filament\Resources\EventSponsors\Pages;

use App\Filament\Resources\EventSponsors\EventSponsorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEventSponsors extends ManageRecords
{
    protected static string $resource = EventSponsorResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
