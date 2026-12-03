<?php

namespace App\Filament\Resources\Retiros;

use App\Filament\Resources\Retiros\Pages\CreateRetiro;
use App\Filament\Resources\Retiros\Pages\EditRetiro;
use App\Filament\Resources\Retiros\Pages\ListRetiros;
use App\Filament\Resources\Retiros\Schemas\RetiroForm;
use App\Filament\Resources\Retiros\Tables\RetirosTable;
use App\Models\Retiro;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RetiroResource extends Resource
{
    protected static ?string $model = Retiro::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return RetiroForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RetirosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRetiros::route('/'),
            'create' => CreateRetiro::route('/create'),
            'edit' => EditRetiro::route('/{record}/edit'),
        ];
    }
}
