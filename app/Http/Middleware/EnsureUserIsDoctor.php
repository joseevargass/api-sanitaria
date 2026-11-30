<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureUserIsDoctor
{
    /**
     * Restrict access exclusively to authenticated users with the doctor role.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = $request->user();

            if (! $user instanceof User) {
                return ApiResponse::error(
                    'No autorizado. Debe autenticarse previamente.',
                    null,
                    401
                );
            }

            if (! $user->isDoctor()) {
                return ApiResponse::error(
                    'Acceso prohibido. Esta operación requiere rol de médico.',
                    null,
                    403
                );
            }
        } catch (Throwable) {
            return ApiResponse::error(
                'Error al verificar los permisos del usuario.',
                null,
                500
            );
        }

        return $next($request);
    }
}
