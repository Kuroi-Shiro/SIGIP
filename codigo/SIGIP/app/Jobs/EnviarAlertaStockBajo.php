<?php

namespace App\Jobs;

use App\Mail\AlertaStockBajoMail;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class EnviarAlertaStockBajo implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $productoId
    ) {
    }

    public function handle(): void
    {
        $producto = Producto::find($this->productoId);

        if (! $producto) {
            return;
        }

        // Se vuelve a comprobar el stock al ejecutar el Job.
        if ($producto->stock_actual > $producto->stock_minimo) {
            return;
        }

        $administradores = Usuario::query()
            ->where('rol', 'Administrador')
            ->where('activo', true)
            ->get();

        foreach ($administradores as $administrador) {
            Mail::to($administrador->email)
                ->send(new AlertaStockBajoMail($producto));
        }
    }
}