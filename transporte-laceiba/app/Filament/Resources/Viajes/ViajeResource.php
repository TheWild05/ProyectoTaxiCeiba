<?php

namespace App\Filament\Resources\Viajes;

use App\Filament\Resources\Viajes\Pages\CreateViaje;
use App\Filament\Resources\Viajes\Pages\EditViaje;
use App\Filament\Resources\Viajes\Pages\ListViajes;
use App\Filament\Resources\Viajes\Pages\ViewViaje;
use App\Filament\Resources\Viajes\Schemas\ViajeForm;
use App\Filament\Resources\Viajes\Tables\ViajesTable;
use App\Models\Viaje;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ViajeResource extends Resource
{
    protected static ?string $model = Viaje::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ViajeForm::configure($schema);
    }

    // Los viajes no se editan, el administrador solo los consulta
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del viaje')
                ->columns(2)
                ->schema([
                    TextEntry::make('id')
                        ->label('Viaje')
                        ->prefix('#'),
                    TextEntry::make('estado')
                        ->badge(),
                    TextEntry::make('pasajero.nombre')
                        ->label('Pasajero'),
                    TextEntry::make('conductor.usuario.nombre')
                        ->label('Conductor')
                        ->placeholder('-'),
                    TextEntry::make('origen_texto')
                        ->label('Origen'),
                    TextEntry::make('destino_texto')
                        ->label('Destino'),
                    TextEntry::make('distancia_km')
                        ->label('Distancia')
                        ->suffix(' km'),
                    TextEntry::make('cancelado_por')
                        ->label('Cancelado por')
                        ->placeholder('-'),
                ]),
            Section::make('Montos')
                ->columns(2)
                ->schema([
                    TextEntry::make('precio')
                        ->prefix('L ')
                        ->numeric(2),
                    TextEntry::make('descuento')
                        ->prefix('L ')
                        ->numeric(2),
                    TextEntry::make('comision_plataforma')
                        ->label('Comisión')
                        ->prefix('L ')
                        ->numeric(2)
                        ->placeholder('-'),
                    TextEntry::make('ganancia_conductor')
                        ->label('Ganancia del conductor')
                        ->prefix('L ')
                        ->numeric(2)
                        ->placeholder('-'),
                ]),
            Section::make('Fechas')
                ->columns(2)
                ->schema([
                    TextEntry::make('created_at')
                        ->label('Solicitado')
                        ->dateTime('d/m/Y H:i', 'America/Tegucigalpa'),
                    TextEntry::make('aceptado_en')
                        ->label('Aceptado')
                        ->dateTime('d/m/Y H:i', 'America/Tegucigalpa')
                        ->placeholder('-'),
                    TextEntry::make('iniciado_en')
                        ->label('Iniciado')
                        ->dateTime('d/m/Y H:i', 'America/Tegucigalpa')
                        ->placeholder('-'),
                    TextEntry::make('finalizado_en')
                        ->label('Finalizado')
                        ->dateTime('d/m/Y H:i', 'America/Tegucigalpa')
                        ->placeholder('-'),
                    TextEntry::make('cancelado_en')
                        ->label('Cancelado')
                        ->dateTime('d/m/Y H:i', 'America/Tegucigalpa')
                        ->placeholder('-'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ViajesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListViajes::route('/'),
            'create' => CreateViaje::route('/create'),
            'view' => ViewViaje::route('/{record}'),
            'edit' => EditViaje::route('/{record}/edit'),
        ];
    }
}
