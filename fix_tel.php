<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "            'email'   => \$user->email,\n            'role'    => \$user->role,";
$new = "            'email'     => \$user->email,\n            'telephone' => \$user->telephone,\n            'role'      => \$user->role,";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
}
