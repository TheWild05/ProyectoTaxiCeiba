<?php

namespace App\Filament\Resources\Viajes\Pages;

use App\Filament\Resources\Viajes\ViajeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListViajes extends ListRecords
{
    protected static string $resource = ViajeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
