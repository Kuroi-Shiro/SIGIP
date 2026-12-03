<?php

namespace App\Console\Commands;

use App\Mail\AlertaEntregasPendientesMail;
use App\Models\Entrega;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class RevisarEntregasPendientes extends Command
{
    protected $signature = 'entregas:alertar-pendientes';

    protected $description = 'Envía una alerta al administrador por entregas pendientes con 30 días o más';

    public function handle(): int
    {
        $entregas = Entrega::query()
            ->where('estado', 'pendiente')
            ->where('created_at', '<=', now()->subDays(30))
            ->orderBy('created_at')
            ->get();

        if ($entregas->isEmpty()) {
            $this->info('No hay entregas pendientes con 30 días o más.');

            return self::SUCCESS;
        }

        $administradores = Usuario::query()
            ->where('rol', 'Administrador')
            ->where('activo', true)
            ->get();

        if ($administradores->isEmpty()) {
            $this->warn('No existen administradores activos para recibir la alerta.');

            return self::SUCCESS;
        }

        foreach ($administradores as $administrador) {
            Mail::to($administrador->email)
                ->send(new AlertaEntregasPendientesMail($entregas));
        }

        $this->info(
            'Alerta enviada por '.$entregas->count().' entrega(s) pendiente(s).'
        );

        return self::SUCCESS;
    }
}