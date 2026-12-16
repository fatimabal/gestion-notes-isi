<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "                'lieuNaissance' => \$etudiant->lieuNaissance,\n                'filiere'       => \$etudiant->filiere,\n                'classe'        => \$inscription?->classe?->nomClasse ?? '";
$new = "                'lieuNaissance' => \$etudiant->lieuNaissance,\n                'sexe'          => \$etudiant->sexe,\n                'telephone'     => \$etudiant->telephone,\n                'filiere'       => \$etudiant->filiere,\n                'classe'        => \$inscription?->classe?->nomClasse ?? '";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
}
