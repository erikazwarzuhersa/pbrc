<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(150),
                TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->maxLength(255),
                Select::make('role')->label('Peran')->options(['admin' => 'Admin', 'rpc_staff' => 'Petugas RPC'])->required(),
                TextInput::make('password')->label('Kata sandi sementara')->password()->revealable()->required(fn (string $operation) => $operation === 'create')->minLength(12)->dehydrated(fn (?string $state) => filled($state)),
                Hidden::make('email_verified_at')->default(now()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Peran')->badge(),
                TextColumn::make('last_login_at')->label('Login terakhir')->dateTime('d M Y H:i')->placeholder('Belum masuk'),
                TextColumn::make('disabled_at')->label('Status')->formatStateUsing(fn ($state) => $state ? 'Dinonaktifkan' : 'Aktif')->badge()->color(fn ($state) => $state ? 'danger' : 'success'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
