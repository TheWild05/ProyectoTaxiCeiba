<?php

namespace App\Filament\Resources\Conductors\Pages;

use App\Filament\Resources\Conductors\ConductorResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditConductor extends EditRecord
{
    protected static string $resource = ConductorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($data['estado_aprobacion'] !== $this->record->estado_aprobacion) {
            $data['revisado_por'] = auth()->id();
            $data['revisado_en'] = now();

            if ($data['estado_aprobacion'] !== 'aprobado') {
                $data['disponible'] = false;
            }
        }

        return $data;
    }
}
