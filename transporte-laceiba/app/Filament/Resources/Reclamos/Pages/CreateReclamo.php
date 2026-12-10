<?php

namespace App\Filament\Resources\Reclamos\Pages;

use App\Filament\Resources\Reclamos\ReclamoResource;
use App\Models\Viaje;
use Filament\Resources\Pages\CreateRecord;

class CreateReclamo extends CreateRecord
{
    protected static string $resource = ReclamoResource::class;

    // Quien reclama es el pasajero del viaje
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['usuario_id'] = Viaje::findOrFail($data['viaje_id'])->pasajero_id;
        $data['estado'] = 'abierto';

        return $data;
    }
}
