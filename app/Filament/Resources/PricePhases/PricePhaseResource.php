<?php

namespace App\Filament\Resources\PricePhases;

use App\Filament\Resources\PricePhases\Pages\ManagePricePhases;
use App\Models\Event;
use App\Models\PricePhase;
use App\Models\TicketCategory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PricePhaseResource extends Resource
{
    protected static ?string $model = PricePhase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('event_id')
                    ->label('Event')
                    ->options(fn (): array => Event::query()
                        ->orderByDesc('event_at')
                        ->get()
                        ->mapWithKeys(fn (Event $event): array => [
                            $event->id => $event->name.' — '.$event->city.' — '.$event->event_at->locale('id')->translatedFormat('d M Y'),
                        ])
                        ->all())
                    ->searchable()
                    ->required()
                    ->dehydrated(false)
                    ->afterStateHydrated(function (Select $component, ?PricePhase $record): void {
                        if ($record) {
                            $component->state($record->category->event_id);
                        }
                    })
                    ->live()
                    ->afterStateUpdated(fn (Set $set): mixed => $set('category_id', null)),
                Select::make('category_id')
                    ->label('Kategori')
                    ->options(fn (Get $get): array => filled($get('event_id'))
                        ? TicketCategory::query()
                            ->where('event_id', $get('event_id'))
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (TicketCategory $category): array => [
                                $category->id => $category->name.' — BIB '.$category->bib_prefix,
                            ])
                            ->all()
                        : [])
                    ->placeholder(fn (Get $get): string => filled($get('event_id')) ? 'Pilih kategori' : 'Pilih event terlebih dahulu')
                    ->disabled(fn (Get $get): bool => blank($get('event_id')))
                    ->rules(fn (Get $get): array => filled($get('event_id'))
                        ? ['exists:ticket_categories,id,event_id,'.$get('event_id')]
                        : ['prohibited'])
                    ->searchable()
                    ->required(),
                Select::make('phase')->label('Fase harga')->options(['early_bird' => 'Early Bird', 'normal' => 'Normal'])->required()->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if ($state === 'normal') {
                            $set('starts_at', null);
                            $set('ends_at', null);
                            $set('phase_quota', null);
                        }
                    }),
                TextInput::make('price')->label('Harga tiket (Rp)')->numeric()->minValue(0)->required(),
                TextInput::make('service_fee')->label('Biaya layanan (Rp)')->numeric()->minValue(0)->required()->default(0)
                    ->helperText(function (Get $get): string {
                        $configuredEstimates = collect(config('pbrc.gateway_estimates', []))
                            ->filter(fn (array $estimate): bool => is_numeric($estimate['percent'] ?? null) && is_numeric($estimate['fixed'] ?? null));
                        if ($configuredEstimates->isEmpty()) {
                            return 'Tarif estimasi gateway belum dikonfigurasi. Isi hanya setelah PBRC menerima tarif tertulis dari Midtrans.';
                        }

                        $ticketPrice = (int) $get('price');
                        $largestEstimate = (int) ceil($configuredEstimates->max(fn (array $estimate): float => $ticketPrice * ((float) $estimate['percent'] / 100) + (float) $estimate['fixed']));
                        $serviceFee = (int) $get('service_fee');

                        return $serviceFee < $largestEstimate
                            ? 'Peringatan: Biaya Layanan di bawah estimasi biaya gateway tertinggi (Rp'.number_format($largestEstimate, 0, ',', '.').').'
                            : 'Biaya Layanan sama untuk semua metode. Estimasi biaya gateway tertinggi: Rp'.number_format($largestEstimate, 0, ',', '.').'.';
                    }),
                TextInput::make('phase_quota')->label('Kuota fase (kosong = tanpa batas)')->numeric()->minValue(1)->visible(fn (Get $get): bool => $get('phase') === 'early_bird'),
                DateTimePicker::make('starts_at')->label('Mulai (WIT)')->timezone('Asia/Jayapura')->visible(fn (Get $get): bool => $get('phase') === 'early_bird'),
                DateTimePicker::make('ends_at')->label('Berakhir (WIT)')->timezone('Asia/Jayapura')->visible(fn (Get $get): bool => $get('phase') === 'early_bird'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.event.name')->label('Event')->searchable(),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('phase')->badge(),
                TextColumn::make('price')->label('Harga')->money('IDR', divideBy: 1),
                TextColumn::make('service_fee')->label('Biaya layanan')->money('IDR', divideBy: 1),
                TextColumn::make('used_count')->label('Terpakai'),
                TextColumn::make('ends_at')->label('Berakhir (WIT)')->dateTime('d M Y H:i'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->disabled(fn (PricePhase $record) => $record->category->orders()->where('price_phase_id', $record->id)->exists()),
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
            'index' => ManagePricePhases::route('/'),
        ];
    }
}
