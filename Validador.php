<?php
declare(strict_types=1);

namespace ActivaClub\Negoci;

use DateTimeImmutable;

/**
 * Saneja i valida les dades que arriben a la capa de negoci.
 * Només retorna els camps que s'han demanat: qualsevol altre (p. ex. «rol») es descarta.
 */
final class Validador
{
    /** @var array<string, string> */
    private array $errors = [];
    /** @var array<string, mixed> */
    private array $net = [];

    /** @param array<string, mixed> $dades */
    public function __construct(private readonly array $dades)
    {
    }

    /** Treu caràcters de control i espais sobrers. */
    public static function saneja(mixed $valor): string
    {
        if (!is_scalar($valor)) {
            return '';
        }
        $text = mb_scrub((string) $valor, 'UTF-8');
        $text = preg_replace('/[^\P{C}\n]+/u', '', $text) ?? '';   // conserva els salts de línia
        return trim(preg_replace('/[ \t]+/u', ' ', $text) ?? '');
    }

    public function text(string $camp, int $min, int $max, bool $obligatori = true): self
    {
        $valor = self::saneja($this->dades[$camp] ?? '');
        if ($valor === '') {
            return $this->buit($camp, $obligatori);
        }
        $llargada = mb_strlen($valor);
        if ($llargada < $min || $llargada > $max) {
            return $this->error($camp, $min > 1 ? "Ha de tenir entre $min i $max caràcters." : "Ha de tenir com a màxim $max caràcters.");
        }
        return $this->desa($camp, $valor);
    }

    public function email(string $camp): self
    {
        $valor = mb_strtolower(self::saneja($this->dades[$camp] ?? ''));
        if ($valor === '') {
            return $this->buit($camp, true);
        }
        if (mb_strlen($valor) > 120 || filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            return $this->error($camp, 'Escriu un correu vàlid, per exemple nom@domini.cat.');
        }
        return $this->desa($camp, $valor);
    }

    public function telefon(string $camp): self
    {
        $valor = str_replace([' ', '-', '.'], '', self::saneja($this->dades[$camp] ?? ''));
        if ($valor === '') {
            return $this->buit($camp, false);
        }
        if (preg_match('/^\+?\d{9,14}$/', $valor) !== 1) {
            return $this->error($camp, 'Escriu un telèfon vàlid, amb un mínim de 9 xifres.');
        }
        return $this->desa($camp, $valor);
    }

    public function enter(string $camp, int $min, int $max): self
    {
        $valor = filter_var(self::saneja($this->dades[$camp] ?? ''), FILTER_VALIDATE_INT);
        if ($valor === false || $valor < $min || $valor > $max) {
            return $this->error($camp, "Ha de ser un nombre enter entre $min i $max.");
        }
        return $this->desa($camp, $valor);
    }

    public function decimal(string $camp, float $min, float $max): self
    {
        $text = str_replace(',', '.', self::saneja($this->dades[$camp] ?? ''));
        if (preg_match('/^\d{1,6}(\.\d{1,2})?$/', $text) !== 1 || (float) $text < $min || (float) $text > $max) {
            return $this->error($camp, "Ha de ser un import entre $min i $max, amb dos decimals com a màxim.");
        }
        return $this->desa($camp, $text);
    }

    public function hora(string $camp): self
    {
        $valor = substr(self::saneja($this->dades[$camp] ?? ''), 0, 5);
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $valor) !== 1) {
            return $this->error($camp, 'Escriu una hora vàlida, per exemple 18:30.');
        }
        return $this->desa($camp, $valor);
    }

    public function dataNaixement(string $camp, int $edatMinima): self
    {
        $valor = self::saneja($this->dades[$camp] ?? '');
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if ($data === false || $data->format('Y-m-d') !== $valor) {
            return $this->error($camp, 'Escriu una data vàlida.');
        }
        $avui = new DateTimeImmutable('today');
        if ($data > $avui || $data < $avui->modify('-120 years')) {
            return $this->error($camp, 'Revisa la data de naixement.');
        }
        if ($data > $avui->modify("-$edatMinima years")) {
            return $this->error($camp, "Cal tenir com a mínim $edatMinima anys.");
        }
        return $this->desa($camp, $valor);
    }

    public function contrasenya(string $camp): self
    {
        // No se saneja: cada caràcter compta. bcrypt només llegeix els primers 72 bytes.
        $valor = $this->dades[$camp] ?? '';
        if (!is_string($valor) || mb_strlen($valor) < 8) {
            return $this->error($camp, 'Ha de tenir com a mínim 8 caràcters.');
        }
        if (strlen($valor) > 72) {
            return $this->error($camp, 'És massa llarga (màxim 72 caràcters).');
        }
        return $this->desa($camp, $valor);
    }

    public function boolea(string $camp): self
    {
        return $this->desa($camp, filter_var($this->dades[$camp] ?? false, FILTER_VALIDATE_BOOLEAN));
    }

    /** @param list<string> $opcions */
    public function opcio(string $camp, array $opcions): self
    {
        $valor = self::saneja($this->dades[$camp] ?? '');
        return in_array($valor, $opcions, true) ? $this->desa($camp, $valor) : $this->error($camp, 'Tria una opció de la llista.');
    }

    /**
     * Retorna les dades netes o llança una excepció amb tots els errors alhora.
     *
     * @return array<string, mixed>
     */
    public function valida(): array
    {
        if ($this->errors !== []) {
            throw AppException::validacio($this->errors);
        }
        return $this->net;
    }

    private function desa(string $camp, mixed $valor): self
    {
        $this->net[$camp] = $valor;
        return $this;
    }

    private function error(string $camp, string $missatge): self
    {
        $this->errors[$camp] = $missatge;
        return $this;
    }

    private function buit(string $camp, bool $obligatori): self
    {
        return $obligatori ? $this->error($camp, 'Aquest camp és obligatori.') : $this->desa($camp, null);
    }
}
