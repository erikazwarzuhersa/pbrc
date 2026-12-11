<?php

namespace App\Filament\Resources\EventGalleryImages\Pages;

use App\Filament\Resources\EventGalleryImages\EventGalleryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEventGallery extends ManageRecords
{
    protected static string $resource = EventGalleryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
