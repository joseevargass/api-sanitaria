<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Paciente,
            'weight' => fake()->randomFloat(2, 50, 110),
            'height' => fake()->randomFloat(2, 150, 195),
            'allergies' => fake()->optional()->randomElement([
                'Penicilina',
                'Polen y ácaros',
                'Ibuprofeno',
                'Lactosa',
                'Ninguna conocida',
            ]),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is a doctor.
     */
    public function doctor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Medico,
            'weight' => null,
            'height' => null,
            'allergies' => null,
        ]);
    }

    /**
     * Indicate that the user is a patient.
     */
    public function patient(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Paciente,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
