<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Scopes\VendedoraScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Documento extends Model
{
    use HasFactory;

    protected $fillable = [
        'cliente_id',
        'tipo_documento_id',
        'ano_referencia',
        'nome_arquivo',
        'caminho_arquivo',
        'data_emissao',
        'data_validade',
        'status',
        'metadata',
    ];

    protected $casts = [
        'data_emissao' => 'date',
        'data_validade' => 'date',
        'metadata' => 'array',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class);
    }

    // Scopes para status
    public function scopeValidos($query)
    {
        return $query->where('status', 'valido');
    }

    public function scopeVencidos($query)
    {
        return $query->where('status', 'vencido');
    }

    public function scopeAusentes($query)
    {
        return $query->where('status', 'ausente');
    }

    public function scopeAVencer($query)
    {
        return $query->where('status', 'a_vencer');
    }

    public function scopePorVencimento($query, int $dias = 30)
    {
        return $query->where('data_validade', '<=', now()->addDays($dias))
            ->where('data_validade', '>', now());
    }

    protected static function booted(): void
    {
        self::addGlobalScope(new VendedoraScope);
    }
}
