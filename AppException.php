<?php
declare(strict_types=1);

namespace ActivaClub\Negoci;

use RuntimeException;

/** Error previst: el missatge és segur i es pot mostrar a la persona usuària. */
class AppException extends RuntimeException
{
    /** @param array<string, string> $errors missatge per a cada camp del formulari */
    public function __construct(string $missatge, public readonly int $codiHttp = 400, public readonly array $errors = [])
    {
        parent::__construct($missatge);
    }

    /** @param array<string, string> $errors */
    public static function validacio(array $errors): self
    {
        return new self('Revisa els camps marcats.', 422, $errors);
    }

    public static function noTrobat(string $missatge): self
    {
        return new self($missatge, 404);
    }

    public static function conflicte(string $missatge): self
    {
        return new self($missatge, 409);
    }
}
