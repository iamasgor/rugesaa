<?php

namespace App\Filament\Resources\BatchRepresentatives\Pages;

use App\Filament\Resources\BatchRepresentatives\BatchRepresentativeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBatchRepresentative extends EditRecord
{
    protected static string $resource = BatchRepresentativeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
