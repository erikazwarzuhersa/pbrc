<?php

namespace App\Filament\Resources\DataRequests;

use App\Filament\Resources\DataRequests\Pages\EditDataRequest;
use App\Filament\Resources\DataRequests\Pages\ListDataRequests;
use App\Filament\Resources\DataRequests\Schemas\DataRequestForm;
use App\Filament\Resources\DataRequests\Tables\DataRequestsTable;
use App\Models\DataRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DataRequestResource extends Resource
{
    protected static ?string $model = DataRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Permintaan data';

    protected static string|UnitEnum|null $navigationGroup = 'Peserta';

    public static function form(Schema $schema): Schema
    {
        return DataRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DataRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDataRequests::route('/'),
            'edit' => EditDataRequest::route('/{record}/edit'),
        ];
    }
}
