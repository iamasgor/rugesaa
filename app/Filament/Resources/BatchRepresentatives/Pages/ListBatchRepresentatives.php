<?php

namespace App\Filament\Resources\BatchRepresentatives\Pages;

use App\Filament\Resources\BatchRepresentatives\BatchRepresentativeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBatchRepresentatives extends ListRecords
{
    protected static string $resource = BatchRepresentativeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
