<?php
declare(strict_types=1);

namespace ActivaClub\Negoci;

use ActivaClub\Dades\ActivitatDAO;
use ActivaClub\Dades\Database;
use ActivaClub\Dades\InscripcioDAO;
use ActivaClub\Dades\InstallacioDAO;

/** Regles sobre les activitats. */
final class ActivitatServei
{
    public const PER_PAGINA = 20;

    private ActivitatDAO $activitats;
    private InstallacioDAO $installacions;
    private InscripcioDAO $inscripcions;

    public function __construct(
        ?ActivitatDAO $activitats = null,
        ?InstallacioDAO $installacions = null,
        ?InscripcioDAO $inscripcions = null
    ) {
        $this->activitats = $activitats ?? new ActivitatDAO();
        $this->installacions = $installacions ?? new InstallacioDAO();
        $this->inscripcions = $inscripcions ?? new InscripcioDAO();
    }

    /**
     * @param array<string, mixed> $filtres
     * @return array<string, mixed>
     */
    public function llista(array $filtres, int $pagina, bool $esAdmin): array
    {
        $filtres = [
            'dia' => (int) Validador::saneja($filtres['dia'] ?? ''),
            'installacio' => (int) Validador::saneja($filtres['installacio'] ?? ''),
            'categoria' => Validador::saneja($filtres['categoria'] ?? ''),
            'cerca' => Validador::saneja($filtres['cerca'] ?? ''),
            'lliures' => !empty($filtres['lliures']),
            'totes' => $esAdmin && !empty($filtres['totes']),   // només l'administració veu les inactives
        ];
        $total = $this->activitats->total($filtres);
        $pagines = max(1, (int) ceil($total / self::PER_PAGINA));
        $pagina = min(max(1, $pagina), $pagines);
        return [
            'activitats' => $this->activitats->llista($filtres, self::PER_PAGINA, ($pagina - 1) * self::PER_PAGINA),
            'categories' => $this->activitats->categories(),
            'pagina' => $pagina, 'pagines' => $pagines, 'total' => $total,
        ];
    }

    /** @return array<string, mixed> */
    public function obte(int $id, bool $esAdmin = false): array
    {
        $activitat = $this->activitats->cerca($id);
        if ($activitat === null || (!$activitat['actiu'] && !$esAdmin)) {
            throw AppException::noTrobat('Aquesta activitat no existeix o ja no s\'ofereix.');
        }
        return $activitat;
    }

    /** @param array<string, mixed> $dades */
    public function crea(array $dades): int
    {
        return $this->activitats->crea($this->valida($dades));
    }

    /** @param array<string, mixed> $dades */
    public function actualitza(int $id, array $dades): void
    {
        $net = $this->valida($dades, $id);
        // Mateix bloqueig que en inscriure's: ningú pot ocupar una plaça mentre se'n redueix el nombre
        Database::transaccio(function () use ($id, $net): void {
            if ($this->activitats->cercaIBloqueja($id) === null) {
                throw AppException::noTrobat('Aquesta activitat no existeix.');
            }
            $ocupades = $this->inscripcions->comptaActives($id);
            if ($net['places_max'] < $ocupades) {
                throw AppException::validacio(['places_max' => "Ja hi ha $ocupades persones inscrites: no hi pot haver menys places."]);
            }
            $this->activitats->actualitza($id, $net);
        });
    }

    /** @return int inscripcions actives que s'han eliminat amb l'activitat */
    public function elimina(int $id): int
    {
        $this->obte($id, true);
        $inscrites = $this->inscripcions->comptaActives($id);
        $this->activitats->elimina($id);
        return $inscrites;
    }

    /**
     * @param array<string, mixed> $dades
     * @return array<string, mixed>
     */
    private function valida(array $dades, int $id = 0): array
    {
        $net = (new Validador($dades))
            ->text('nom', 2, 80)
            ->text('descripcio', 1, 1000, false)
            ->text('categoria', 2, 40)
            ->enter('id_installacio', 1, PHP_INT_MAX)
            ->enter('dia_setmana', 1, 7)
            ->hora('hora_inici')
            ->enter('durada_min', 15, 240)
            ->enter('places_max', 1, 1000)
            ->decimal('preu_mensual', 0, 999.99)
            ->boolea('actiu')
            ->valida();

        $installacio = $this->installacions->cerca($net['id_installacio']);
        if ($installacio === null) {
            throw AppException::validacio(['id_installacio' => 'Aquesta instal·lació no existeix.']);
        }
        if ($net['places_max'] > $installacio['capacitat']) {
            throw AppException::validacio(['places_max' => "{$installacio['nom']} té una capacitat de {$installacio['capacitat']} persones."]);
        }
        [$hora, $minut] = array_map('intval', explode(':', $net['hora_inici']));
        if ($hora * 60 + $minut + $net['durada_min'] > 24 * 60) {
            throw AppException::validacio(['durada_min' => 'L\'activitat ha d\'acabar abans de mitjanit.']);
        }
        if ($net['actiu']) {
            $xoc = $this->activitats->solapament($net['id_installacio'], $net['dia_setmana'], $net['hora_inici'], $net['durada_min'], $id);
            if ($xoc !== null) {
                $quan = substr((string) $xoc['hora_inici'], 0, 5);
                throw AppException::validacio(['hora_inici' => "Coincideix amb «{$xoc['nom']}» ($quan) a la mateixa instal·lació."]);
            }
        }
        return $net;
    }
}
