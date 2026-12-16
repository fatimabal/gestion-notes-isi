<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "        if (\$user->role === 'enseignant' && \$user->enseignant) {\n            \$user->enseignant->update(\$request->only(['specialite', 'grade']));\n        }";
$new = "        if (\$user->role === 'enseignant' && \$user->enseignant) {\n            \$user->enseignant->update(\$request->only(['specialite', 'grade']));\n        }\n\n        if (\$user->role === 'etudiant' && \$user->etudiant) {\n            \$user->etudiant->update(\$request->only(['dateNaissance', 'lieuNaissance', 'sexe', 'telephone']));\n        }";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
}
