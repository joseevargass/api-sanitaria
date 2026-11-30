<?php

use App\Models\ApiToken;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('patient profile and history', function (): void {
    test('returns authenticated patient medical data and ordered clinical history', function (): void {
        $doctor = User::factory()->doctor()->create(['name' => 'Dra. Elena Martínez']);
        $patient = User::factory()->patient()->create([
            'name' => 'Carlos García',
            'weight' => 78.50,
            'height' => 176.00,
            'allergies' => 'Penicilina',
        ]);
        $apiToken = ApiToken::factory()->for($patient)->create();

        MedicalRecord::factory()->for($patient, 'patient')->for($doctor, 'doctor')->create([
            'date' => '2026-05-10',
            'diagnosis' => 'Rinitis alérgica',
        ]);
        MedicalRecord::factory()->for($patient, 'patient')->for($doctor, 'doctor')->create([
            'date' => '2026-11-01',
            'diagnosis' => 'Faringitis aguda',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$apiToken->token)
            ->getJson('/api/patient/profile');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $patient->id)
            ->assertJsonPath('data.weight', 78.5)
            ->assertJsonPath('data.height', 176)
            ->assertJsonPath('data.allergies', 'Penicilina')
            ->assertJsonCount(2, 'data.medical_records')
            ->assertJsonPath('data.medical_records.0.diagnosis', 'Faringitis aguda')
            ->assertJsonPath('data.medical_records.0.doctor.name', 'Dra. Elena Martínez');
    });

    test('returns only the authenticated patient medical records on history endpoint', function (): void {
        $doctor = User::factory()->doctor()->create();
        $patient = User::factory()->patient()->create();
        $otherPatient = User::factory()->patient()->create();
        $apiToken = ApiToken::factory()->for($patient)->create();

        MedicalRecord::factory()->for($patient, 'patient')->for($doctor, 'doctor')->create([
            'diagnosis' => 'Diagnóstico propio',
        ]);
        MedicalRecord::factory()->for($otherPatient, 'patient')->for($doctor, 'doctor')->create([
            'diagnosis' => 'Diagnóstico ajeno',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$apiToken->token)
            ->getJson('/api/patient/history');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.diagnosis', 'Diagnóstico propio');
    });
});

describe('patient biometrics update', function (): void {
    test('updates weight while preserving height and allergies', function (): void {
        $patient = User::factory()->patient()->create([
            'weight' => 75.00,
            'height' => 175.00,
            'allergies' => 'Polen',
        ]);
        $apiToken = ApiToken::factory()->for($patient)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$apiToken->token)
            ->patchJson('/api/patient/biometrics', [
                'weight' => 79.40,
                'allergies' => 'Intento no permitido',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.weight', 79.4)
            ->assertJsonPath('data.height', 175)
            ->assertJsonPath('data.allergies', 'Polen');

        $this->assertDatabaseHas('users', [
            'id' => $patient->id,
            'weight' => 79.40,
            'height' => 175.00,
            'allergies' => 'Polen',
        ]);
    });

    test('returns 422 when neither weight nor height is sent', function (): void {
        $patient = User::factory()->patient()->create([
            'weight' => 70.00,
            'height' => 170.00,
        ]);
        $apiToken = ApiToken::factory()->for($patient)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$apiToken->token)
            ->patchJson('/api/patient/biometrics', []);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Error de validación al actualizar los datos biométricos.')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'errors' => ['weight', 'height'],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $patient->id,
            'weight' => 70.00,
            'height' => 170.00,
        ]);
    });
});
