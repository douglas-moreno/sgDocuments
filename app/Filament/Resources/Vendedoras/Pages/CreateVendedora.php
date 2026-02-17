<?php

declare(strict_types=1);

namespace App\Filament\Resources\Vendedoras\Pages;

use App\Filament\Resources\Vendedoras\VendedoraResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateVendedora extends CreateRecord
{
    protected static string $resource = VendedoraResource::class;
}
