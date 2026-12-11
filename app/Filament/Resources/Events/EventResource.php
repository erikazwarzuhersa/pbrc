<?php

namespace App\Filament\Resources\Events;

use App\Filament\Resources\Events\Pages\ManageEvents;
use App\Models\Event;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nama event')->required()->maxLength(200),
                TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(200),
                TextInput::make('city')->required()->maxLength(100),
                TextInput::make('province')->default('Papua')->required()->maxLength(100),
                DateTimePicker::make('event_at')->label('Tanggal dan waktu lomba (WIT)')->timezone('Asia/Jayapura')->required(),
                DateTimePicker::make('registration_opens_at')->label('Pendaftaran dibuka')->timezone('Asia/Jayapura'),
                DateTimePicker::make('registration_closes_at')->label('Pendaftaran ditutup')->timezone('Asia/Jayapura'),
                Select::make('status')->options(['draft' => 'Draft', 'published' => 'Published', 'closed' => 'Closed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'])->required()->default('draft'),
                TextInput::make('route_image')->label('URL gambar rute/sampul')->url()->maxLength(500),
                FileUpload::make('cover_image')->label('Unggah thumbnail event')->image()->disk('public')->directory('events/covers')->maxSize(5120),
                Textarea::make('description')->rows(5)->columnSpanFull(),
                Textarea::make('rpc_info')->label('Informasi rute dan RPC')->rows(5)->columnSpanFull(),
                Toggle::make('jersey_available')->label('Event menyediakan jersey'),
                Textarea::make('jersey_info')->label('Informasi jersey')->rows(2)->visible(fn (Get $get): bool => (bool) $get('jersey_available')),
                Toggle::make('medal_available')->label('Event menyediakan medali finisher'),
                Textarea::make('medal_info')->label('Syarat/informasi medali')->rows(2)->visible(fn (Get $get): bool => (bool) $get('medal_available')),
                Toggle::make('trophy_available')->label('Event menyediakan piala/podium'),
                Textarea::make('trophy_info')->label('Syarat/informasi piala')->rows(2)->visible(fn (Get $get): bool => (bool) $get('trophy_available')),
                Toggle::make('merchandise_available')->label('Event menyediakan merchandise tambahan'),
                Textarea::make('merchandise_info')->label('Informasi merchandise')->rows(2)->visible(fn (Get $get): bool => (bool) $get('merchandise_available')),
                Toggle::make('is_demo')->label('Konten contoh/pratinjau'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Event')->searchable()->sortable(),
                TextColumn::make('city')->label('Kota')->searchable()->sortable(),
                TextColumn::make('event_at')->label('Tanggal (WIT)')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('categories_count')->counts('categories')->label('Kategori'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'published' ? 'success' : ($state === 'cancelled' ? 'danger' : 'gray')),
                TextColumn::make('is_demo')->label('Contoh')->badge()->formatStateUsing(fn (bool $state) => $state ? 'Ya' : 'Tidak'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->disabled(fn (Event $record) => $record->orders()->exists()),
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
            'index' => ManageEvents::route('/'),
        ];
    }
}
