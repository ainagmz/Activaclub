<?php
declare(strict_types=1);

namespace ActivaClub\Dades;

/** Accés a la taula «usuaris». El hash només surt de cercaPerEmail() i hashDe(). */
class UsuariDAO extends BaseDAO
{
    private const CAMPS = 'id_usuari, nom, cognoms, email, telefon, data_naixement, rol, data_alta, actiu';

    /** @return array<string, mixed>|null */
    public function cerca(int $id): ?array
    {
        return $this->una('SELECT ' . self::CAMPS . ' FROM usuaris WHERE id_usuari = :id', ['id' => $id]);
    }

    /** @return array<string, mixed>|null */
    public function cercaPerEmail(string $email): ?array
    {
        return $this->una(
            'SELECT ' . self::CAMPS . ', password_hash FROM usuaris WHERE email = :email',
            ['email' => $email]
        );
    }

    public function hashDe(int $id): string
    {
        return (string) $this->executa('SELECT password_hash FROM usuaris WHERE id_usuari = :id', ['id' => $id])
            ->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public function llista(string $cerca, int $limit, int $desplacament): array
    {
        return $this->totes(
            'SELECT ' . self::CAMPS . ",
                    (SELECT COUNT(*) FROM inscripcions i
                      WHERE i.id_usuari = usuaris.id_usuari AND i.estat = 'activa') AS inscripcions_actives
               FROM usuaris
              WHERE CONCAT(nom, ' ', cognoms, ' ', email) LIKE :cerca
              ORDER BY actiu DESC, cognoms, nom
              LIMIT :limit OFFSET :desplacament",
            ['cerca' => self::patroLike($cerca), 'limit' => $limit, 'desplacament' => $desplacament]
        );
    }

    public function total(string $cerca): int
    {
        return $this->compta(
            "SELECT COUNT(*) FROM usuaris WHERE CONCAT(nom, ' ', cognoms, ' ', email) LIKE :cerca",
            ['cerca' => self::patroLike($cerca)]
        );
    }

    /** @param array<string, mixed> $d */
    public function crea(array $d): int
    {
        // El rol no s'accepta mai del formulari: el posa la BBDD (DEFAULT 'soci')
        $this->executa(
            'INSERT INTO usuaris (nom, cognoms, email, password_hash, telefon, data_naixement)
             VALUES (:nom, :cognoms, :email, :password_hash, :telefon, :data_naixement)',
            $d
        );
        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $d */
    public function actualitza(int $id, array $d): void
    {
        $this->executa(
            'UPDATE usuaris SET nom = :nom, cognoms = :cognoms, email = :email,
                    telefon = :telefon, data_naixement = :data_naixement
              WHERE id_usuari = :id',
            $d + ['id' => $id]
        );
    }

    public function canviaRolIEstat(int $id, string $rol, bool $actiu): void
    {
        $this->executa(
            'UPDATE usuaris SET rol = :rol, actiu = :actiu WHERE id_usuari = :id',
            ['rol' => $rol, 'actiu' => $actiu, 'id' => $id]
        );
    }

    public function canviaContrasenya(int $id, string $hash): void
    {
        $this->executa('UPDATE usuaris SET password_hash = :hash WHERE id_usuari = :id', ['hash' => $hash, 'id' => $id]);
    }
}
