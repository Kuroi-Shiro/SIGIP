<?php

namespace App\Console\Commands;

use App\Mail\AlertaEntregasPendientesMail;
use App\Models\Entrega;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RevisarEntregasPendientes extends Command
{
    protected $signature = 'entregas:alertar-pendientes
                            {--dry-run : Mostrar el resultado sin enviar correos}';

    protected $description = 'Avisar a los administradores activos de entregas pendientes desde hace 30 días o más';

    public function handle(): int
    {
        // RF-42 usa la fecha en que se registró la entrega, no fecha_entrega.
        $fechaLimite = now()->subDays(30);

        $entregas = Entrega::query()
            ->with('usuario')
            ->where('estado', 'pendiente')
            ->where('created_at', '<=', $fechaLimite)
            ->orderBy('created_at')
            ->get();

        if ($entregas->isEmpty()) {
            $this->info('RF-42: no hay entregas pendientes con 30 días o más. No se envían correos.');

            return self::SUCCESS;
        }

        $administradores = Usuario::query()
            ->where('rol', 'Administrador')
            ->where('activo', true)
            ->get();

        if ($administradores->isEmpty()) {
            $this->warn('RF-42: se encontraron entregas atrasadas, pero no hay administradores activos para recibir el aviso.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info('SIMULACIÓN RF-42: no se enviará ningún correo.');
            $this->line('Entregas pendientes con 30 días o más: '.$entregas->count());
            $this->line('IDs de entregas: '.$entregas->pluck('id')->implode(', '));
            $this->line('Administradores destinatarios: '.$administradores->count());

            return self::SUCCESS;
        }

        $enviados = 0;
        $fallidos = 0;

        // Un solo correo-resumen por administrador, no uno por cada entrega.
        foreach ($administradores as $administrador) {
            try {
                Mail::to($administrador->email)
                    ->send(new AlertaEntregasPendientesMail($entregas));

                $enviados++;
            } catch (Throwable $error) {
                report($error);
                $this->error('No se pudo enviar el aviso al administrador '.$administrador->email.'.');
                $fallidos++;
            }
        }

        $this->info('RF-42: '.$entregas->count().' entrega(s) atrasada(s); '
            .$enviados.' correo(s) enviado(s); '.$fallidos.' error(es).');

        return $fallidos === 0 ? self::SUCCESS : self::FAILURE;
    }
}
