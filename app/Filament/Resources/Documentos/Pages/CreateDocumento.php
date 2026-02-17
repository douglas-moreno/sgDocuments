<?php

declare(strict_types=1);

namespace App\Filament\Resources\Documentos\Pages;

use App\Filament\Resources\Documentos\DocumentoResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateDocumento extends CreateRecord
{
    protected static string $resource = DocumentoResource::class;
}
