<?php

namespace App\Filament\Resources\DataRequests\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DataRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user.email')->label('Akun peserta')->disabled()->dehydrated(false),
                TextInput::make('request_type')->label('Jenis permintaan')->disabled()->dehydrated(false),
                Textarea::make('details')->label('Rincian permintaan')->disabled()->dehydrated(false)->columnSpanFull(),
                Select::make('status')->label('Status')->options([
                    'submitted' => 'Dikirim',
                    'in_progress' => 'Diproses',
                    'resolved' => 'Selesai',
                    'rejected' => 'Tidak dapat dipenuhi',
                ])->required(),
                Textarea::make('admin_response')->label('Catatan untuk peserta')->maxLength(2000)->columnSpanFull(),
            ]);
    }
}
