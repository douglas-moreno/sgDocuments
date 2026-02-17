<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

final class ClientePolicy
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
    public function view(User $user, Cliente $cliente): bool
    {
        // Admin pode ver tudo
        if ($user->isAdmin()) {
            return true;
        }

        // Vendedor só pode ver clientes da sua vendedora
        return $cliente->vendedora_id === $user->vendedora?->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Qualquer usuário autenticado pode criar clientes
        // A validação de vendedora_id será feita no formulário
        return $user !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Cliente $cliente): bool
    {
        // Admin pode atualizar qualquer cliente
        if ($user->isAdmin()) {
            return true;
        }

        // Vendedor só pode atualizar clientes da sua vendedora
        return $cliente->vendedora_id === $user->vendedora?->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Cliente $cliente): bool
    {
        // Admin pode deletar qualquer cliente
        if ($user->isAdmin()) {
            return true;
        }

        // Vendedor só pode deletar clientes da sua vendedora
        return $cliente->vendedora_id === $user->vendedora?->id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Cliente $cliente): bool
    {
        return false; // Não usamos soft deletes
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Cliente $cliente): bool
    {
        return false; // Não usamos soft deletes
    }
}
