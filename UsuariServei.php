<?php
declare(strict_types=1);

namespace ActivaClub\Negoci;

use ActivaClub\Dades\Database;
use ActivaClub\Dades\InscripcioDAO;
use ActivaClub\Dades\UsuariDAO;

/** Regles sobre les persones usuàries. */
final class UsuariServei
{
    public const EDAT_MINIMA = 16;
    public const PER_PAGINA = 20;

    private UsuariDAO $usuaris;
    private InscripcioDAO $inscripcions;

    public function __construct(?UsuariDAO $usuaris = null, ?InscripcioDAO $inscripcions = null)
    {
        $this->usuaris = $usuaris ?? new UsuariDAO();
        $this->inscripcions = $inscripcions ?? new InscripcioDAO();
    }

    /**
     * @param array<string, mixed> $dades
     * @return array<string, mixed>
     */
    public function registra(array $dades): array
    {
        $net = $this->validaPerfil($dades, fn (Validador $v) => $v->contrasenya('contrasenya'));
        $this->comprovaEmailLliure($net['email']);

        $net['password_hash'] = password_hash($net['contrasenya'], PASSWORD_DEFAULT);
        unset($net['contrasenya']);
        return $this->obte($this->usuaris->crea($net));
    }

    /**
     * @param array<string, mixed> $dades
     * @return array<string, mixed>
     */
    public function actualitzaPerfil(int $id, array $dades): array
    {
        $net = $this->validaPerfil($dades);
        $this->comprovaEmailLliure($net['email'], $id);
        $this->usuaris->actualitza($id, $net);
        return $this->obte($id);
    }

    /** @param array<string, mixed> $dades */
    public function canviaContrasenya(int $id, array $dades): void
    {
        if (!password_verify((string) ($dades['actual'] ?? ''), $this->usuaris->hashDe($id))) {
            throw AppException::validacio(['actual' => 'La contrasenya actual no és correcta.']);
        }
        $net = (new Validador($dades))->contrasenya('nova')->valida();
        $this->usuaris->canviaContrasenya($id, password_hash($net['nova'], PASSWORD_DEFAULT));
    }

    /** @return array<string, mixed> */
    public function llista(string $cerca, int $pagina): array
    {
        $cerca = Validador::saneja($cerca);
        $total = $this->usuaris->total($cerca);
        $pagines = max(1, (int) ceil($total / self::PER_PAGINA));
        $pagina = min(max(1, $pagina), $pagines);
        return [
            'usuaris' => $this->usuaris->llista($cerca, self::PER_PAGINA, ($pagina - 1) * self::PER_PAGINA),
            'pagina' => $pagina, 'pagines' => $pagines, 'total' => $total,
        ];
    }

    /** @return array<string, mixed> */
    public function obte(int $id): array
    {
        return $this->usuaris->cerca($id) ?? throw AppException::noTrobat('Aquesta persona no existeix.');
    }

    /**
     * L'administració edita una fitxa. En desactivar algú s'alliberen les places que ocupava.
     *
     * @param array<string, mixed> $dades
     * @return int inscripcions cancel·lades
     */
    public function administra(int $id, array $dades, int $idAdministrador): int
    {
        $this->obte($id);
        $net = $this->validaPerfil($dades, fn (Validador $v) => $v->opcio('rol', ['admin', 'soci'])->boolea('actiu'));
        $this->comprovaEmailLliure($net['email'], $id);

        // Evita que el club es quedi sense ningú que el pugui administrar
        if ($id === $idAdministrador && ($net['rol'] !== 'admin' || !$net['actiu'])) {
            throw AppException::conflicte('No et pots desactivar ni treure\'t el rol d\'administració.');
        }

        ['rol' => $rol, 'actiu' => $actiu] = $net;
        unset($net['rol'], $net['actiu']);

        return Database::transaccio(function () use ($id, $net, $rol, $actiu): int {
            $this->usuaris->actualitza($id, $net);
            $this->usuaris->canviaRolIEstat($id, $rol, $actiu);
            return $actiu ? 0 : $this->inscripcions->cancellaTotes($id);
        });
    }

    /**
     * @param array<string, mixed> $dades
     * @param (callable(Validador): Validador)|null $extra
     * @return array<string, mixed>
     */
    private function validaPerfil(array $dades, ?callable $extra = null): array
    {
        $validador = (new Validador($dades))
            ->text('nom', 1, 50)
            ->text('cognoms', 1, 100)
            ->email('email')
            ->telefon('telefon')
            ->dataNaixement('data_naixement', self::EDAT_MINIMA);
        return ($extra === null ? $validador : $extra($validador))->valida();
    }

    private function comprovaEmailLliure(string $email, int $exceptuant = 0): void
    {
        $altre = $this->usuaris->cercaPerEmail($email);
        if ($altre !== null && $altre['id_usuari'] !== $exceptuant) {
            throw AppException::validacio(['email' => 'Ja hi ha un compte amb aquest correu.']);
        }
    }
}
