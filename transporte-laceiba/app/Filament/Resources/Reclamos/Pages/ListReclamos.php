<?php

namespace App\Filament\Resources\Reclamos\Pages;

use App\Filament\Resources\Reclamos\ReclamoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReclamos extends ListRecords
{
    protected static string $resource = ReclamoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Registrar reclamo'),
        ];
    }
}
