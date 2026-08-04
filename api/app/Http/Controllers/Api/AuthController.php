<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Fases por defecto con las que arranca todo tablero nuevo.
     */
    private const COLUMNAS_INICIALES = ['Por hacer', 'En progreso', 'Hecho'];

    /**
     * Da de alta la cuenta y devuelve un token de acceso listo para usar,
     * para que el cliente no tenga que encadenar registro + login.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create($request->validated());

            // Sin columnas el tablero no se puede dibujar, así que la cuenta
            // nace con sus tres fases; el usuario puede renombrarlas después.
            foreach (self::COLUMNAS_INICIALES as $orden => $nombre) {
                $user->columns()->create([
                    'nombre' => $nombre,
                    'orden' => $orden,
                ]);
            }

            return $user;
        });

        return response()->json([
            'usuario' => new UserResource($user),
            'token' => $user->createToken('api')->plainTextToken,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Una sola respuesta para "email inexistente" y "contraseña
        // incorrecta": distinguirlas permitiría enumerar cuentas registradas.
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json([
                'message' => 'Las credenciales no coinciden con nuestros registros.',
                'errors' => ['email' => ['Las credenciales no coinciden con nuestros registros.']],
            ], 422);
        }

        return response()->json([
            'usuario' => new UserResource($user),
            'token' => $user->createToken('api')->plainTextToken,
        ]);
    }

    /**
     * Revoca únicamente el token con el que llega la petición: cerrar sesión
     * en el navegador no debe tumbar las demás sesiones de la cuenta.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
