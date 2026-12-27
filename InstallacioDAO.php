<?php
declare(strict_types=1);

namespace ActivaClub\Dades;

/** Accés a la taula «installacions». */
class InstallacioDAO extends BaseDAO
{
    /**
     * Instal·lacions amb el nombre d'activitats que acullen (consulta de dues taules).
     *
     * @return list<array<string, mixed>>
     */
    public function llista(): array
    {
        return $this->totes(
            'SELECT s.*, (SELECT COUNT(*) FROM activitats a WHERE a.id_installacio = s.id_installacio) AS num_activitats
               FROM installacions s ORDER BY s.nom'
        );
    }

    /** @return array<string, mixed>|null */
    public function cerca(int $id): ?array
    {
        return $this->una('SELECT * FROM installacions WHERE id_installacio = :id', ['id' => $id]);
    }

    /** @param array<string, mixed> $d */
    public function crea(array $d): int
    {
        $this->executa(
            'INSERT INTO installacions (nom, tipus, capacitat, ubicacio) VALUES (:nom, :tipus, :capacitat, :ubicacio)',
            $d
        );
        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $d */
    public function actualitza(int $id, array $d): void
    {
        $this->executa(
            'UPDATE installacions SET nom = :nom, tipus = :tipus, capacitat = :capacitat, ubicacio = :ubicacio
              WHERE id_installacio = :id',
            $d + ['id' => $id]
        );
    }

    public function elimina(int $id): void
    {
        $this->executa('DELETE FROM installacions WHERE id_installacio = :id', ['id' => $id]);
    }

    public function existeixNom(string $nom, int $exceptuant = 0): bool
    {
        return $this->compta(
            'SELECT COUNT(*) FROM installacions WHERE nom = :nom AND id_installacio <> :id',
            ['nom' => $nom, 'id' => $exceptuant]
        ) > 0;
    }

    public function numActivitats(int $id): int
    {
        return $this->compta('SELECT COUNT(*) FROM activitats WHERE id_installacio = :id', ['id' => $id]);
    }

    /** Places de l'activitat més gran que s'hi fa (0 si no n'hi ha cap). */
    public function maximPlacesOfertes(int $id): int
    {
        return $this->compta('SELECT COALESCE(MAX(places_max), 0) FROM activitats WHERE id_installacio = :id', ['id' => $id]);
    }
}
