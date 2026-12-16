<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "        return response()->json([\n            'message' => 'Profil mis " . "\xc3\xa0" . " jour avec succ" . "\xc3\xa8" . "s.',\n            'user'    => \$user->fresh(),\n        ], 200);";
$new = "        return response()->json([\n            'message' => 'Profil mis a jour avec succes.',\n            'user'    => array_merge(\$user->fresh()->toArray(), [\n                'enseignant' => \$user->enseignant ? [\n                    'specialite' => \$user->enseignant->fresh()->specialite,\n                    'grade'      => \$user->enseignant->fresh()->grade,\n                ] : null,\n            ]),\n        ], 200);";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK - remplace";
} else {
    echo "NON TROUVE - encodage different";
    // Afficher les octets autour de "fresh"
    $pos = strpos($f, '$user->fresh()');
    echo "\nContexte: " . bin2hex(substr($f, $pos - 50, 100));
}
