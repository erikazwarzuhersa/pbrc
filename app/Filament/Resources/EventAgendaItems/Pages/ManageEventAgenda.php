<?php

namespace App\Filament\Resources\EventAgendaItems\Pages;

use App\Filament\Resources\EventAgendaItems\EventAgendaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEventAgenda extends ManageRecords
{
    protected static string $resource = EventAgendaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
