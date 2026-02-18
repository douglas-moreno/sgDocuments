<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Scopes\VendedoraScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Cliente extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendedora_id',
        'nome',
        'codigo',
        'codigo_externo',
        'cnpj',
        'segmento',
        'categoria_cliente',
        'categoria_cliente2',
        'nome_reduzido',
        'observacoes',
        'endereco',
        'bairro',
        'cidade',
        'estado',
        'cep',
        'telefone',
        'email',
        'primeira_compra',
        'ultima_compra',
        'pasta_raiz',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'primeira_compra' => 'date',
        'ultima_compra' => 'date',
    ];

    public function vendedora(): BelongsTo
    {
        return $this->belongsTo(Vendedora::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    protected static function booted(): void
    {
        self::addGlobalScope(new VendedoraScope);
    }
}
