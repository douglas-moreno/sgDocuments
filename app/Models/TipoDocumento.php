<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class TipoDocumento extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'nome',
        'obrigatorio',
        'possui_validade',
        'dias_alerta',
        'aliases',
        'ativo',
    ];

    protected $casts = [
        'obrigatorio' => 'boolean',
        'possui_validade' => 'boolean',
        'ativo' => 'boolean',
        'aliases' => 'array',
    ];

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    public function getAliasesAttribute($value): array
    {
        return json_decode($value, true) ?? [];
    }

    public function setAliasesAttribute(array $value): void
    {
        $this->attributes['aliases'] = json_encode($value);
    }
}
