<?php

namespace App\Policies;

use App\Models\Entrega;
use App\Models\Usuario;

class EntregaPolicy
{
    public function before(Usuario $usuario, string $ability): bool|null
    {
        if (! $usuario->activo) {
            return false;
        }

        if ($usuario->rol === 'Administrador') {
            return true;
        }

        return null;
    }

    public function viewAny(Usuario $usuario): bool
    {
        return true;
    }

    public function view(Usuario $usuario, Entrega $entrega): bool
    {
        return $entrega->usuario_id === $usuario->usuario_id;
    }

    public function update(Usuario $usuario, Entrega $entrega): bool
    {
        return $entrega->usuario_id === $usuario->usuario_id;
    }

    public function delete(Usuario $usuario, Entrega $entrega): bool
    {
        return false;
    }
}