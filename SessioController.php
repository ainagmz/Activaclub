<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\AuthServei;

final class SessioController
{
    /** @return array<string, mixed> */
    public function mostra(Peticio $p, int $id = 0): array
    {
        return ['usuari' => $p->usuari, 'csrf' => Sessio::csrf()];
    }

    /** @return array<string, mixed> */
    public function inicia(Peticio $p, int $id = 0): array
    {
        $usuari = (new AuthServei())->iniciaSessio($p->cos['email'] ?? '', $p->cos['contrasenya'] ?? '');
        Sessio::inicia($usuari['id_usuari']);
        return ['usuari' => $usuari, 'csrf' => Sessio::csrf(), 'missatge' => "Hola, {$usuari['nom']}!"];
    }

    /** @return array<string, mixed> */
    public function tanca(Peticio $p, int $id = 0): array
    {
        Sessio::tanca();
        return ['usuari' => null, 'csrf' => Sessio::csrf(), 'missatge' => 'Has tancat la sessió.'];
    }
}
