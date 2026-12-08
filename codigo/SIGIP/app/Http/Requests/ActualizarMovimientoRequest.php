<?php

namespace App\Http\Requests;

use App\Models\Movimiento;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarMovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $movimiento = $this->route('movimiento');

        $idOriginal = $movimiento instanceof Movimiento
            ? (int) $movimiento->producto_id
            : null;

        return [
            'producto_id' => [
                'required',
                'integer',

                Rule::exists('productos', 'id')->where(
                    function (Builder $consulta) use ($idOriginal): void {
                        $consulta->where(
                            function (Builder $opciones) use ($idOriginal): void {
                                $opciones->where('activo', true);

                                if ($idOriginal !== null) {
                                    $opciones->orWhere('id', $idOriginal);
                                }
                            }
                        );
                    }
                ),

                function (
                    string $atributo,
                    mixed $valor,
                    Closure $fallar
                ) use ($movimiento): void {
                    if (! $movimiento instanceof Movimiento) {
                        return;
                    }

                    if ((int) $valor !== (int) $movimiento->producto_id) {
                        return;
                    }

                    $productoOriginal = $movimiento->producto;

                    if (
                        $productoOriginal
                        && ! $productoOriginal->activo
                        && (
                            $this->input('tipo') !== $movimiento->tipo
                            || (int) $this->input('cantidad') !== (int) $movimiento->cantidad
                        )
                    ) {
                        $fallar(
                            'El producto original está archivado. Para conservarlo, no cambie el tipo ni la cantidad; puede modificar la fecha y las observaciones.'
                        );
                    }
                },
            ],

            'tipo' => [
                'required',
                'in:entrada,salida',
            ],

            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],

            'observaciones' => [
                'nullable',
                'string',
            ],

            'fecha_movimiento' => [
                'required',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'producto_id.required' => 'Debe seleccionar un producto.',
            'producto_id.integer' => 'El producto seleccionado no es válido.',
            'producto_id.exists' => 'El producto seleccionado no existe o se encuentra archivado.',

            'tipo.required' => 'El tipo de movimiento es obligatorio.',
            'tipo.in' => 'El tipo de movimiento debe ser entrada o salida.',

            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser mayor a cero.',

            'observaciones.string' => 'Las observaciones deben ser texto.',

            'fecha_movimiento.required' => 'La fecha del movimiento es obligatoria.',
            'fecha_movimiento.date' => 'La fecha del movimiento no es válida.',
        ];
    }
}
