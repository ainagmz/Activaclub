<?php
declare(strict_types=1);

namespace ActivaClub\Dades;

use PDO;
use PDOStatement;

/** Operacions comunes. Cap DAO concatena mai dades dins de l'SQL. */
abstract class BaseDAO
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /** @param array<string, mixed> $parametres */
    protected function executa(string $sql, array $parametres = []): PDOStatement
    {
        $consulta = $this->db->prepare($sql);
        foreach ($parametres as $nom => $valor) {
            $tipus = match (true) {
                is_int($valor), is_bool($valor) => PDO::PARAM_INT,
                $valor === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $consulta->bindValue(':' . $nom, is_bool($valor) ? (int) $valor : $valor, $tipus);
        }
        $consulta->execute();
        return $consulta;
    }

    /**
     * @param array<string, mixed> $parametres
     * @return array<string, mixed>|null
     */
    protected function una(string $sql, array $parametres = []): ?array
    {
        $fila = $this->executa($sql, $parametres)->fetch();
        return $fila === false ? null : $fila;
    }

    /**
     * @param array<string, mixed> $parametres
     * @return list<array<string, mixed>>
     */
    protected function totes(string $sql, array $parametres = []): array
    {
        return array_values($this->executa($sql, $parametres)->fetchAll());
    }

    /** @param array<string, mixed> $parametres */
    protected function compta(string $sql, array $parametres = []): int
    {
        return (int) $this->executa($sql, $parametres)->fetchColumn();
    }

    /** Neutralitza els comodins de LIKE que pugui escriure la persona usuària. */
    protected static function patroLike(string $text): string
    {
        return '%' . addcslashes($text, '%_\\') . '%';
    }
}
