<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Vendedora extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'email',
        'codigo_externo',
        'telefone',
        'data_nascimento',
        'endereco',
        'ativo',
        'user_id',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'data_nascimento' => 'date',
    ];

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
