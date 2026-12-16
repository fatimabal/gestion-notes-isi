<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "        \$data = \$request->only(['nom', 'prenom', 'email']);";
$new = "        \$data = \$request->only(['nom', 'prenom', 'email', 'telephone']);";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
}
