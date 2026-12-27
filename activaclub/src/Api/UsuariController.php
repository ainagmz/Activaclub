<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\UsuariServei;

final class UsuariController
{
    private UsuariServei $usuaris;

    public function __construct()
    {
        $this->usuaris = new UsuariServei();
    }

    /** @return array<string, mixed> */
    public function registra(Peticio $p, int $id = 0): array
    {
        $usuari = $this->usuaris->registra($p->cos);
        Sessio::inicia($usuari['id_usuari']);
        return ['usuari' => $usuari, 'csrf' => Sessio::csrf(), 'missatge' => 'Compte creat. Ja et pots inscriure a les activitats.'];
    }

    /** @return array<string, mixed> */
    public function actualitzaPerfil(Peticio $p, int $id = 0): array
    {
        return ['usuari' => $this->usuaris->actualitzaPerfil($p->idUsuari(), $p->cos), 'missatge' => 'Perfil actualitzat.'];
    }

    /** @return array<string, mixed> */
    public function canviaContrasenya(Peticio $p, int $id = 0): array
    {
        $this->usuaris->canviaContrasenya($p->idUsuari(), $p->cos);
        return ['missatge' => 'Contrasenya canviada.'];
    }

    /** @return array<string, mixed> */
    public function llista(Peticio $p, int $id = 0): array
    {
        $cerca = $p->consulta['cerca'] ?? '';
        return $this->usuaris->llista(is_string($cerca) ? $cerca : '', $p->pagina());
    }

    /** @return array<string, mixed> */
    public function mostra(Peticio $p, int $id): array
    {
        return ['usuari' => $this->usuaris->obte($id)];
    }

    /** @return array<string, mixed> */
    public function actualitza(Peticio $p, int $id): array
    {
        $cancellades = $this->usuaris->administra($id, $p->cos, $p->idUsuari());
        return ['missatge' => $cancellades > 0
            ? "Fitxa actualitzada. Inscripcions cancel·lades: $cancellades."
            : 'Fitxa actualitzada.'];
    }
}
