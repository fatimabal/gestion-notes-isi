<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');

// 1. Ajouter chef dans profile()
$old1 = "        \$parent = null;\n        if (\$user->role === 'parent') {\n            \$parent = \$user->parentEtudiant;\n        }";
$new1 = "        \$parent = null;\n        if (\$user->role === 'parent') {\n            \$parent = \$user->parentEtudiant;\n        }\n\n        \$chef = null;\n        if (\$user->role === 'chef_departement') {\n            \$chef = \$user->chefDepartement;\n        }";
$f = str_replace($old1, $new1, $f);

// 2. Ajouter chef dans le return de profile()
$old2 = "            'parent_etudiant' => \$parent ? [\n                'profession' => \$parent->profession,\n                'adresse'    => \$parent->adresse,\n                'lienParents'=> \$parent->lienParents,\n            ] : null,\n        ], 200);";
$new2 = "            'parent_etudiant' => \$parent ? [\n                'profession' => \$parent->profession,\n                'adresse'    => \$parent->adresse,\n                'lienParents'=> \$parent->lienParents,\n            ] : null,\n            'chefDepartement' => \$chef ? [\n                'mandat'    => \$chef->mandat,\n                'dateDebut' => \$chef->dateDebut,\n                'dateFin'   => \$chef->dateFin,\n                'departement_id' => \$chef->departement_id,\n            ] : null,\n        ], 200);";
$f = str_replace($old2, $new2, $f);

// 3. Ajouter mise a jour chef dans updateProfile()
$old3 = "        if (\$user->role === 'parent' && \$user->parentEtudiant) {\n            \$user->parentEtudiant->update(\$request->only(['profession', 'adresse', 'lienParents']));\n        }";
$new3 = "        if (\$user->role === 'parent' && \$user->parentEtudiant) {\n            \$user->parentEtudiant->update(\$request->only(['profession', 'adresse', 'lienParents']));\n        }\n\n        if (\$user->role === 'chef_departement' && \$user->chefDepartement) {\n            \$user->chefDepartement->update(\$request->only(['mandat', 'dateDebut', 'dateFin']));\n        }";
$f = str_replace($old3, $new3, $f);

file_put_contents('app/Http/Controllers/UserController.php', $f);
echo "OK";
