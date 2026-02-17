<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

final class VendedoraScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Se não há usuário autenticado, não aplicar scope
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();

        // Admin vê tudo (sem filtro)
        if ($user->isAdmin()) {
            return;
        }

        // Usuário com vendedora associada
        if ($vendedoraId = $user->vendedoraId()) {
            $this->applyVendedoraFilter($builder, $model, $vendedoraId);
        }
    }

    /**
     * Aplica filtro específico baseado no tipo de modelo
     *
     * @param  Builder<Model>  $builder
     */
    private function applyVendedoraFilter(Builder $builder, Model $model, int $vendedoraId): void
    {
        $modelClass = get_class($model);

        switch ($modelClass) {
            case \App\Models\Cliente::class:
                $builder->where('vendedora_id', $vendedoraId);
                break;

            case \App\Models\Documento::class:
                $builder->whereHas('cliente', function ($query) use ($vendedoraId) {
                    $query->where('vendedora_id', $vendedoraId);
                });
                break;
        }
    }
}
