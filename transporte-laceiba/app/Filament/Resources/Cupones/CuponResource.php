<?php

namespace App\Filament\Resources\Cupones;

use App\Filament\Resources\Cupones\Pages\CreateCupon;
use App\Filament\Resources\Cupones\Pages\EditCupon;
use App\Filament\Resources\Cupones\Pages\ListCupones;
use App\Filament\Resources\Cupones\Schemas\CuponForm;
use App\Filament\Resources\Cupones\Tables\CuponesTable;
use App\Models\Cupon;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CuponResource extends Resource
{
    protected static ?string $model = Cupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $recordTitleAttribute = 'codigo';

    protected static ?string $modelLabel = 'cupón';

    protected static ?string $pluralModelLabel = 'cupones';

    public static function form(Schema $schema): Schema
    {
        return CuponForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CuponesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCupones::route('/'),
            'create' => CreateCupon::route('/create'),
            'edit' => EditCupon::route('/{record}/edit'),
        ];
    }
}
