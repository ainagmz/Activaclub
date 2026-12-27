<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\InstallacioServei;

final class InstallacioController
{
    private InstallacioServei $installacions;

    public function __construct()
    {
        $this->installacions = new InstallacioServei();
    }

    /** @return array<string, mixed> */
    public function llista(Peticio $p, int $id = 0): array
    {
        return ['installacions' => $this->installacions->llista()];
    }

    /** @return array<string, mixed> */
    public function mostra(Peticio $p, int $id): array
    {
        return ['installacio' => $this->installacions->obte($id)];
    }

    /** @return array<string, mixed> */
    public function crea(Peticio $p, int $id = 0): array
    {
        return ['id' => $this->installacions->crea($p->cos), 'missatge' => 'Instal·lació creada.'];
    }

    /** @return array<string, mixed> */
    public function actualitza(Peticio $p, int $id): array
    {
        $this->installacions->actualitza($id, $p->cos);
        return ['missatge' => 'Instal·lació actualitzada.'];
    }

    /** @return array<string, mixed> */
    public function elimina(Peticio $p, int $id): array
    {
        $this->installacions->elimina($id);
        return ['missatge' => 'Instal·lació esborrada.'];
    }
}
