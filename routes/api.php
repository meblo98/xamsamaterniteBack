<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EnfantController;
use App\Http\Controllers\VisiteController;
use App\Http\Controllers\ConseilController;
use App\Http\Controllers\CampagneController;
use App\Http\Controllers\PatienteController;
use App\Http\Controllers\BadienGoxController;
use App\Http\Controllers\GrossesseController;
use App\Http\Controllers\SageFemmeController;
use App\Http\Controllers\RendezVousController;
use App\Http\Controllers\ConsultatonController;
use App\Http\Controllers\VaccinationController;
use App\Http\Controllers\AccouchementController;
use App\Http\Controllers\StructureSanteController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AccountLifecycleController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Middleware\EnsureJwtVersionCurrent;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('invitations/accept', [AccountLifecycleController::class, 'acceptInvitation'])->middleware('throttle:5,1');
Route::post('password/forgot', [AccountLifecycleController::class, 'requestPasswordReset'])->middleware('throttle:5,1');
Route::post('password/reset', [AccountLifecycleController::class, 'resetPassword'])->middleware('throttle:5,1');

Route::middleware(['auth:api', EnsureJwtVersionCurrent::class])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('profil', [AuthController::class, 'update']);
    Route::get('user-profile', [AuthController::class, 'getUserProfile']);
    Route::get('users/{user}/photo', [ProfilePhotoController::class, 'show'])->name('users.photo');

    Route::post('ai/chat', [AiAssistantController::class, 'chat'])
        ->middleware('throttle:30,1');

    Route::resource('sages-femmes', SageFemmeController::class);
    Route::put('/sage-femmes/{id}/archive', [SageFemmeController::class, 'archive']);
    Route::post('/sage-femmes/{id}/invitation', [SageFemmeController::class, 'inviteAgain']);
    Route::delete('/account-invitations/{invitation}', [AccountLifecycleController::class, 'revokeInvitation']);

    Route::resource('patientes', PatienteController::class);
    Route::get('patientes-badiene/{badieneGoxId}', [PatienteController::class, 'getPatientesByBadieneGox']);
    Route::resource('grossesses', GrossesseController::class);

    Route::resource('consultations', ConsultatonController::class);
    Route::get('consultations/patient/{patientId}', [ConsultatonController::class, 'getConsultationsByPatient']);

    Route::resource('rv', RendezVousController::class);
    Route::get('/patients/{id}/rendezvous', [RendezVousController::class, 'getRendezvousByPatiente']);

    Route::resource('badiene-gox', BadienGoxController::class);

    Route::resource('campagnes', CampagneController::class);
    Route::post('campagnes/{id}', [CampagneController::class, 'modifier']);
    Route::get('campagnes/{id}/image', [CampagneController::class, 'image'])->name('campagnes.image');

    Route::resource('conseils', ConseilController::class);
    Route::get('conseils/{id}/patiente', [ConseilController::class, 'getConseilsForPatiente']);
    Route::get('conseils/{id}/image', [ConseilController::class, 'image'])->name('conseils.image');

    Route::resource('visites', VisiteController::class)->middleware('feature:community_visits');

    Route::resource('vaccinations', VaccinationController::class);
    Route::get('/vaccinations/enfant/{enfant_id}', [VaccinationController::class, 'vaccinationsByEnfant']);

    Route::get('/accouchements/patiente/{patiente_id}', [AccouchementController::class, 'getAccouchementsByPatiente']);
    Route::resource('accouchements', AccouchementController::class);

    Route::resource('enfants', EnfantController::class);
    Route::resource('structure', StructureSanteController::class);
});
