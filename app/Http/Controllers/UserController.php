<?php

namespace App\Http\Controllers;

use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\User;
use App\Notifications\CompteActiveNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // Lister tous les utilisateurs
    public function index()
    {
        $users = User::with([
            'enseignant',
            'etudiant.inscription.classe',
            'parentEtudiant.etudiants.user',
            'chefDepartement',
        ])->get();

        return response()->json($users, 200);
    }

    // Modifier un utilisateur
    public function update(Request $request, $id)
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'Utilisateur non trouvé'], 404);
        }
        $request->validate([
            'nom' => 'nullable|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'role' => 'nullable|string',
        ]);
        $user->update($request->only(['nom', 'prenom', 'role']));

        return response()->json($user, 200);
    }

    // Bloquer un utilisateur
    public function bloquer($id)
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'Utilisateur non trouvé'], 404);
        }
        $user->update(['bloque' => true]);

        return response()->json(['message' => 'Utilisateur bloqué avec succès'], 200);
    }

    // Réinitialiser le mot de passe
    public function reinitialiserMotDePasse($id)
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'Utilisateur non trouvé'], 404);
        }
        $nouveauMotDePasse = 'Password123!';
        $user->update(['password' => bcrypt($nouveauMotDePasse)]);

        return response()->json([
            'message' => 'Mot de passe réinitialisé',
            'nouveau_mot_de_passe' => $nouveauMotDePasse,
        ], 200);
    }

    // Supprimer un utilisateur
    public function destroy($id)
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'Utilisateur non trouvé'], 404);
        }

        DB::beginTransaction();
        try {
            if ($user->role === 'etudiant') {
                $etudiant = $user->etudiant;
                if ($etudiant) {
                    foreach ($etudiant->inscription ?? [] as $insc) {
                        $insc->delete();
                    }
                    $etudiant->delete();
                }
            } elseif ($user->role === 'enseignant') {
                $enseignant = $user->enseignant;
                if ($enseignant) {
                    $enseignant->matieres()->detach();
                    $enseignant->delete();
                }
            } elseif ($user->role === 'chef_departement') {
                $user->chefDepartement?->delete();
            } elseif ($user->role === 'scolarite') {
                DB::table('agent_service_examens')->where('user_id', $user->id)->delete();
            } elseif ($user->role === 'comptable') {
                DB::table('comptables')->where('user_id', $user->id)->delete();
            } elseif ($user->role === 'parent') {
                $user->parentEtudiant?->etudiants()->detach();
                $user->parentEtudiant?->delete();
            }

            $user->tokens()->delete();
            $user->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erreur lors de la suppression : ' . $e->getMessage()], 500);
        }

        return response()->json(['message' => 'Utilisateur supprimé avec succès'], 200);
    }

    public function indexEtudiants()
    {
        $etudiants = User::where('role', 'etudiant')->get();

        return response()->json($etudiants, 200);
    }

    // Voir son profil
    public function profile(Request $request)
    {
        $user = $request->user();
        $etudiant = null;
        $inscription = null;

        if ($user->role === 'etudiant') {
            $etudiant = Etudiant::where('user_id', $user->id)->first();
            if ($etudiant) {
                $inscription = Inscription::where('etudiant_id', $etudiant->id)
                    ->with('classe')
                    ->latest()
                    ->first();
            }
        }

        $enseignant = null;
        if ($user->role === 'enseignant') {
            $enseignant = $user->enseignant;
        }

        $parent = null;
        if ($user->role === 'parent') {
            $parent = $user->parentEtudiant;
        }

        $chef = null;
        if ($user->role === 'chef_departement') {
            $chef = $user->chefDepartement;
        }

        return response()->json([
            'id'      => $user->id,
            'nom'     => $user->nom,
            'prenom'  => $user->prenom,
            'email'     => $user->email,
            'telephone' => $user->telephone,
            'role'      => $user->role,
            'etudiant' => $etudiant ? [
                'matricule'     => $etudiant->matricule ?? $this->genererMatricule($user, $etudiant),
                'dateNaissance' => $etudiant->dateNaissance,
                'lieuNaissance' => $etudiant->lieuNaissance,
                'sexe'          => $etudiant->sexe,
                'telephone'     => $etudiant->telephone,
                'filiere'       => $etudiant->filiere,
                'classe'        => $inscription?->classe?->nomClasse ?? '—',
            ] : null,
            'enseignant' => $enseignant ? [
                'specialite' => $enseignant->specialite,
                'grade'      => $enseignant->grade,
            ] : null,
            'parent_etudiant' => $parent ? [
                'profession' => $parent->profession,
                'adresse'    => $parent->adresse,
                'lienParents'=> $parent->lienParents,
            ] : null,
            'chefDepartement' => $chef ? [
                'departement'   => $chef->departement?->nom,
                'mandat'      => $chef->mandat,
                'dateDebut'   => $chef->dateDebut,
                'dateFin'     => $chef->dateFin,
                'specialite'  => $chef->specialite,
                'grade'       => $chef->grade,
                'departement_id' => $chef->departement_id,
                'departement' => $chef->departement?->nom,
            ] : null,
        ], 200);
    }

    // Modifier son profil (nom, prénom, email, mot de passe)
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'nom'              => 'nullable|string|max:255',
            'prenom'           => 'nullable|string|max:255',
            'email'            => 'nullable|email|unique:users,email,' . $user->id,
            'current_password' => 'nullable|string',
            'password'         => 'nullable|string|min:8|confirmed',
        ]);

        // Pas de verification du mot de passe actuel - utilisateur authentifie

        $data = $request->only(['nom', 'prenom', 'email', 'telephone']);
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if ($user->role === 'enseignant' && $user->enseignant) {
            $user->enseignant->update($request->only(['specialite', 'grade']));
        }

        if ($user->role === 'etudiant' && $user->etudiant) {
            $user->etudiant->update($request->only(['dateNaissance', 'lieuNaissance', 'sexe', 'telephone']));
        }

        if ($user->role === 'parent' && $user->parentEtudiant) {
            $user->parentEtudiant->update($request->only(['profession', 'adresse', 'lienParents']));
        }

        if ($user->role === 'chef_departement' && $user->chefDepartement) {
            $user->chefDepartement->update($request->only(['mandat', 'dateDebut', 'dateFin', 'specialite', 'grade']));
        }

        return response()->json([
            'message' => 'Profil mis a jour avec succes.',
            'user'    => array_merge($user->fresh()->toArray(), [
                'enseignant' => $user->enseignant ? [
                    'specialite' => $user->enseignant->fresh()->specialite,
                    'grade'      => $user->enseignant->fresh()->grade,
                ] : null,
                'parent_etudiant' => $user->parentEtudiant ? [
                    'profession' => $user->parentEtudiant->fresh()->profession,
                    'adresse'    => $user->parentEtudiant->fresh()->adresse,
                    'lienParents'=> $user->parentEtudiant->fresh()->lienParents,
                ] : null,
            ]),
        ], 200);
    }

    private function genererMatricule($user, $etudiant): string
    {
        $classe = Inscription::where('etudiant_id', $etudiant->id)
            ->with('classe')
            ->latest()
            ->first()?->classe?->nomClasse ?? 'CLS';

        $moisNaissance = $etudiant->dateNaissance
            ? Carbon::parse($etudiant->dateNaissance)->format('m')
            : '00';

        $initiales = strtoupper(
            substr($user->prenom ?? 'X', 0, 1).
            substr($user->nom ?? 'X', 0, 1)
        );

        $matricule = strtoupper($classe).'-'.$moisNaissance.'-'.$initiales;
        $etudiant->update(['matricule' => $matricule]);

        return $matricule;
    }

    public function indexEnseignants()
    {
        $enseignants = User::with('enseignant')
            ->where('role', 'enseignant')
            ->get();

        return response()->json($enseignants);
    }

    // Activer / désactiver un compte + envoi mail si activation
    public function toggleActif($id)
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'Utilisateur non trouvé'], 404);
        }

        $etaitInactif = !$user->actif;
        $user->update(['actif' => !$user->actif]);

        // Envoyer un mail uniquement quand on ACTIVE le compte
        if ($etaitInactif && $user->actif) {
            $user->notify(new CompteActiveNotification());
        }

        return response()->json([
            'message' => $user->actif ? 'Compte activé' : 'Compte désactivé',
            'actif'   => $user->actif,
        ], 200);
    }

    // Lister les étudiants importés sans compte utilisateur
    public function etudiantsSansCompte()
    {
        $etudiants = Etudiant::whereNull('user_id')
            ->select('id', 'prenom', 'nom', 'email', 'matricule')
            ->orderBy('nom')
            ->get();

        return response()->json($etudiants);
    }

    // L'admin crée un compte pour un étudiant importé (mdp: "password", actif immédiatement)
    public function creerCompteEtudiant($id)
    {
        $etudiant = Etudiant::findOrFail($id);

        if ($etudiant->user_id) {
            return response()->json(['message' => 'Cet étudiant a déjà un compte.'], 422);
        }

        if (User::where('email', $etudiant->email)->exists()) {
            return response()->json(['message' => 'Un compte avec cet email existe déjà.'], 422);
        }

        $user = User::create([
            'prenom'   => $etudiant->prenom,
            'nom'      => $etudiant->nom,
            'email'    => $etudiant->email,
            'password' => Hash::make('password'),
            'role'     => 'etudiant',
            'actif'    => true,
        ]);

        $etudiant->update(['user_id' => $user->id]);

        return response()->json([
            'message' => 'Compte créé avec succès. Mot de passe par défaut : password.',
            'user'    => $user,
        ], 201);
    }
}



