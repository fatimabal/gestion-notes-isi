<?php

namespace App\Http\Controllers;

use App\Models\ChefDepartement;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\ParentEtudiant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
{
    $request->validate([
        'nom' => 'required|string',
        'prenom' => 'required|string',
        'email' => 'required|email|unique:users',
        'password' => 'required|confirmed|min:8',
        'role' => 'required|string',
    ]);

    $admin = auth('sanctum')->user();
    $actif = $admin && $admin->role === 'admin'
        ? $request->boolean('actif', true)   // admin : actif par défaut
        : false;                             // inscription publique : toujours inactif

    $user = User::create([
        'nom' => $request->nom,
        'prenom' => $request->prenom,
        'email' => $request->email,
        'password' => bcrypt($request->password),
        'role' => $request->role,
        'actif' => $actif,
    ]);

    if ($request->role === 'enseignant') {
            Enseignant::create([
                'user_id' => $user->id,
                'specialite' => $request->specialite ?? 'Non renseignée',
                'grade' => $request->grade ?? 'Non renseigné',
            ]);
        } elseif ($request->role === 'etudiant') {
            $prenom = strtoupper(substr($request->prenom, 0, 2));
            $nom = strtoupper(substr($request->nom, 0, 2));
            $date = $request->dateNaissance ?? '0000-00-00';
            $parts = explode('-', $date);
            $mois = isset($parts[1]) ? $parts[1] : '00';
            $jour = isset($parts[2]) ? $parts[2] : '00';
            $matricule = $prenom.$nom.$mois.$jour;

            $etudiant = Etudiant::create([
                'user_id' => $user->id,
                'matricule' => $matricule,
                'dateNaissance' => $request->dateNaissance ?? null,
                'lieuNaissance' => $request->lieuNaissance ?? null,
                'filiere' => $request->filiere ?? null,
                'sexe' => $request->sexe ?? null,
            ]);

            if ($request->classeId) {
                Inscription::create([
                    'etudiant_id'     => $etudiant->id,
                    'classe_id'       => $request->classeId,
                    'anneeAcademique' => '2025-2026',
                    'dateInscription' => now()->toDateString(),
                    'Groupe'          => 1,
                ]);
            }
        } elseif ($request->role === 'parent') {
            $parent = ParentEtudiant::create([
                'user_id' => $user->id,
                'telephone' => $request->telephone ?? null,
                'profession' => $request->profession ?? null,
                'adresse' => $request->adresse ?? null,
                'lienParents' => $request->lienParents ?? null,
            ]);
            if ($request->etudiantIds && is_array($request->etudiantIds)) {
                $etudiantsValides = [];
                foreach ($request->etudiantIds as $etudiantId) {
                    $dejaLie = \DB::table('etudiant_parent')
                        ->where('etudiant_id', $etudiantId)
                        ->exists();
                    if (! $dejaLie) {
                        $etudiantsValides[] = $etudiantId;
                    }
                }
                if (! empty($etudiantsValides)) {
                    $parent->etudiants()->attach($etudiantsValides);
                }
            }
        } elseif ($request->role === 'chef_departement') {
            ChefDepartement::create([
                'user_id' => $user->id,
                'specialite' => $request->specialite ?? 'Non renseignée',
                'grade' => $request->grade ?? 'Non renseigné',
                'mandat' => $request->mandat ?? null,
                'dateDebut' => $request->dateDebut ?? null,
                'dateFin' => $request->dateFin ?? null,
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Identifiants incorrects'], 401);
        }

        if (!$user->actif) {
            return response()->json(['message' => 'Votre compte est en attente d\'activation. Un administrateur activera votre compte prochainement.'], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'role' => $user->role,
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie',
        ], 200);
    }

    /**
     * Envoyer le lien de réinitialisation par mail
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json(['message' => 'Lien de réinitialisation envoyé par email.'], 200);
        }

        return response()->json(['message' => 'Aucun compte trouvé avec cet email.'], 404);
    }

    /**
     * Réinitialiser le mot de passe
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Mot de passe réinitialisé avec succès.'], 200);
        }

        return response()->json(['message' => 'Lien invalide ou expiré. Veuillez recommencer.'], 400);
    }
}