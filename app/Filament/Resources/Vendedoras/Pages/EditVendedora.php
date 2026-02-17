<?php

declare(strict_types=1);

namespace App\Filament\Resources\Vendedoras\Pages;

use App\Filament\Resources\Vendedoras\VendedoraResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditVendedora extends EditRecord
{
    protected static string $resource = VendedoraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
