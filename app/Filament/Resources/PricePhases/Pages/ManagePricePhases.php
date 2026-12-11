<?php

namespace App\Filament\Resources\PricePhases\Pages;

use App\Filament\Resources\PricePhases\PricePhaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePricePhases extends ManageRecords
{
    protected static string $resource = PricePhaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
