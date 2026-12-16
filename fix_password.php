<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "        // V\xc3\xa9rification mot de passe actuel si changement demand\xc3\xa9\n        if (\$request->filled('password')) {\n            if (!\$request->filled('current_password') || !Hash::check(\$request->current_password, \$user->password)) {\n                return response()->json(['message' => 'Mot de passe actuel incorrect.'], 422);\n            }\n        }";
$new = "        // Pas de verification du mot de passe actuel - utilisateur authentifie";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
    $pos = strpos($f, 'Mot de passe actuel incorrect');
    echo "\n" . bin2hex(substr($f, $pos - 100, 200));
}
