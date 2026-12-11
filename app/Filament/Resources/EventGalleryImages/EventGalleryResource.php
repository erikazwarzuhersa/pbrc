<?php

namespace App\Filament\Resources\EventGalleryImages;

use App\Filament\Resources\EventGalleryImages\Pages\ManageEventGallery;
use App\Models\EventGalleryImage;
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

class EventGalleryResource extends Resource
{
    protected static ?string $model = EventGalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Galeri event';

    protected static string|UnitEnum|null $navigationGroup = 'Event';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_id')->label('Event')->relationship('event', 'name')->searchable()->preload()->required(),
            FileUpload::make('image_path')->label('Foto')->image()->disk('public')->directory('events/gallery')->maxSize(8192)->required(),
            TextInput::make('caption')->label('Keterangan')->maxLength(200),
            TextInput::make('alt_text')->label('Deskripsi gambar untuk aksesibilitas')->maxLength(200),
            TextInput::make('sort_order')->label('Urutan tampil')->numeric()->minValue(0)->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('event.name')->label('Event')->searchable()->sortable(),
            ImageColumn::make('image_path')->label('Foto')->disk('public'),
            TextColumn::make('caption')->label('Keterangan')->searchable(),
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
        return ['index' => ManageEventGallery::route('/')];
    }
}
