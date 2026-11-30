<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MedicalRecordResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class PatientController extends Controller
{
    /**
     * Retrieve the authenticated user's medical profile and clinical history.
     */
    public function profile(Request $request): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $request->user();

            $user->load([
                'medicalRecords' => fn ($query) => $query
                    ->with('doctor')
                    ->orderByDesc('date')
                    ->orderByDesc('id'),
            ]);

            return $this->successResponse(
                'Datos médicos e historial obtenidos correctamente.',
                new UserResource($user)
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al consultar los datos médicos del paciente.',
                null,
                500
            );
        }
    }

    /**
     * Retrieve only the authenticated user's clinical history entries.
     */
    public function history(Request $request): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $request->user();

            $records = $user->medicalRecords()
                ->with('doctor')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            return $this->successResponse(
                'Historial médico obtenido correctamente.',
                MedicalRecordResource::collection($records)
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al consultar el historial médico.',
                null,
                500
            );
        }
    }

    /**
     * Update the authenticated patient's weight and/or height.
     */
    public function updateBiometrics(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'weight' => ['nullable', 'required_without:height', 'numeric', 'min:0.5', 'max:500'],
                'height' => ['nullable', 'required_without:weight', 'numeric', 'min:0.3', 'max:300'],
            ]);

            /** @var User $user */
            $user = $request->user();

            $updates = array_filter(
                $validated,
                static fn (mixed $value): bool => $value !== null
            );

            $user->update($updates);

            return $this->successResponse(
                'Datos biométricos actualizados correctamente.',
                new UserResource($user->fresh())
            );
        } catch (ValidationException $e) {
            return $this->errorResponse(
                'Error de validación al actualizar los datos biométricos.',
                ['errors' => $e->errors()],
                422
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al actualizar los datos biométricos.',
                null,
                500
            );
        }
    }
}
