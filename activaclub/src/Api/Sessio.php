<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\AppException;

/** Sessió PHP: identitat, caducitat per inactivitat i testimoni CSRF. */
final class Sessio
{
    private const INACTIVITAT = 1800; // 30 minuts

    public static function obre(): void
    {
        $https = !in_array($_SERVER['HTTPS'] ?? '', ['', 'off'], true)
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        session_name('activaclub');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,     // només viatja per HTTPS
            'httponly' => true,     // JavaScript no la pot llegir
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();

        if (isset($_SESSION['darrera']) && time() - $_SESSION['darrera'] > self::INACTIVITAT) {
            self::tanca();
        }
        $_SESSION['darrera'] = time();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function inicia(int $idUsuari): void
    {
        session_regenerate_id(true);    // evita la fixació de sessió
        $_SESSION['id_usuari'] = $idUsuari;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function tanca(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['darrera'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function idUsuari(): ?int
    {
        return $_SESSION['id_usuari'] ?? null;
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'];
    }

    public static function csrfValid(string $rebut): bool
    {
        return hash_equals(self::csrf(), $rebut);
    }

    public static function comprovaCsrf(string $rebut): void
    {
        if (!self::csrfValid($rebut)) {
            throw new AppException('La sessió ha caducat. Torna-ho a provar.', 403);
        }
    }
}
