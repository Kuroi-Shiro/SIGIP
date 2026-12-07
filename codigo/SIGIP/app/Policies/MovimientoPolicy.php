<?php

namespace App\Policies;

use App\Models\Movimiento;
use App\Models\Usuario;

class MovimientoPolicy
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

    public function view(Usuario $usuario, Movimiento $movimiento): bool
    {
        return $movimiento->usuario_id === $usuario->usuario_id;
    }

    public function update(Usuario $usuario, Movimiento $movimiento): bool
    {
        return $movimiento->usuario_id === $usuario->usuario_id;
    }

    public function cancelar(Usuario $usuario, Movimiento $movimiento): bool
    {
        return $movimiento->usuario_id === $usuario->usuario_id;
    }
}