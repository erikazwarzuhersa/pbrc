<?php

namespace App\Filament\Resources\EventAgendaItems;

use App\Filament\Resources\EventAgendaItems\Pages\ManageEventAgenda;
use App\Models\EventAgenda;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EventAgendaResource extends Resource
{
    protected static ?string $model = EventAgenda::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Rundown event';

    protected static string|UnitEnum|null $navigationGroup = 'Event';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_id')->label('Event')->relationship('event', 'name')->searchable()->preload()->required(),
            TextInput::make('title')->label('Kegiatan')->required()->maxLength(180),
            DateTimePicker::make('starts_at')->label('Mulai (WIT)')->timezone('Asia/Jayapura'),
            DateTimePicker::make('ends_at')->label('Selesai (WIT)')->timezone('Asia/Jayapura'),
            TextInput::make('location')->label('Lokasi')->maxLength(200),
            Textarea::make('description')->label('Keterangan')->maxLength(3000)->columnSpanFull(),
            TextInput::make('sort_order')->label('Urutan manual')->numeric()->minValue(0)->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('event.name')->label('Event')->searchable()->sortable(),
            TextColumn::make('starts_at')->label('Mulai (WIT)')->dateTime('d M Y H:i')->sortable(),
            TextColumn::make('title')->label('Kegiatan')->searchable()->wrap(),
            TextColumn::make('location')->label('Lokasi'),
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
        return ['index' => ManageEventAgenda::route('/')];
    }
}
