<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\MedicalRecordResource;
use App\Http\Resources\UserResource;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class DoctorController extends Controller
{
    /**
     * List all registered patients in the health system.
     */
    public function indexPatients(): JsonResponse
    {
        try {
            $patients = User::where('role', UserRole::Paciente)
                ->orderBy('id')
                ->get();

            return $this->successResponse(
                'Listado de pacientes obtenido correctamente.',
                UserResource::collection($patients)
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al obtener el listado de pacientes.',
                null,
                500
            );
        }
    }

    /**
     * Retrieve the full medical profile and clinical history of a specific patient.
     */
    public function showPatient(int $patient): JsonResponse
    {
        try {
            $patientModel = User::where('role', UserRole::Paciente)
                ->with([
                    'medicalRecords' => fn ($query) => $query
                        ->with('doctor')
                        ->orderByDesc('date')
                        ->orderByDesc('id'),
                ])
                ->find($patient);

            if ($patientModel === null) {
                return $this->errorResponse(
                    'Paciente no encontrado.',
                    null,
                    404
                );
            }

            return $this->successResponse(
                'Ficha médica e historial del paciente obtenidos correctamente.',
                new UserResource($patientModel)
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al consultar la ficha del paciente.',
                null,
                500
            );
        }
    }

    /**
     * Append a new entry to a patient's medical history.
     */
    public function storeMedicalRecord(Request $request, int $patient): JsonResponse
    {
        try {
            $patientModel = User::where('role', UserRole::Paciente)->find($patient);

            if ($patientModel === null) {
                return $this->errorResponse(
                    'Paciente no encontrado.',
                    null,
                    404
                );
            }

            $validated = $request->validate([
                'date' => ['sometimes', 'date', 'date_format:Y-m-d'],
                'diagnosis' => ['required', 'string', 'max:255'],
                'treatment' => ['required', 'string', 'max:5000'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ]);

            /** @var User $doctor */
            $doctor = $request->user();

            $record = MedicalRecord::create([
                'patient_id' => $patientModel->id,
                'doctor_id' => $doctor->id,
                'date' => $validated['date'] ?? now()->format('Y-m-d'),
                'diagnosis' => $validated['diagnosis'],
                'treatment' => $validated['treatment'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $record->load('doctor');

            return $this->successResponse(
                'Entrada añadida al historial médico correctamente.',
                new MedicalRecordResource($record),
                201
            );
        } catch (ValidationException $e) {
            return $this->errorResponse(
                'Error de validación al crear la entrada del historial médico.',
                ['errors' => $e->errors()],
                422
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al registrar la entrada en el historial médico.',
                null,
                500
            );
        }
    }

    /**
     * Modify a patient's recorded allergies.
     */
    public function updateAllergies(Request $request, int $patient): JsonResponse
    {
        try {
            $patientModel = User::where('role', UserRole::Paciente)->find($patient);

            if ($patientModel === null) {
                return $this->errorResponse(
                    'Paciente no encontrado.',
                    null,
                    404
                );
            }

            $validated = $request->validate([
                'allergies' => ['present', 'nullable', 'string', 'max:2000'],
            ]);

            $patientModel->update([
                'allergies' => $validated['allergies'],
            ]);

            return $this->successResponse(
                'Alergias del paciente actualizadas correctamente.',
                new UserResource($patientModel->fresh())
            );
        } catch (ValidationException $e) {
            return $this->errorResponse(
                'Error de validación al modificar las alergias del paciente.',
                ['errors' => $e->errors()],
                422
            );
        } catch (Throwable) {
            return $this->errorResponse(
                'Error al modificar las alergias del paciente.',
                null,
                500
            );
        }
    }
}
