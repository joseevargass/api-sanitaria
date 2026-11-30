<?php

namespace Database\Factories;

use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalRecord>
 */
class MedicalRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => User::factory()->patient(),
            'doctor_id' => User::factory()->doctor(),
            'date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'diagnosis' => fake()->randomElement([
                'Faringitis aguda estreptocócica',
                'Hipertensión arterial estadio 1',
                'Rinitis alérgica estacional',
                'Lumbalgia mecánica aguda',
                'Gastroenteritis vírica',
            ]),
            'treatment' => fake()->sentence(8),
            'notes' => fake()->optional()->sentence(10),
        ];
    }
}
