<?php

namespace App\Filament\Resources\EventFaqs;

use App\Filament\Resources\EventFaqs\Pages\ManageEventFaqs;
use App\Models\EventFaq;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EventFaqResource extends Resource
{
    protected static ?string $model = EventFaq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $navigationLabel = 'FAQ event';

    protected static string|UnitEnum|null $navigationGroup = 'Event';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_id')->label('Event')->relationship('event', 'name')->searchable()->preload()->required(),
            TextInput::make('question')->label('Pertanyaan')->required()->maxLength(255),
            Textarea::make('answer')->label('Jawaban')->required()->maxLength(10000)->columnSpanFull(),
            TextInput::make('sort_order')->label('Urutan tampil')->numeric()->minValue(0)->required()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('event.name')->label('Event')->searchable()->sortable(),
            TextColumn::make('question')->label('Pertanyaan')->searchable()->wrap(),
            TextColumn::make('sort_order')->label('Urutan')->sortable(),
            TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i')->sortable(),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ])->toolbarActions([
            BulkActionGroup::make([DeleteBulkAction::make()]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEventFaqs::route('/')];
    }
}
