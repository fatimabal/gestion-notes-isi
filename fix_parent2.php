<?php
$f = file_get_contents('app/Http/Controllers/UserController.php');
$old = "            'parentEtudiant' => \$parent ? [";
$new = "            'parent_etudiant' => \$parent ? [";
if (strpos($f, $old) !== false) {
    file_put_contents('app/Http/Controllers/UserController.php', str_replace($old, $new, $f));
    echo "OK";
} else {
    echo "NON TROUVE";
}
