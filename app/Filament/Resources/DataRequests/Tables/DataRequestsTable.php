<?php

namespace App\Filament\Resources\DataRequests\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DataRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('No. permintaan')->sortable(),
                TextColumn::make('user.email')->label('Peserta')->searchable(),
                TextColumn::make('request_type')->label('Jenis')->formatStateUsing(fn (string $state) => match ($state) {
                    'access' => 'Akses',
                    'correction' => 'Koreksi',
                    'deletion' => 'Penghapusan',
                    default => $state,
                })->badge(),
                TextColumn::make('details')->label('Rincian')->limit(60)->tooltip(fn (TextColumn $column): ?string => $column->getState()),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Dikirim')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
