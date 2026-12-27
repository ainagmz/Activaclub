<?php
declare(strict_types=1);

namespace ActivaClub\Dades;

/** Accés a la taula «activitats». */
class ActivitatDAO extends BaseDAO
{
    /** Creua activitats, instal·lacions i inscripcions per calcular les places ocupades. */
    private const SELECT = "
        SELECT a.*, s.nom AS installacio, s.ubicacio, s.capacitat,
               (SELECT COUNT(*) FROM inscripcions i
                 WHERE i.id_activitat = a.id_activitat AND i.estat = 'activa') AS places_ocupades
          FROM activitats a
          JOIN installacions s ON s.id_installacio = a.id_installacio";

    /**
     * @param array<string, mixed> $filtres
     * @return list<array<string, mixed>>
     */
    public function llista(array $filtres, int $limit, int $desplacament): array
    {
        [$on, $parametres] = $this->condicions($filtres);
        return $this->totes(
            self::SELECT . $on . ' ORDER BY a.dia_setmana, a.hora_inici, a.nom LIMIT :limit OFFSET :desplacament',
            $parametres + ['limit' => $limit, 'desplacament' => $desplacament]
        );
    }

    /** @param array<string, mixed> $filtres */
    public function total(array $filtres): int
    {
        [$on, $parametres] = $this->condicions($filtres);
        return $this->compta('SELECT COUNT(*) FROM activitats a' . $on, $parametres);
    }

    /** @return array<string, mixed>|null */
    public function cerca(int $id): ?array
    {
        return $this->una(self::SELECT . ' WHERE a.id_activitat = :id', ['id' => $id]);
    }

    /**
     * Llegeix l'activitat i en bloqueja la fila fins al final de la transacció.
     * Si dues persones volen l'última plaça alhora, la segona s'espera.
     *
     * @return array<string, mixed>|null
     */
    public function cercaIBloqueja(int $id): ?array
    {
        return $this->una('SELECT * FROM activitats WHERE id_activitat = :id FOR UPDATE', ['id' => $id]);
    }

    /** @return list<string> */
    public function categories(): array
    {
        return array_map(
            static fn (array $fila): string => (string) $fila['categoria'],
            $this->totes('SELECT DISTINCT categoria FROM activitats ORDER BY categoria')
        );
    }

    /**
     * Activitat que ja ocupa la instal·lació en aquella franja, si n'hi ha cap.
     *
     * @return array<string, mixed>|null
     */
    public function solapament(int $idInstallacio, int $dia, string $hora, int $durada, int $exceptuant): ?array
    {
        return $this->una(
            'SELECT nom, hora_inici FROM activitats
              WHERE id_installacio = :installacio AND dia_setmana = :dia AND actiu = 1 AND id_activitat <> :id
                AND TIME_TO_SEC(hora_inici) < TIME_TO_SEC(:hora_a) + :durada * 60
                AND TIME_TO_SEC(:hora_b) < TIME_TO_SEC(hora_inici) + durada_min * 60
              LIMIT 1',
            ['installacio' => $idInstallacio, 'dia' => $dia, 'id' => $exceptuant,
             'hora_a' => $hora, 'hora_b' => $hora, 'durada' => $durada]
        );
    }

    /** @param array<string, mixed> $d */
    public function crea(array $d): int
    {
        $this->executa(
            'INSERT INTO activitats (id_installacio, nom, descripcio, categoria, dia_setmana, hora_inici,
                                     durada_min, places_max, preu_mensual, actiu)
             VALUES (:id_installacio, :nom, :descripcio, :categoria, :dia_setmana, :hora_inici,
                     :durada_min, :places_max, :preu_mensual, :actiu)',
            $d
        );
        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $d */
    public function actualitza(int $id, array $d): void
    {
        $this->executa(
            'UPDATE activitats SET id_installacio = :id_installacio, nom = :nom, descripcio = :descripcio,
                    categoria = :categoria, dia_setmana = :dia_setmana, hora_inici = :hora_inici,
                    durada_min = :durada_min, places_max = :places_max, preu_mensual = :preu_mensual, actiu = :actiu
              WHERE id_activitat = :id',
            $d + ['id' => $id]
        );
    }

    public function elimina(int $id): void
    {
        $this->executa('DELETE FROM activitats WHERE id_activitat = :id', ['id' => $id]);
    }

    /**
     * Construeix el WHERE. Només hi entren fragments fixos: els valors van sempre com a paràmetres.
     *
     * @param array<string, mixed> $filtres
     * @return array{string, array<string, mixed>}
     */
    private function condicions(array $filtres): array
    {
        $on = [];
        $parametres = [];
        if (empty($filtres['totes'])) {
            $on[] = 'a.actiu = 1';
        }
        if (!empty($filtres['dia'])) {
            $on[] = 'a.dia_setmana = :dia';
            $parametres['dia'] = (int) $filtres['dia'];
        }
        if (!empty($filtres['categoria'])) {
            $on[] = 'a.categoria = :categoria';
            $parametres['categoria'] = (string) $filtres['categoria'];
        }
        if (!empty($filtres['installacio'])) {
            $on[] = 'a.id_installacio = :installacio';
            $parametres['installacio'] = (int) $filtres['installacio'];
        }
        if (!empty($filtres['cerca'])) {
            $on[] = 'a.nom LIKE :cerca';
            $parametres['cerca'] = self::patroLike((string) $filtres['cerca']);
        }
        if (!empty($filtres['lliures'])) {
            $on[] = "(SELECT COUNT(*) FROM inscripcions x
                       WHERE x.id_activitat = a.id_activitat AND x.estat = 'activa') < a.places_max";
        }
        return [$on === [] ? '' : ' WHERE ' . implode(' AND ', $on), $parametres];
    }
}
