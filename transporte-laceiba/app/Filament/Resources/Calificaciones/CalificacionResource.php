<?php

namespace App\Filament\Resources\Calificaciones;

use App\Filament\Resources\Calificaciones\Pages\ListCalificaciones;
use App\Filament\Resources\Calificaciones\Tables\CalificacionesTable;
use App\Models\Calificacion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

// Las calificaciones las ponen los usuarios desde la app, el administrador solo las consulta
class CalificacionResource extends Resource
{
    protected static ?string $model = Calificacion::class;

    protected static ?string $slug = 'calificaciones';

    protected static ?string $modelLabel = 'calificación';

    protected static ?string $pluralModelLabel = 'calificaciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return CalificacionesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCalificaciones::route('/'),
        ];
    }
}
