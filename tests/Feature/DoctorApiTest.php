<?php

use App\Models\ApiToken;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('doctor role authorization', function (): void {
    test('returns 403 unified json when a patient accesses doctor endpoints', function (string $method, string $uri): void {
        $patient = User::factory()->patient()->create();
        $targetPatient = User::factory()->patient()->create();
        $patientToken = ApiToken::factory()->for($patient)->create();

        $resolvedUri = str_replace('{id}', (string) $targetPatient->id, $uri);

        $response = $this->withHeader('Authorization', 'Bearer '.$patientToken->token)
            ->json($method, $resolvedUri, [
                'diagnosis' => 'Intento',
                'treatment' => 'Intento',
                'allergies' => 'Intento',
            ]);

        $response->assertForbidden()
            ->assertExactJson([
                'success' => false,
                'message' => 'Acceso prohibido. Esta operación requiere rol de médico.',
                'data' => null,
            ]);
    })->with([
        'list patients' => ['GET', '/api/doctor/patients'],
        'show patient' => ['GET', '/api/doctor/patients/{id}'],
        'store medical record' => ['POST', '/api/doctor/patients/{id}/records'],
        'update allergies' => ['PATCH', '/api/doctor/patients/{id}/allergies'],
    ]);
});

describe('doctor patient management', function (): void {
    test('lists all patients for an authenticated doctor', function (): void {
        $doctor = User::factory()->doctor()->create();
        User::factory()->patient()->count(2)->create();
        $doctorToken = ApiToken::factory()->for($doctor)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->getJson('/api/doctor/patients');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    });

    test('returns full medical profile and clinical history of a patient', function (): void {
        $doctor = User::factory()->doctor()->create(['name' => 'Dr. Ruiz']);
        $patient = User::factory()->patient()->create([
            'name' => 'Lucía Fernández',
            'allergies' => 'Ibuprofeno',
        ]);
        MedicalRecord::factory()->for($patient, 'patient')->for($doctor, 'doctor')->create([
            'date' => '2026-10-12',
            'diagnosis' => 'Cefalea tensional',
            'treatment' => 'Paracetamol 650 mg',
        ]);
        $doctorToken = ApiToken::factory()->for($doctor)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->getJson('/api/doctor/patients/'.$patient->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $patient->id)
            ->assertJsonPath('data.name', 'Lucía Fernández')
            ->assertJsonPath('data.allergies', 'Ibuprofeno')
            ->assertJsonCount(1, 'data.medical_records')
            ->assertJsonPath('data.medical_records.0.diagnosis', 'Cefalea tensional');
    });

    test('returns 404 when doctor queries a non-existent user or another doctor as patient', function (): void {
        $doctor = User::factory()->doctor()->create();
        $anotherDoctor = User::factory()->doctor()->create();
        $doctorToken = ApiToken::factory()->for($doctor)->create();

        $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->getJson('/api/doctor/patients/99999')
            ->assertNotFound()
            ->assertExactJson([
                'success' => false,
                'message' => 'Paciente no encontrado.',
                'data' => null,
            ]);

        $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->getJson('/api/doctor/patients/'.$anotherDoctor->id)
            ->assertNotFound();
    });

    test('adds a new medical record entry linked to the patient and authenticated doctor', function (): void {
        $doctor = User::factory()->doctor()->create(['name' => 'Dra. Elena Martínez']);
        $patient = User::factory()->patient()->create();
        $doctorToken = ApiToken::factory()->for($doctor)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->postJson('/api/doctor/patients/'.$patient->id.'/records', [
                'date' => '2026-11-30',
                'diagnosis' => 'Bronquitis aguda',
                'treatment' => 'Hidratación abundante y salbutamol inhalado si broncoespasmo.',
                'notes' => 'Auscultación con sibilancias leves.',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.patient_id', $patient->id)
            ->assertJsonPath('data.doctor_id', $doctor->id)
            ->assertJsonPath('data.date', '2026-11-30')
            ->assertJsonPath('data.diagnosis', 'Bronquitis aguda')
            ->assertJsonPath('data.doctor.name', 'Dra. Elena Martínez');

        $this->assertDatabaseHas('medical_records', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Bronquitis aguda',
        ]);
    });

    test('returns 422 when creating a medical record without required fields', function (): void {
        $doctor = User::factory()->doctor()->create();
        $patient = User::factory()->patient()->create();
        $doctorToken = ApiToken::factory()->for($doctor)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->postJson('/api/doctor/patients/'.$patient->id.'/records', [
                'diagnosis' => '',
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'errors' => ['diagnosis', 'treatment'],
                ],
            ]);

        $this->assertDatabaseCount('medical_records', 0);
    });

    test('modifies patient allergies and persists the updated value', function (): void {
        $doctor = User::factory()->doctor()->create();
        $patient = User::factory()->patient()->create([
            'allergies' => 'Penicilina',
        ]);
        $doctorToken = ApiToken::factory()->for($doctor)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->patchJson('/api/doctor/patients/'.$patient->id.'/allergies', [
                'allergies' => 'Penicilina, amoxicilina y látex',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $patient->id)
            ->assertJsonPath('data.allergies', 'Penicilina, amoxicilina y látex');

        $this->assertDatabaseHas('users', [
            'id' => $patient->id,
            'allergies' => 'Penicilina, amoxicilina y látex',
        ]);
    });

    test('returns 422 when allergies key is missing in update request', function (): void {
        $doctor = User::factory()->doctor()->create();
        $patient = User::factory()->patient()->create(['allergies' => 'Polen']);
        $doctorToken = ApiToken::factory()->for($doctor)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$doctorToken->token)
            ->patchJson('/api/doctor/patients/'.$patient->id.'/allergies', []);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'errors' => ['allergies'],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $patient->id,
            'allergies' => 'Polen',
        ]);
    });
});
