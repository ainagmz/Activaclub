<?php
declare(strict_types=1);

namespace ActivaClub\Negoci;

use ActivaClub\Dades\ActivitatDAO;
use ActivaClub\Dades\Database;
use ActivaClub\Dades\InscripcioDAO;

/** Regles sobre les inscripcions: places, duplicats i baixes. */
final class InscripcioServei
{
    private InscripcioDAO $inscripcions;
    private ActivitatDAO $activitats;

    public function __construct(?InscripcioDAO $inscripcions = null, ?ActivitatDAO $activitats = null)
    {
        $this->inscripcions = $inscripcions ?? new InscripcioDAO();
        $this->activitats = $activitats ?? new ActivitatDAO();
    }

    public function inscriu(int $idUsuari, int $idActivitat): void
    {
        Database::transaccio(function () use ($idUsuari, $idActivitat): void {
            // 1. Bloqueja l'activitat: les peticions simultànies fan cua
            $activitat = $this->activitats->cercaIBloqueja($idActivitat);
            if ($activitat === null || !$activitat['actiu']) {
                throw AppException::noTrobat('Aquesta activitat no existeix o ja no s\'ofereix.');
            }
            // 2. Una persona no es pot inscriure dues vegades
            $anterior = $this->inscripcions->cercaPerPersona($idUsuari, $idActivitat);
            if ($anterior !== null && $anterior['estat'] === 'activa') {
                throw AppException::conflicte('Ja tens una inscripció en aquesta activitat.');
            }
            // 3. No es poden superar les places
            if ($this->inscripcions->comptaActives($idActivitat) >= $activitat['places_max']) {
                throw AppException::conflicte('Aquesta activitat ja no té places lliures.');
            }
            // 4. Si s'havia donat de baixa, es reactiva la mateixa fila
            $anterior === null
                ? $this->inscripcions->crea($idUsuari, $idActivitat)
                : $this->inscripcions->reactiva($anterior['id_inscripcio']);
        });
    }

    public function donaDeBaixa(int $idUsuari, int $idActivitat): void
    {
        $inscripcio = $this->inscripcions->cercaPerPersona($idUsuari, $idActivitat);
        if ($inscripcio === null || $inscripcio['estat'] !== 'activa') {
            throw AppException::noTrobat('No tens cap inscripció activa en aquesta activitat.');
        }
        $this->inscripcions->cancella($inscripcio['id_inscripcio']);
    }

    /** L'administració dona de baixa la inscripció d'una altra persona. */
    public function cancella(int $idInscripcio): void
    {
        $inscripcio = $this->inscripcions->cerca($idInscripcio);
        if ($inscripcio === null || $inscripcio['estat'] !== 'activa') {
            throw AppException::noTrobat('Aquesta inscripció ja no és activa.');
        }
        $this->inscripcions->cancella($idInscripcio);
    }

    public function estaInscrita(int $idUsuari, int $idActivitat): bool
    {
        $inscripcio = $this->inscripcions->cercaPerPersona($idUsuari, $idActivitat);
        return $inscripcio !== null && $inscripcio['estat'] === 'activa';
    }

    /** @return list<array<string, mixed>> */
    public function activitatsDe(int $idUsuari): array
    {
        return $this->inscripcions->activitatsDe($idUsuari);
    }

    /** @return list<array<string, mixed>> */
    public function personesDe(int $idActivitat): array
    {
        return $this->inscripcions->personesDe($idActivitat);
    }
}
