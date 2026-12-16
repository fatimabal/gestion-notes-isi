<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "            'enseignant' => \$user->enseignant ? [\n                    'specialite' => \$user->enseignant->fresh()->specialite,\n                    'grade'      => \$user->enseignant->fresh()->grade,\n                ] : null,\n            ]),\n        ], 200);";
$new = "            'enseignant' => \$user->enseignant ? [\n                    'specialite' => \$user->enseignant->fresh()->specialite,\n                    'grade'      => \$user->enseignant->fresh()->grade,\n                ] : null,\n                'parent_etudiant' => \$user->parentEtudiant ? [\n                    'profession' => \$user->parentEtudiant->fresh()->profession,\n                    'adresse'    => \$user->parentEtudiant->fresh()->adresse,\n                    'lienParents'=> \$user->parentEtudiant->fresh()->lienParents,\n                ] : null,\n            ]),\n        ], 200);";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
}
