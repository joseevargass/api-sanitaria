<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    /**
     * Register a new user in the public health system.
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'string', 'min:6'],
                'role' => ['sometimes', Rule::enum(UserRole::class)],
                'weight' => ['nullable', 'numeric', 'min:0.5', 'max:500'],
                'height' => ['nullable', 'numeric', 'min:0.3', 'max:300'],
                'allergies' => ['nullable', 'string', 'max:2000'],
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'] ?? UserRole::Paciente->value,
                'weight' => $validated['weight'] ?? null,
                'height' => $validated['height'] ?? null,
                'allergies' => $validated['allergies'] ?? null,
            ]);

            return $this->successResponse(
                'Usuario registrado correctamente.',
                ['user' => new UserResource($user)],
                201
            );
        } catch (ValidationException $e) {
            return $this->errorResponse(
                'Error de validación en el registro.',
                ['errors' => $e->errors()],
                422
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'No se pudo completar el registro del usuario.',
                null,
                500
            );
        }
    }

    /**
     * Validate credentials and issue a unique stateless API token.
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
            ]);

            $user = User::where('email', $validated['email'])->first();

            if ($user === null || ! Hash::check($validated['password'], $user->password)) {
                return $this->errorResponse(
                    'Credenciales inválidas.',
                    null,
                    401
                );
            }

            do {
                $plainToken = bin2hex(random_bytes(32));
            } while (ApiToken::where('token', $plainToken)->exists());

            ApiToken::create([
                'user_id' => $user->id,
                'token' => $plainToken,
            ]);

            return $this->successResponse(
                'Inicio de sesión exitoso.',
                [
                    'token' => $plainToken,
                    'user' => new UserResource($user),
                ]
            );
        } catch (ValidationException $e) {
            return $this->errorResponse(
                'Error de validación en el inicio de sesión.',
                ['errors' => $e->errors()],
                422
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al procesar el inicio de sesión.',
                null,
                500
            );
        }
    }

    /**
     * Revoke the current API token.
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $currentToken = $request->attributes->get('current_api_token');

            if ($currentToken instanceof ApiToken) {
                $currentToken->delete();
            }

            return $this->successResponse(
                'Sesión cerrada y token revocado correctamente.',
                null
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al revocar el token de acceso.',
                null,
                500
            );
        }
    }
}
