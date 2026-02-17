<?php

declare(strict_types=1);

namespace App\Filament\Resources\TipoDocumentos\Pages;

use App\Filament\Resources\TipoDocumentos\TipoDocumentoResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateTipoDocumento extends CreateRecord
{
    protected static string $resource = TipoDocumentoResource::class;
}
