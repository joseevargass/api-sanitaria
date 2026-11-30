<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'weight', 'height', 'allergies'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Default attribute values for unsaved instances.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'paciente',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
        ];
    }

    /**
     * Determine whether the user has the doctor role.
     */
    public function isDoctor(): bool
    {
        return $this->role === UserRole::Medico;
    }

    /**
     * Determine whether the user has the patient role.
     */
    public function isPatient(): bool
    {
        return $this->role === UserRole::Paciente;
    }

    /**
     * API access tokens belonging to this user.
     *
     * @return HasMany<ApiToken, $this>
     */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /**
     * Medical history records where this user is the patient.
     *
     * @return HasMany<MedicalRecord, $this>
     */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'patient_id');
    }

    /**
     * Medical history records authored by this user as a doctor.
     *
     * @return HasMany<MedicalRecord, $this>
     */
    public function authoredMedicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'doctor_id');
    }
}
