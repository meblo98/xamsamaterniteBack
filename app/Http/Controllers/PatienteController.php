<?php

namespace App\Http\Controllers;

use DB;
use App\Models\User;
use Twilio\Rest\Client;
use App\Models\Patiente;
use App\Mail\PatienteRegistered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Arr;
use App\Services\PatientAccessService;
use App\Http\Requests\StorePatienteRequest;
use App\Http\Requests\UpdatePatienteRequest;

class PatienteController extends Controller
{

    public function index()
    {
        $user = Auth::user();
        $this->authorize('viewAny', Patiente::class);

        $patientes = app(PatientAccessService::class)
            ->accessiblePatients($user)
            ->with('user')
            ->get();

        return response()->json([
            'Liste_des_patientes' => $patientes,
        ]);
    }


// Méthode pour créer une patiente
public function store(StorePatienteRequest $request)
{
    $user = Auth::user();
    $this->authorize('create', Patiente::class);

    $sageFemmeId = $user->sageFemme->getKey();
    $badieneGoxId = $request->input('badien_gox_id');
    abort_unless(
        app(PatientAccessService::class)->canAssignBadiene(
            $user,
            $badieneGoxId === null ? null : (int) $badieneGoxId,
        ),
        403,
        'Cette badiène gox ne dépend pas de votre structure.',
    );

    $password = $this->generateRandomPassword();
    try {
        $patiente = \DB::transaction(function () use ($request, $password, $sageFemmeId) {
            // Création de l'utilisateur
            $user = User::create([
                'prenom' => $request->prenom,
                'nom' => $request->nom,
                'adresse' => $request->adresse,
                'email' => $request->email,
                'telephone' => $request->telephone,
                'password' => Hash::make($password),
            ]);

            // Assigner le rôle patiente via Spatie
            $user->assignRole('patiente');

            // Création de la patiente
            $patiente = Patiente::create([
                'user_id' => $user->id,
                'lieu_de_naissance' => $request->lieu_de_naissance,
                'date_de_naissance' => $request->date_de_naissance,
                'profession' => $request->profession,
                'sage_femme_id' => $sageFemmeId,
                'badien_gox_id' => $request->badien_gox_id,
            ]);

            // Envoi de l'email
            if ($user->email) {
                Mail::to($user->email)->send(new PatienteRegistered($user, $password));
            }
            // Envoyer le SMS avec le mot de passe
            // $this->sendSms($user->telephone, $password);

            return $patiente;
        });

        return response()->json([
            'message' => 'Patiente créée avec succès',
            'patiente' => $patiente,
            'mot de passe' => $password,
        ], 201);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Erreur lors de la création de la patiente',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    // Fonction pour générer un mot de passe aléatoire
    private function generateRandomPassword($length = 8)
    {
        return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
    }

    // Fonction pour envoyer un SMS via Twilio
    private function sendSms($telephone, $password)
    {
        $sid = env('TWILIO_SID');
        $token = env('TWILIO_TOKEN');
        $twilio = new Client($sid, $token);

        $message = "Votre compte a été créé. Mot de passe : $password";

        $twilio->messages->create(
            '+221' . $telephone, // Ajouter le code pays du Sénégal
            [
                'from' => env('TWILIO_PHONE_NUMBER'),
                'body' => $message,
            ]
        );
    }

    // Méthode pour afficher une patiente
    public function show($id)
    {
        $patiente = app(PatientAccessService::class)
            ->accessiblePatients(Auth::user())
            ->with('user')
            ->with('grossesses')
            ->findOrFail($id);
        $this->authorize('view', $patiente);

        return response()->json([
            'patiente' => $patiente,
        ]);
    }

    // Méthode pour mettre à jour une patiente
    public function update(UpdatePatienteRequest $request, $id)
    {
        $user = Auth::user();
        $access = app(PatientAccessService::class);
        $patiente = $access->accessiblePatients($user)->findOrFail($id);
        $this->authorize('update', $patiente);

        $validated = $request->validated();
        if (array_key_exists('badien_gox_id', $validated)) {
            abort_unless(
                $access->canAssignBadiene(
                    $user,
                    $validated['badien_gox_id'] === null
                        ? null
                        : (int) $validated['badien_gox_id'],
                ),
                403,
                'Cette badiène gox ne dépend pas de votre structure.',
            );
        }

        $patientUser = User::findOrFail($patiente->user_id);
        $patientUser->update(Arr::only($validated, [
            'prenom',
            'nom',
            'adresse',
            'email',
            'telephone',
        ]));

        $patiente->update(Arr::only($validated, [
            'lieu_de_naissance',
            'date_de_naissance',
            'badien_gox_id',
            'profession',
        ]));

        return response()->json([
            'message' => 'Patiente mise à jour avec succès',
            'patiente' => $patiente,
        ]);
    }

    // Méthode pour supprimer une patiente
    public function destroy($id)
    {
        $patiente = app(PatientAccessService::class)
            ->accessiblePatients(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $patiente);

        $patientUser = User::findOrFail($patiente->user_id);

        $patiente->delete();
        $patientUser->delete();

        return response()->json([
            'message' => 'Patiente supprimée avec succès',
        ]);
    }

    // Méthode pour archiver une patiente (ici, on ne fait que marquer comme inactive)
    public function archive($id)
    {
        $patiente = app(PatientAccessService::class)
            ->accessiblePatients(Auth::user())
            ->findOrFail($id);
        $this->authorize('archive', $patiente);

        $patiente->update(['archived' => true]);

        return response()->json([
            'message' => 'Patiente archivée avec succès',
        ]);
    }
    public function getPatientesByBadieneGox($badieneGoxId)
    {
        $user = Auth::user();
        abort_unless(
            app(PatientAccessService::class)->canViewBadieneGroup(
                $user,
                (int) $badieneGoxId,
            ),
            403,
            'Vous ne pouvez pas consulter les patientes de cette badiène gox.',
        );

        $patientes = Patiente::query()
            ->where('badien_gox_id', $badieneGoxId)
            ->with('user')
            ->get();

        return response()->json([
            'Liste_des_patientes' => $patientes,
        ]);
    }
}
