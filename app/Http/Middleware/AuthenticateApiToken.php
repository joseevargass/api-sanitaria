<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\ApiToken;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticateApiToken
{
    /**
     * Handle an incoming request by validating the API token from headers or parameters.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $plainToken = $this->extractTokenFromRequest($request);

            if ($plainToken === null || $plainToken === '') {
                return ApiResponse::error(
                    'No autorizado. Debe proporcionar un token de acceso válido.',
                    null,
                    401
                );
            }

            $apiToken = ApiToken::with('user')
                ->where('token', $plainToken)
                ->first();

            if ($apiToken === null || $apiToken->isExpired() || ! $apiToken->user instanceof User) {
                return ApiResponse::error(
                    'No autorizado. El token proporcionado no es válido o ha expirado.',
                    null,
                    401
                );
            }

            $apiToken->forceFill([
                'last_used_at' => now(),
            ])->save();

            $user = $apiToken->user;
            $request->setUserResolver(static fn (): User => $user);
            $request->attributes->set('current_api_token', $apiToken);
        } catch (Throwable) {
            return ApiResponse::error(
                'Error al verificar el token de autenticación.',
                null,
                500
            );
        }

        return $next($request);
    }

    /**
     * Extract the token from Authorization/X-API-Token headers or query/body parameters.
     */
    private function extractTokenFromRequest(Request $request): ?string
    {
        $bearerToken = $request->bearerToken();

        if (is_string($bearerToken) && trim($bearerToken) !== '') {
            return trim($bearerToken);
        }

        $customHeaderToken = $request->header('X-API-Token');

        if (is_string($customHeaderToken) && trim($customHeaderToken) !== '') {
            return trim($customHeaderToken);
        }

        $rawAuthorizationHeader = $request->header('Authorization');

        if (is_string($rawAuthorizationHeader) && trim($rawAuthorizationHeader) !== '') {
            $trimmedHeader = trim($rawAuthorizationHeader);

            if (! str_starts_with(strtolower($trimmedHeader), 'bearer')) {
                return $trimmedHeader;
            }
        }

        $parameterToken = $request->input('token') ?? $request->input('api_token');

        if (is_string($parameterToken) && trim($parameterToken) !== '') {
            return trim($parameterToken);
        }

        return null;
    }
}
