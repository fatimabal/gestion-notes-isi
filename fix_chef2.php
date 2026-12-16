<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');

// 1. Ajouter specialite et grade dans le return de profile()
$old1 = "            'chefDepartement' => \$chef ? [\n                'mandat'    => \$chef->mandat,\n                'dateDebut' => \$chef->dateDebut,\n                'dateFin'   => \$chef->dateFin,\n                'departement_id' => \$chef->departement_id,\n            ] : null,";
$new1 = "            'chefDepartement' => \$chef ? [\n                'mandat'    => \$chef->mandat,\n                'dateDebut' => \$chef->dateDebut,\n                'dateFin'   => \$chef->dateFin,\n                'specialite'=> \$chef->specialite,\n                'grade'     => \$chef->grade,\n                'departement_id' => \$chef->departement_id,\n            ] : null,";
$f = str_replace($old1, $new1, $f);

// 2. Ajouter specialite et grade dans updateProfile()
$old2 = "            \$user->chefDepartement->update(\$request->only(['mandat', 'dateDebut', 'dateFin']));";
$new2 = "            \$user->chefDepartement->update(\$request->only(['mandat', 'dateDebut', 'dateFin', 'specialite', 'grade']));";
$f = str_replace($old2, $new2, $f);

file_put_contents('app/Http/Controllers/UserController.php', $f);
echo "OK";
