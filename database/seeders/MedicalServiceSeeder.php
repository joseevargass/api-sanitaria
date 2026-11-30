<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ApiToken;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MedicalServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $doctor = User::updateOrCreate(
            ['email' => 'medico@salud.es'],
            [
                'name' => 'Dra. Elena Martínez',
                'password' => Hash::make('password123'),
                'role' => UserRole::Medico,
                'weight' => null,
                'height' => null,
                'allergies' => null,
            ]
        );

        $patientOne = User::updateOrCreate(
            ['email' => 'paciente1@salud.es'],
            [
                'name' => 'Carlos García López',
                'password' => Hash::make('password123'),
                'role' => UserRole::Paciente,
                'weight' => 78.50,
                'height' => 176.00,
                'allergies' => 'Penicilina, polen de gramíneas',
            ]
        );

        $patientTwo = User::updateOrCreate(
            ['email' => 'paciente2@salud.es'],
            [
                'name' => 'Lucía Fernández Gómez',
                'password' => Hash::make('password123'),
                'role' => UserRole::Paciente,
                'weight' => 62.30,
                'height' => 165.00,
                'allergies' => 'Ibuprofeno, frutos secos',
            ]
        );

        $secondDoctor = User::updateOrCreate(
            ['email' => 'medico2@salud.es'],
            [
                'name' => 'Dr. Alejandro Ruiz',
                'password' => Hash::make('password123'),
                'role' => UserRole::Medico,
                'weight' => null,
                'height' => null,
                'allergies' => null,
            ]
        );

        ApiToken::updateOrCreate(
            ['token' => 'demo-doctor-token-elena-martinez-2026-salud-publica-api-token-01'],
            ['user_id' => $doctor->id]
        );

        ApiToken::updateOrCreate(
            ['token' => 'demo-patient-token-carlos-garcia-2026-salud-publica-api-token-01'],
            ['user_id' => $patientOne->id]
        );

        ApiToken::updateOrCreate(
            ['token' => 'demo-logout-token-lucia-fernandez-2026-salud-publica-api-token-01'],
            ['user_id' => $patientTwo->id]
        );

        if ($patientOne->medicalRecords()->doesntExist()) {
            MedicalRecord::create([
                'patient_id' => $patientOne->id,
                'doctor_id' => $doctor->id,
                'date' => '2026-09-15',
                'diagnosis' => 'Rinitis alérgica estacional',
                'treatment' => 'Loratadina 10 mg cada 24 horas durante 14 días y lavado nasal con suero fisiológico.',
                'notes' => 'Evitar exposición prolongada al aire libre en horas de alta concentración de polen.',
            ]);

            MedicalRecord::create([
                'patient_id' => $patientOne->id,
                'doctor_id' => $secondDoctor->id,
                'date' => '2026-11-10',
                'diagnosis' => 'Faringoamigdalitis aguda',
                'treatment' => 'Azitromicina 500 mg cada 24 horas durante 3 días (alternativa por alergia a penicilina) y paracetamol 1 g si fiebre.',
                'notes' => 'Revisión en 7 días si persiste odinofagia.',
            ]);
        }

        if ($patientTwo->medicalRecords()->doesntExist()) {
            MedicalRecord::create([
                'patient_id' => $patientTwo->id,
                'doctor_id' => $doctor->id,
                'date' => '2026-10-04',
                'diagnosis' => 'Cefalea tensional episódica',
                'treatment' => 'Paracetamol 650 mg cada 8 horas si dolor (evitar AINEs por alergia a ibuprofeno) e higiene postural.',
                'notes' => 'Control tensional normal (118/74 mmHg).',
            ]);

            MedicalRecord::create([
                'patient_id' => $patientTwo->id,
                'doctor_id' => $doctor->id,
                'date' => '2026-11-22',
                'diagnosis' => 'Anemia ferropénica leve',
                'treatment' => 'Sulfato ferroso 80 mg en ayunas cada 24 horas durante 3 meses junto con vitamina C.',
                'notes' => 'Solicitar analítica de control de ferritina y hemograma tras finalizar tratamiento.',
            ]);
        }
    }
}
