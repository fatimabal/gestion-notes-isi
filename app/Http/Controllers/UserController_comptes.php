<?php
// Méthodes à ajouter dans UserController.php
// (Ces méthodes s'ajoutent aux méthodes existantes)

    /**
     * Lister les étudiants importés sans compte utilisateur
     * GET /api/etudiants-sans-compte
     */
    public function etudiantsSansCompte()
    {
        $etudiants = \App\Models\Etudiant::whereNull('user_id')
            ->select('id', 'prenom', 'nom', 'email', 'matricule')
            ->orderBy('nom')
            ->get();

        return response()->json($etudiants);
    }

    /**
     * L'admin crée un compte pour un étudiant importé
     * Mot de passe par défaut : "password", compte actif immédiatement
     * POST /api/etudiants/{id}/creer-compte
     */
    public function creerCompteEtudiant($id)
    {
        $etudiant = \App\Models\Etudiant::findOrFail($id);

        if ($etudiant->user_id) {
            return response()->json(['message' => 'Cet étudiant a déjà un compte.'], 422);
        }

        if (!\App\Models\User::where('email', $etudiant->email)->exists() === false) {
            return response()->json(['message' => 'Un compte avec cet email existe déjà.'], 422);
        }

        $user = \App\Models\User::create([
            'prenom'   => $etudiant->prenom,
            'nom'      => $etudiant->nom,
            'email'    => $etudiant->email,
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role'     => 'etudiant',
            'actif'    => true, // Actif directement car créé par l'admin
        ]);

        // Lier l'étudiant à son compte
        $etudiant->update(['user_id' => $user->id]);

        return response()->json([
            'message' => 'Compte créé avec succès. Mot de passe par défaut : password.',
            'user'    => $user,
        ], 201);
    }

    /**
     * Activer ou désactiver un compte utilisateur
     * PATCH /api/users/{id}/toggle-actif
     */
    public function toggleActif($id)
    {
        $user = \App\Models\User::findOrFail($id);
        $etaitInactif = !$user->actif;

        $user->update(['actif' => !$user->actif]);

        // Envoyer un mail uniquement quand on ACTIVE le compte
        if ($etaitInactif && $user->actif) {
            $user->notify(new \App\Notifications\CompteActiveNotification());
        }

        return response()->json([
            'message' => $user->actif ? 'Compte activé.' : 'Compte désactivé.',
            'actif'   => $user->actif,
        ]);
    }

    /**
     * Modifier son profil (depuis espace personnel)
     * PUT /api/profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $rules = [
            'prenom' => 'sometimes|string|max:255',
            'nom'    => 'sometimes|string|max:255',
            'email'  => 'sometimes|email|unique:users,email,' . $user->id,
        ];

        // Changement de mot de passe
        if ($request->filled('password')) {
            $rules['password']              = 'string|min:8|confirmed';
            $rules['current_password']      = 'required|string';

            if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $user->password)) {
                return response()->json(['message' => 'Mot de passe actuel incorrect.'], 422);
            }
        }

        $request->validate($rules);

        $data = $request->only(['prenom', 'nom', 'email']);
        if ($request->filled('password')) {
            $data['password'] = \Illuminate\Support\Facades\Hash::make($request->password);
        }

        $user->update($data);

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user'    => $user->fresh(),
        ]);
    }