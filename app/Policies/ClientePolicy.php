<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    /**
     * Helper: true si es admin o super_admin (según config de Shield).
     */
    protected function adminish(User $user): bool
    {
        $super = config('filament-shield.super_admin.name', 'super_admin');
        return $user->hasAnyRole([$super, 'admin']);
    }

    /**
     * Listado: lo filtras en el Resource, así que aquí basta con true.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Ver un registro concreto: admin/super o dueño (user_id).
     */
    public function view(User $user, Cliente $cliente): bool
    {
        return $this->adminish($user) || $cliente->user_id === $user->id;
    }

    /**
     * Crear: permitido (el Resource ya controla permisos con Shield).
     * Si quieres limitar por permiso/rol, cambia este return a tu gusto.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Editar: admin/super o dueño.
     */
    public function update(User $user, Cliente $cliente): bool
    {
        return $this->view($user, $cliente);
    }

    /**
     * Borrar: admin/super o dueño.
     */
    public function delete(User $user, Cliente $cliente): bool
    {
        return $this->view($user, $cliente);
    }

    /**
     * Restaurar (si usas soft deletes): mismas reglas.
     */
    public function restore(User $user, Cliente $cliente): bool
    {
        return $this->view($user, $cliente);
    }

    /**
     * Borrado forzado: mismas reglas.
     */
    public function forceDelete(User $user, Cliente $cliente): bool
    {
        return $this->view($user, $cliente);
    }
}
