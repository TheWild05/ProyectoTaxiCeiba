<?php

namespace App\Filament\Resources\Viajes\Pages;

use App\Filament\Resources\Viajes\ViajeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditViaje extends EditRecord
{
    protected static string $resource = ViajeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
