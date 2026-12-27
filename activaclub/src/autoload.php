<?php
declare(strict_types=1);

// Càrrega automàtica: ActivaClub\Negoci\AuthServei → src/Negoci/AuthServei.php
// (l'aplicació no necessita Composer per funcionar a l'allotjament compartit)
spl_autoload_register(static function (string $classe): void {
    $prefix = 'ActivaClub\\';
    if (!str_starts_with($classe, $prefix)) {
        return;
    }
    $fitxer = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen($prefix))) . '.php';
    if (is_file($fitxer)) {
        require $fitxer;
    }
});
