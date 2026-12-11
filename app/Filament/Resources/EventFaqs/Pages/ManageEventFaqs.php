<?php

namespace App\Filament\Resources\EventFaqs\Pages;

use App\Filament\Resources\EventFaqs\EventFaqResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEventFaqs extends ManageRecords
{
    protected static string $resource = EventFaqResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
