<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');

// 1. Ajouter parent dans profile()
$old1 = "        \$enseignant = null;\n        if (\$user->role === 'enseignant') {\n            \$enseignant = \$user->enseignant;\n        }";
$new1 = "        \$enseignant = null;\n        if (\$user->role === 'enseignant') {\n            \$enseignant = \$user->enseignant;\n        }\n\n        \$parent = null;\n        if (\$user->role === 'parent') {\n            \$parent = \$user->parentEtudiant;\n        }";
$f = str_replace($old1, $new1, $f);

// 2. Ajouter parent dans le return de profile()
$old2 = "            'enseignant' => \$enseignant ? [\n                'specialite' => \$enseignant->specialite,\n                'grade'      => \$enseignant->grade,\n            ] : null,\n        ], 200);";
$new2 = "            'enseignant' => \$enseignant ? [\n                'specialite' => \$enseignant->specialite,\n                'grade'      => \$enseignant->grade,\n            ] : null,\n            'parentEtudiant' => \$parent ? [\n                'profession' => \$parent->profession,\n                'adresse'    => \$parent->adresse,\n                'lienParents'=> \$parent->lienParents,\n            ] : null,\n        ], 200);";
$f = str_replace($old2, $new2, $f);

// 3. Ajouter mise a jour parent dans updateProfile()
$old3 = "        if (\$user->role === 'etudiant' && \$user->etudiant) {\n            \$user->etudiant->update(\$request->only(['dateNaissance', 'lieuNaissance', 'sexe', 'telephone']));\n        }";
$new3 = "        if (\$user->role === 'etudiant' && \$user->etudiant) {\n            \$user->etudiant->update(\$request->only(['dateNaissance', 'lieuNaissance', 'sexe', 'telephone']));\n        }\n\n        if (\$user->role === 'parent' && \$user->parentEtudiant) {\n            \$user->parentEtudiant->update(\$request->only(['profession', 'adresse', 'lienParents']));\n        }";
$f = str_replace($old3, $new3, $f);

file_put_contents('app/Http/Controllers/UserController.php', $f);
echo "OK";
