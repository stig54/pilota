<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { exit(1); }
$root = dirname(__DIR__);
$directory = $root.'/var/private';
if (is_file($directory.'/database-url')) {
    fwrite(STDERR, "Une configuration existe déjà. Aucune modification effectuée.\n");
    exit(1);
}
if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
    throw new RuntimeException('Impossible de créer le répertoire privé.');
}
$password = bin2hex(random_bytes(32));
$user = 'pilota_app_'.bin2hex(random_bytes(4));
$sql = "USE pilota;\nSELECT CONCAT('MySQL ', VERSION());\n";
$sql .= "CREATE USER '$user'@'127.0.0.1' IDENTIFIED BY '$password';\n";
$sql .= "GRANT ALL PRIVILEGES ON pilota.* TO '$user'@'127.0.0.1';\n";
$sql .= "CREATE DATABASE IF NOT EXISTS pilota_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
$sql .= "GRANT ALL PRIVILEGES ON pilota_test.* TO '$user'@'127.0.0.1';\n";
$process = proc_open(['sudo', '-A', 'mysql', '--batch', '--skip-column-names'], [['pipe', 'r'], STDOUT, STDERR], $pipes);
if (!is_resource($process)) { throw new RuntimeException('Impossible de lancer MySQL.'); }
fwrite($pipes[0], $sql);
fclose($pipes[0]);
if (proc_close($process) !== 0) {
    fwrite(STDERR, "Configuration MySQL refusée ; aucun secret écrit.\n");
    exit(1);
}
$url = "mysql://$user:$password@127.0.0.1:3306/pilota?charset=utf8mb4";
$old = umask(0077);
if (file_put_contents($directory.'/database-url', $url, LOCK_EX) === false ||
    file_put_contents($directory.'/test-database-url', str_replace('/pilota?', '/pilota_test?', $url), LOCK_EX) === false) {
    throw new RuntimeException('Impossible de conserver la configuration privée.');
}
umask($old);
echo "Compte dédié créé. Secrets conservés uniquement dans var/private (hors Git, permissions privées).\n";
