<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Documento;
use App\Models\User;

final class DocumentoPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Qualquer usuário autenticado pode visualizar a lista
        // O escopo global VendedoraScope já filtra os registros
        return $user !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Documento $documento): bool
    {
        // Admin pode ver tudo
        if ($user->isAdmin()) {
            return true;
        }

        // Vendedor só pode ver documentos dos clientes da sua vendedora
        return $documento->cliente && $documento->cliente->vendedora_id === $user->vendedora?->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Qualquer usuário autenticado pode criar documentos
        // A validação de cliente (e indiretamente vendedora) será feita no formulário
        return $user !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Documento $documento): bool
    {
        // Admin pode atualizar qualquer documento
        if ($user->isAdmin()) {
            return true;
        }

        // Vendedor só pode atualizar documentos dos clientes da sua vendedora
        return $documento->cliente && $documento->cliente->vendedora_id === $user->vendedora?->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Documento $documento): bool
    {
        // Admin pode deletar qualquer documento
        if ($user->isAdmin()) {
            return true;
        }

        // Vendedor só pode deletar documentos dos clientes da sua vendedora
        return $documento->cliente && $documento->cliente->vendedora_id === $user->vendedora?->id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Documento $documento): bool
    {
        return false; // Não usamos soft deletes
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Documento $documento): bool
    {
        return false; // Não usamos soft deletes
    }
}
