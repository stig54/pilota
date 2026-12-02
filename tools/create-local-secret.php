<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { exit(1); }
$directory = dirname(__DIR__).'/var/private';
if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
    throw new RuntimeException('Impossible de créer le répertoire privé.');
}
$old = umask(0077);
$file = fopen($directory.'/app-secret', 'x');
if ($file === false) {
    fwrite(STDERR, "Secret déjà présent ou fichier inaccessible ; aucun écrasement.\n");
    exit(1);
}
fwrite($file, bin2hex(random_bytes(32)));
fclose($file);
umask($old);
echo "Secret applicatif créé localement, hors Git.\n";
