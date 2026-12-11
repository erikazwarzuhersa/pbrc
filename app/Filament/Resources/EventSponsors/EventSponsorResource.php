<?php

namespace App\Filament\Resources\EventSponsors;

use App\Filament\Resources\EventSponsors\Pages\ManageEventSponsors;
use App\Models\EventSponsor;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EventSponsorResource extends Resource
{
    protected static ?string $model = EventSponsor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Sponsor event';

    protected static string|UnitEnum|null $navigationGroup = 'Event';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_id')->label('Event')->relationship('event', 'name')->searchable()->preload()->required(),
            TextInput::make('name')->label('Nama sponsor/partner')->required()->maxLength(150),
            TextInput::make('tier')->label('Kategori dukungan')->placeholder('Contoh: Sponsor utama, Official hydration')->maxLength(80),
            FileUpload::make('logo_path')->label('Logo')->image()->disk('public')->directory('events/sponsors')->maxSize(5120),
            TextInput::make('website_url')->label('Website')->url()->maxLength(500),
            TextInput::make('sort_order')->label('Urutan tampil')->numeric()->minValue(0)->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('event.name')->label('Event')->searchable()->sortable(),
            ImageColumn::make('logo_path')->label('Logo')->disk('public'),
            TextColumn::make('name')->label('Sponsor/partner')->searchable()->sortable(),
            TextColumn::make('tier')->label('Kategori'),
            TextColumn::make('sort_order')->label('Urutan')->sortable(),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ])->toolbarActions([
            BulkActionGroup::make([DeleteBulkAction::make()]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEventSponsors::route('/')];
    }
}
