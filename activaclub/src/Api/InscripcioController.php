<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\ActivitatServei;
use ActivaClub\Negoci\InscripcioServei;

final class InscripcioController
{
    private InscripcioServei $inscripcions;

    public function __construct()
    {
        $this->inscripcions = new InscripcioServei();
    }

    /** @return array<string, mixed> */
    public function meves(Peticio $p, int $id = 0): array
    {
        return ['activitats' => $this->inscripcions->activitatsDe($p->idUsuari())];
    }

    /** @return array<string, mixed> */
    public function inscriu(Peticio $p, int $idActivitat): array
    {
        // La persona surt de la sessió, mai de la petició: ningú pot inscriure algú altre
        $this->inscripcions->inscriu($p->idUsuari(), $idActivitat);
        return ['missatge' => 'Inscripció feta.'];
    }

    /** @return array<string, mixed> */
    public function donaDeBaixa(Peticio $p, int $idActivitat): array
    {
        $this->inscripcions->donaDeBaixa($p->idUsuari(), $idActivitat);
        return ['missatge' => 'T\'has donat de baixa.'];
    }

    /** @return array<string, mixed> */
    public function persones(Peticio $p, int $idActivitat): array
    {
        return [
            'activitat' => (new ActivitatServei())->obte($idActivitat, true),
            'persones' => $this->inscripcions->personesDe($idActivitat),
        ];
    }

    /** @return array<string, mixed> */
    public function cancella(Peticio $p, int $id): array
    {
        $this->inscripcions->cancella($id);
        return ['missatge' => 'Inscripció cancel·lada.'];
    }
}
