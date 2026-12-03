<?php

namespace App\Filament\Resources\Retiros\Pages;

use App\Filament\Resources\Retiros\RetiroResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRetiros extends ListRecords
{
    protected static string $resource = RetiroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
