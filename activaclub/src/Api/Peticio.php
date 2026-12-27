<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\AppException;

/** Petició HTTP ja interpretada, amb la persona autenticada (si n'hi ha). */
final class Peticio
{
    /**
     * @param array<string, mixed> $consulta
     * @param array<string, mixed> $cos
     * @param array<string, mixed>|null $usuari
     */
    public function __construct(
        public readonly string $metode,
        public readonly string $ruta,
        public readonly array $consulta = [],
        public readonly array $cos = [],
        public readonly ?array $usuari = null
    ) {
    }

    /** @param array<string, mixed>|null $usuari */
    public static function actual(?array $usuari): self
    {
        $metode = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // InfinityFree bloqueja PUT i DELETE: el client els envia com a POST amb aquesta capçalera
        $real = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '');
        if ($metode === 'POST' && in_array($real, ['PUT', 'DELETE'], true)) {
            $metode = $real;
        }

        $cami = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $posicio = strpos($cami, '/api/');
        $ruta = $posicio === false ? '' : trim(substr($cami, $posicio + 5), '/');

        $cos = [];
        $brut = (string) file_get_contents('php://input');
        if ($brut !== '') {
            $cos = json_decode($brut, true);
            if (!is_array($cos)) {
                throw new AppException('El cos de la petició no és un JSON vàlid.', 400);
            }
        }
        return new self($metode, $ruta, $_GET, $cos, $usuari);
    }

    public function esAdmin(): bool
    {
        return ($this->usuari['rol'] ?? '') === 'admin';
    }

    public function idUsuari(): int
    {
        return $this->usuari['id_usuari'] ?? throw new AppException('Has d\'iniciar la sessió.', 401);
    }

    public function pagina(): int
    {
        return is_numeric($this->consulta['pagina'] ?? null) ? (int) $this->consulta['pagina'] : 1;
    }
}
