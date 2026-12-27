<?php
declare(strict_types=1);

namespace ActivaClub\Dades;

/** Accés a la taula «inscripcions». */
class InscripcioDAO extends BaseDAO
{
    /** @return array<string, mixed>|null */
    public function cerca(int $id): ?array
    {
        return $this->una('SELECT * FROM inscripcions WHERE id_inscripcio = :id', ['id' => $id]);
    }

    /** @return array<string, mixed>|null */
    public function cercaPerPersona(int $idUsuari, int $idActivitat): ?array
    {
        return $this->una(
            'SELECT * FROM inscripcions WHERE id_usuari = :usuari AND id_activitat = :activitat',
            ['usuari' => $idUsuari, 'activitat' => $idActivitat]
        );
    }

    public function comptaActives(int $idActivitat): int
    {
        return $this->compta(
            "SELECT COUNT(*) FROM inscripcions WHERE id_activitat = :id AND estat = 'activa'",
            ['id' => $idActivitat]
        );
    }

    public function crea(int $idUsuari, int $idActivitat): void
    {
        $this->executa(
            'INSERT INTO inscripcions (id_usuari, id_activitat) VALUES (:usuari, :activitat)',
            ['usuari' => $idUsuari, 'activitat' => $idActivitat]
        );
    }

    /** Torna a activar una inscripció cancel·lada (la parella persona-activitat és única). */
    public function reactiva(int $id): void
    {
        $this->executa(
            "UPDATE inscripcions SET estat = 'activa', data_inscripcio = CURRENT_TIMESTAMP WHERE id_inscripcio = :id",
            ['id' => $id]
        );
    }

    public function cancella(int $id): void
    {
        $this->executa("UPDATE inscripcions SET estat = 'cancel·lada' WHERE id_inscripcio = :id", ['id' => $id]);
    }

    public function cancellaTotes(int $idUsuari): int
    {
        return $this->executa(
            "UPDATE inscripcions SET estat = 'cancel·lada' WHERE id_usuari = :id AND estat = 'activa'",
            ['id' => $idUsuari]
        )->rowCount();
    }

    /**
     * «Les meves activitats»: creua inscripcions, activitats i instal·lacions.
     *
     * @return list<array<string, mixed>>
     */
    public function activitatsDe(int $idUsuari): array
    {
        return $this->totes(
            "SELECT i.id_inscripcio, i.data_inscripcio, a.id_activitat, a.nom, a.categoria, a.dia_setmana,
                    a.hora_inici, a.durada_min, a.preu_mensual, a.actiu, s.nom AS installacio
               FROM inscripcions i
               JOIN activitats a    ON a.id_activitat = i.id_activitat
               JOIN installacions s ON s.id_installacio = a.id_installacio
              WHERE i.id_usuari = :id AND i.estat = 'activa'
              ORDER BY a.dia_setmana, a.hora_inici",
            ['id' => $idUsuari]
        );
    }

    /**
     * Persones inscrites a una activitat. Només les dades de contacte que l'administració necessita.
     *
     * @return list<array<string, mixed>>
     */
    public function personesDe(int $idActivitat): array
    {
        return $this->totes(
            "SELECT i.id_inscripcio, i.data_inscripcio, u.nom, u.cognoms, u.email, u.telefon
               FROM inscripcions i
               JOIN usuaris u ON u.id_usuari = i.id_usuari
              WHERE i.id_activitat = :id AND i.estat = 'activa'
              ORDER BY u.cognoms, u.nom",
            ['id' => $idActivitat]
        );
    }
}
