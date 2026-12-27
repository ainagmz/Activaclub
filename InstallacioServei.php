<?php
declare(strict_types=1);

namespace ActivaClub\Negoci;

use ActivaClub\Dades\InstallacioDAO;

/** Regles sobre les instal·lacions. */
final class InstallacioServei
{
    private InstallacioDAO $installacions;

    public function __construct(?InstallacioDAO $installacions = null)
    {
        $this->installacions = $installacions ?? new InstallacioDAO();
    }

    /** @return list<array<string, mixed>> */
    public function llista(): array
    {
        return $this->installacions->llista();
    }

    /** @return array<string, mixed> */
    public function obte(int $id): array
    {
        return $this->installacions->cerca($id) ?? throw AppException::noTrobat('Aquesta instal·lació no existeix.');
    }

    /** @param array<string, mixed> $dades */
    public function crea(array $dades): int
    {
        return $this->installacions->crea($this->valida($dades));
    }

    /** @param array<string, mixed> $dades */
    public function actualitza(int $id, array $dades): void
    {
        $this->obte($id);
        $net = $this->valida($dades, $id);
        $maxim = $this->installacions->maximPlacesOfertes($id);
        if ($net['capacitat'] < $maxim) {
            throw AppException::validacio(['capacitat' => "S'hi fa una activitat de $maxim places: la capacitat no pot ser inferior."]);
        }
        $this->installacions->actualitza($id, $net);
    }

    public function elimina(int $id): void
    {
        $this->obte($id);
        $activitats = $this->installacions->numActivitats($id);
        if ($activitats > 0) {
            throw AppException::conflicte("No es pot esborrar: hi ha $activitats activitats en aquesta instal·lació. Mou-les o esborra-les abans.");
        }
        $this->installacions->elimina($id);
    }

    /**
     * @param array<string, mixed> $dades
     * @return array<string, mixed>
     */
    private function valida(array $dades, int $id = 0): array
    {
        $net = (new Validador($dades))
            ->text('nom', 2, 80)
            ->text('tipus', 2, 40)
            ->enter('capacitat', 1, 1000)
            ->text('ubicacio', 1, 120, false)
            ->valida();
        if ($this->installacions->existeixNom($net['nom'], $id)) {
            throw AppException::validacio(['nom' => 'Ja hi ha una instal·lació amb aquest nom.']);
        }
        return $net;
    }
}
