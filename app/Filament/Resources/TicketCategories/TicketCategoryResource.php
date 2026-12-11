<?php

namespace App\Filament\Resources\TicketCategories;

use App\Filament\Resources\TicketCategories\Pages\ManageTicketCategories;
use App\Models\TicketCategory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketCategoryResource extends Resource
{
    protected static ?string $model = TicketCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('event_id')->label('Event')->relationship('event', 'name')->searchable()->preload()->required(),
                Select::make('name')->label('Kategori jarak')->options(['5K' => '5K', '10K' => '10K', '21K' => '21K', '42K' => '42K'])->required(),
                TextInput::make('bib_prefix')->label('Prefiks BIB')->required()->alphaDash()->maxLength(10)
                    ->disabled(fn (?TicketCategory $record): bool => $record?->tickets()->exists() ?? false),
                TextInput::make('quota')->label('Kuota')->numeric()->minValue(fn (?TicketCategory $record) => $record ? $record->reserved_count + $record->sold_count : 1)->required(),
                TextInput::make('min_age')->label('Usia minimum')->numeric()->minValue(0)->maxValue(100)->required()->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event.name')->label('Event')->searchable()->sortable(),
                TextColumn::make('name')->label('Jarak')->badge(),
                TextColumn::make('bib_prefix')->label('Prefiks BIB'),
                TextColumn::make('quota')->label('Kuota'),
                TextColumn::make('reserved_count')->label('Ditahan'),
                TextColumn::make('sold_count')->label('Terjual'),
                TextColumn::make('min_age')->label('Usia minimum'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->disabled(fn (TicketCategory $record) => $record->orders()->exists()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->disabled(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTicketCategories::route('/'),
        ];
    }
}
