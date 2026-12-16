<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "            'chefDepartement' => \$chef ? [\n                'mandat'    => \$chef->mandat,\n                'dateDebut' => \$chef->dateDebut,\n                'dateFin'   => \$chef->dateFin,\n                'specialite'=> \$chef->specialite,\n                'grade'     => \$chef->grade,\n                'departement_id' => \$chef->departement_id,\n            ] : null,";
$new = "            'chefDepartement' => \$chef ? [\n                'mandat'      => \$chef->mandat,\n                'dateDebut'   => \$chef->dateDebut,\n                'dateFin'     => \$chef->dateFin,\n                'specialite'  => \$chef->specialite,\n                'grade'       => \$chef->grade,\n                'departement_id' => \$chef->departement_id,\n                'departement' => \$chef->departement?->nom,\n            ] : null,";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
}
