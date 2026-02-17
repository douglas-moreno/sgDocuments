<?php

declare(strict_types=1);

namespace App\Filament\Resources\Vendedoras\Pages;

use App\Filament\Resources\Vendedoras\VendedoraResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListVendedoras extends ListRecords
{
    protected static string $resource = VendedoraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
