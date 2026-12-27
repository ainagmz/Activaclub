<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\ActivitatServei;
use ActivaClub\Negoci\InscripcioServei;

final class ActivitatController
{
    private ActivitatServei $activitats;

    public function __construct()
    {
        $this->activitats = new ActivitatServei();
    }

    /** @return array<string, mixed> */
    public function llista(Peticio $p, int $id = 0): array
    {
        return $this->activitats->llista($p->consulta, $p->pagina(), $p->esAdmin());
    }

    /** @return array<string, mixed> */
    public function mostra(Peticio $p, int $id): array
    {
        return [
            'activitat' => $this->activitats->obte($id, $p->esAdmin()),
            'inscrita' => $p->usuari !== null && (new InscripcioServei())->estaInscrita($p->idUsuari(), $id),
        ];
    }

    /** @return array<string, mixed> */
    public function crea(Peticio $p, int $id = 0): array
    {
        return ['id' => $this->activitats->crea($p->cos), 'missatge' => 'Activitat creada.'];
    }

    /** @return array<string, mixed> */
    public function actualitza(Peticio $p, int $id): array
    {
        $this->activitats->actualitza($id, $p->cos);
        return ['missatge' => 'Activitat actualitzada.'];
    }

    /** @return array<string, mixed> */
    public function elimina(Peticio $p, int $id): array
    {
        $inscrites = $this->activitats->elimina($id);
        return ['missatge' => $inscrites > 0
            ? "Activitat esborrada. Inscripcions eliminades: $inscrites."
            : 'Activitat esborrada.'];
    }
}
