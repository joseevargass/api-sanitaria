<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth.token')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::prefix('patient')->name('api.patient.')->group(function (): void {
        Route::get('/profile', [PatientController::class, 'profile'])->name('profile');
        Route::get('/history', [PatientController::class, 'history'])->name('history');
        Route::match(['put', 'patch'], '/biometrics', [PatientController::class, 'updateBiometrics'])->name('biometrics.update');
    });

    Route::middleware('role.doctor')->prefix('doctor')->name('api.doctor.')->group(function (): void {
        Route::get('/patients', [DoctorController::class, 'indexPatients'])->name('patients.index');
        Route::get('/patients/{patient}', [DoctorController::class, 'showPatient'])
            ->whereNumber('patient')
            ->name('patients.show');
        Route::post('/patients/{patient}/records', [DoctorController::class, 'storeMedicalRecord'])
            ->whereNumber('patient')
            ->name('patients.records.store');
        Route::match(['put', 'patch'], '/patients/{patient}/allergies', [DoctorController::class, 'updateAllergies'])
            ->whereNumber('patient')
            ->name('patients.allergies.update');
    });
});
