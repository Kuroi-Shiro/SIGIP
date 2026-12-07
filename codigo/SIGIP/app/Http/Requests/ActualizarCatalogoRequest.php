<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarCatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'Administrador';
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException(
            'No cuenta con permisos para modificar el catálogo.'
        );
    }

    public function rules(): array
    {
        return [
            'visibles' => ['nullable', 'array'],
            'visibles.*' => [
                'integer',
                'distinct',
                Rule::exists('productos', 'id')->where('activo', true),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'visibles.array' => 'La selección de productos no es válida.',
            'visibles.*.exists' => 'Uno de los productos seleccionados no existe o está archivado.',
            'visibles.*.integer' => 'La selección de productos no es válida.',
            'visibles.*.distinct' => 'La selección contiene productos repetidos.',
        ];
    }
}
