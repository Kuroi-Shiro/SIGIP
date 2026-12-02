<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntregaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cliente' => $this->cliente,
            'telefono_cliente' => $this->telefono_cliente,
            'destino' => $this->destino,
            'estado' => $this->estado,
            'fecha_entrega' => $this->fecha_entrega?->toISOString(),
            'observaciones' => $this->observaciones,

            'usuario' => $this->whenLoaded('usuario', function () {
                return [
                    'usuario_id' => $this->usuario->usuario_id,
                    'nombre' => $this->usuario->nombre,
                    'email' => $this->usuario->email,
                ];
            }),

            'productos' => ProductoEntregaResource::collection(
                $this->whenLoaded('productos')
            ),
        ];
    }
}