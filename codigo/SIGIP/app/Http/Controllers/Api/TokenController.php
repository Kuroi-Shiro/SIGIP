<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CrearTokenRequest;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class TokenController extends Controller
{
    public function store(CrearTokenRequest $request): JsonResponse
    {
        $usuario = Usuario::query()
            ->where('email', $request->string('email')->toString())
            ->first();

        if (! $usuario || ! Hash::check(
            $request->string('password')->toString(),
            $usuario->password
        )) {
            return response()->json([
                'message' => 'Correo o contraseña incorrectos.',
                'errors' => (object) [],
            ], 401);
        }

        if (! $usuario->activo) {
            return response()->json([
                'message' => 'Su cuenta se encuentra deshabilitada.',
                'errors' => (object) [],
            ], 403);
        }

        if (! $usuario->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Debe verificar su correo electrónico antes de utilizar la API.',
                'errors' => (object) [],
            ], 403);
        }

        $token = $usuario->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Token creado correctamente.',
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }
}