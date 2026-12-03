<?php

namespace App\Filament\Resources\Retiros\Pages;

use App\Filament\Resources\Retiros\RetiroResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRetiro extends EditRecord
{
    protected static string $resource = RetiroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
