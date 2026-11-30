<?php

use App\Enums\UserRole;
use App\Models\ApiToken;
use App\Models\MedicalRecord;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('register', function (): void {
    test('registers a new patient with biometric data and returns 201 unified json', function (): void {
        $payload = [
            'name' => 'María Gómez',
            'email' => 'maria@salud.es',
            'password' => 'secret123',
            'weight' => 64.5,
            'height' => 168.0,
            'allergies' => 'Ácaros',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Usuario registrado correctamente.',
                'data' => [
                    'user' => [
                        'name' => 'María Gómez',
                        'email' => 'maria@salud.es',
                        'role' => 'paciente',
                        'weight' => 64.5,
                        'height' => 168,
                        'allergies' => 'Ácaros',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'maria@salud.es',
            'role' => 'paciente',
            'allergies' => 'Ácaros',
        ]);
    });

    test('returns 422 unified json when registration payload is empty or email already exists', function (): void {
        User::factory()->create(['email' => 'duplicado@salud.es']);

        $response = $this->postJson('/api/register', [
            'name' => '',
            'email' => 'duplicado@salud.es',
            'password' => '123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Error de validación en el registro.')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'errors' => ['name', 'email', 'password'],
                ],
            ]);

        expect(User::count())->toBe(1);
    });
});

describe('login and token authentication', function (): void {
    test('issues a unique api token on valid login and stores it in api_tokens', function (): void {
        $user = User::factory()->patient()->create([
            'email' => 'carlos@salud.es',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'carlos@salud.es',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Inicio de sesión exitoso.')
            ->assertJsonPath('data.user.id', $user->id);

        $token = $response->json('data.token');
        expect($token)->toBeString()->not->toBeEmpty();

        $this->assertDatabaseHas('api_tokens', [
            'user_id' => $user->id,
            'token' => $token,
        ]);
    });

    test('returns 401 when login credentials are invalid and creates no token', function (): void {
        User::factory()->create([
            'email' => 'carlos@salud.es',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'carlos@salud.es',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized()
            ->assertExactJson([
                'success' => false,
                'message' => 'Credenciales inválidas.',
                'data' => null,
            ]);

        $this->assertDatabaseCount('api_tokens', 0);
    });

    test('authenticates protected routes using bearer header, custom header, or query parameter', function (string $mode): void {
        $patient = User::factory()->patient()->create();
        $apiToken = ApiToken::factory()->for($patient)->create([
            'token' => 'valid-test-token-123456',
        ]);

        $response = match ($mode) {
            'bearer' => $this->withHeader('Authorization', 'Bearer '.$apiToken->token)->getJson('/api/patient/profile'),
            'custom_header' => $this->withHeader('X-API-Token', $apiToken->token)->getJson('/api/patient/profile'),
            'query_param' => $this->getJson('/api/patient/profile?token='.$apiToken->token),
        };

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $patient->id);
    })->with([
        'bearer header' => 'bearer',
        'X-API-Token header' => 'custom_header',
        'token query parameter' => 'query_param',
    ]);

    test('returns 401 when token is missing, unknown, or expired', function (?string $tokenState): void {
        $patient = User::factory()->patient()->create();

        if ($tokenState === 'expired') {
            ApiToken::factory()->for($patient)->expired()->create([
                'token' => 'expired-token-999',
            ]);
        }

        $headers = match ($tokenState) {
            null => [],
            'invalid' => ['Authorization' => 'Bearer nonexistent-token'],
            'expired' => ['Authorization' => 'Bearer expired-token-999'],
        };

        $response = $this->withHeaders($headers)->getJson('/api/patient/profile');

        $response->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null);
    })->with([
        'missing token' => null,
        'invalid token' => 'invalid',
        'expired token' => 'expired',
    ]);

    test('revokes the current token on logout so subsequent requests return 401', function (): void {
        $patient = User::factory()->patient()->create();
        $apiToken = ApiToken::factory()->for($patient)->create();

        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$apiToken->token)
            ->postJson('/api/logout');

        $logoutResponse->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Sesión cerrada y token revocado correctamente.',
                'data' => null,
            ]);

        $this->assertDatabaseMissing('api_tokens', ['id' => $apiToken->id]);

        $this->withHeader('Authorization', 'Bearer '.$apiToken->token)
            ->getJson('/api/patient/profile')
            ->assertUnauthorized();
    });
});

describe('database seeder', function (): void {
    test('seeds doctors, patients, biometric data, and medical history records', function (): void {
        $this->seed(DatabaseSeeder::class);

        $doctorsCount = User::where('role', UserRole::Medico)->count();
        $patientsCount = User::where('role', UserRole::Paciente)->count();
        $recordsCount = MedicalRecord::count();

        expect($doctorsCount)->toBeGreaterThanOrEqual(1);
        expect($patientsCount)->toBeGreaterThanOrEqual(2);
        expect($recordsCount)->toBeGreaterThanOrEqual(4);
    });
});
