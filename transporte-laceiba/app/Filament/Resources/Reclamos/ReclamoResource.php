<?php

namespace App\Filament\Resources\Reclamos;

use App\Filament\Resources\Reclamos\Pages\CreateReclamo;
use App\Filament\Resources\Reclamos\Pages\ListReclamos;
use App\Filament\Resources\Reclamos\Schemas\ReclamoForm;
use App\Filament\Resources\Reclamos\Tables\ReclamosTable;
use App\Models\Reclamo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ReclamoResource extends Resource
{
    protected static ?string $model = Reclamo::class;

    protected static ?string $modelLabel = 'reclamo';

    protected static ?string $pluralModelLabel = 'reclamos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    // Cantidad de reclamos que todavia hay que atender
    public static function getNavigationBadge(): ?string
    {
        $pendientes = Reclamo::whereIn('estado', ['abierto', 'en_revision'])->count();

        return $pendientes > 0 ? (string) $pendientes : null;
    }

    public static function form(Schema $schema): Schema
    {
        return ReclamoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReclamosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReclamos::route('/'),
            'create' => CreateReclamo::route('/create'),
        ];
    }
}
