<?php
declare(strict_types=1);

namespace ActivaClub\Negoci;

use ActivaClub\Dades\UsuariDAO;

/** Regles d'autenticació. No sap res de sessions ni d'HTTP. */
final class AuthServei
{
    // Hash vàlid d'una contrasenya aleatòria. Serveix per fer la mateixa feina quan el correu no existeix.
    private const HASH_FICTICI = '$2y$10$2KMcZXjc9PRAc.WYGq/EU.gKQPWPhFos7y3bw2J.Be.B0BQulhC0O';

    private UsuariDAO $usuaris;

    public function __construct(?UsuariDAO $usuaris = null)
    {
        $this->usuaris = $usuaris ?? new UsuariDAO();
    }

    /** @return array<string, mixed> la persona usuària, sense el hash */
    public function iniciaSessio(mixed $email, mixed $contrasenya): array
    {
        $usuari = $this->usuaris->cercaPerEmail(mb_strtolower(Validador::saneja($email)));
        $hash = $usuari['password_hash'] ?? self::HASH_FICTICI;

        $correcta = password_verify(is_string($contrasenya) ? $contrasenya : '', $hash);

        // Mateix missatge en tots els casos: no revelem si el correu existeix
        if ($usuari === null || !$correcta || !$usuari['actiu']) {
            throw new AppException('El correu o la contrasenya no són correctes.', 401);
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->usuaris->canviaContrasenya($usuari['id_usuari'], password_hash($contrasenya, PASSWORD_DEFAULT));
        }
        unset($usuari['password_hash']);
        return $usuari;
    }

    /**
     * Torna a llegir la persona a cada petició: si l'administració la desactiva
     * o li canvia el rol, té efecte immediatament encara que tingui la sessió oberta.
     *
     * @return array<string, mixed>|null
     */
    public function usuariActiu(int $id): ?array
    {
        $usuari = $this->usuaris->cerca($id);
        return $usuari !== null && $usuari['actiu'] ? $usuari : null;
    }
}
