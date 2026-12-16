<?php
$file = __DIR__ . '/app/Http/Controllers/UserController.php';
$content = file_get_contents($file);

// Chercher le bloc chefDepartement dans profile() et ajouter departement
$old = "'chefDepartement' => \$chef ? [
                'mandat'";
$new = "'chefDepartement' => \$chef ? [
                'departement'   => \$chef->departement?->nom,
                'mandat'";

if (strpos($content, $old) !== false && strpos($content, "'departement'   => \$chef->departement?->nom") === false) {
    $content = str_replace($old, $new, $content);
    file_put_contents($file, $content);
    echo "FIX APPLIQUE OK\n";
} elseif (strpos($content, "'departement'") !== false) {
    echo "DEJA PRESENTE\n";
} else {
    echo "PATTERN NON TROUVE - affichage du contexte:\n";
    $lines = explode("\n", $content);
    foreach ($lines as $i => $line) {
        if (stripos($line, 'chef') !== false) echo ($i+1).": ".trim($line)."\n";
    }
}
