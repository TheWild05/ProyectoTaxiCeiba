<?php

namespace App\Filament\Resources\Viajes;

use App\Filament\Resources\Viajes\Pages\CreateViaje;
use App\Filament\Resources\Viajes\Pages\EditViaje;
use App\Filament\Resources\Viajes\Pages\ListViajes;
use App\Filament\Resources\Viajes\Schemas\ViajeForm;
use App\Filament\Resources\Viajes\Tables\ViajesTable;
use App\Models\Viaje;
use BackedEnum;
use Filament\Resources\Resource;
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
            'edit' => EditViaje::route('/{record}/edit'),
        ];
    }
}
