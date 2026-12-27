<?php
declare(strict_types=1);

namespace ActivaClub\Dades;

use PDO;
use RuntimeException;
use Throwable;

/** Connexió única a la base de dades (patró Singleton). */
final class Database
{
    private static ?PDO $connexio = null;

    private function __construct()
    {
    }

    public static function getInstance(): PDO
    {
        if (self::$connexio === null) {
            $c = self::configuracio();
            $dsn = "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_nom']};charset=utf8mb4";
            self::$connexio = new PDO($dsn, $c['db_usuari'], $c['db_contrasenya'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Sentències preparades reals: el servidor rep l'SQL i les dades per separat
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$connexio;
    }

    /**
     * Executa una operació dins d'una transacció: o es desa tot, o no es desa res.
     *
     * @template T
     * @param callable(): T $operacio
     * @return T
     */
    public static function transaccio(callable $operacio): mixed
    {
        $db = self::getInstance();
        $db->beginTransaction();
        try {
            $resultat = $operacio();
            $db->commit();
            return $resultat;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** @return array{db_host:string, db_port:int|string, db_nom:string, db_usuari:string, db_contrasenya:string} */
    private static function configuracio(): array
    {
        // Les proves automàtiques passen la configuració per variables d'entorn
        if (getenv('DB_NOM') !== false) {
            return [
                'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
                'db_port' => getenv('DB_PORT') ?: 3306,
                'db_nom' => (string) getenv('DB_NOM'),
                'db_usuari' => getenv('DB_USUARI') ?: 'root',
                'db_contrasenya' => getenv('DB_CONTRASENYA') ?: '',
            ];
        }
        $fitxer = __DIR__ . '/../../config/config.php';
        if (!is_file($fitxer)) {
            throw new RuntimeException('Falta config/config.php (copieu config.example.php).');
        }
        return require $fitxer;
    }
}
