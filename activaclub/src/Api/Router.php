<?php
declare(strict_types=1);

namespace ActivaClub\Api;

use ActivaClub\Negoci\AppException;

/** Relaciona cada verb i ruta amb un controlador i amb el rol que hi pot accedir. */
final class Router
{
    /** @var list<array{string, string, string, array{class-string, string}}> verb, ruta, rol mínim, acció */
    private const RUTES = [
        ['GET',    'sessio',                        'tothom', [SessioController::class, 'mostra']],
        ['POST',   'sessio',                        'tothom', [SessioController::class, 'inicia']],
        ['DELETE', 'sessio',                        'tothom', [SessioController::class, 'tanca']],

        ['POST',   'usuaris',                       'tothom', [UsuariController::class, 'registra']],
        ['GET',    'usuaris',                       'admin',  [UsuariController::class, 'llista']],
        ['GET',    'usuaris/{id}',                  'admin',  [UsuariController::class, 'mostra']],
        ['PUT',    'usuaris/{id}',                  'admin',  [UsuariController::class, 'actualitza']],
        ['PUT',    'perfil',                        'soci',   [UsuariController::class, 'actualitzaPerfil']],
        ['PUT',    'perfil/contrasenya',            'soci',   [UsuariController::class, 'canviaContrasenya']],

        ['GET',    'activitats',                    'tothom', [ActivitatController::class, 'llista']],
        ['GET',    'activitats/{id}',               'tothom', [ActivitatController::class, 'mostra']],
        ['POST',   'activitats',                    'admin',  [ActivitatController::class, 'crea']],
        ['PUT',    'activitats/{id}',               'admin',  [ActivitatController::class, 'actualitza']],
        ['DELETE', 'activitats/{id}',               'admin',  [ActivitatController::class, 'elimina']],

        ['GET',    'installacions',                 'tothom', [InstallacioController::class, 'llista']],
        ['GET',    'installacions/{id}',            'admin',  [InstallacioController::class, 'mostra']],
        ['POST',   'installacions',                 'admin',  [InstallacioController::class, 'crea']],
        ['PUT',    'installacions/{id}',            'admin',  [InstallacioController::class, 'actualitza']],
        ['DELETE', 'installacions/{id}',            'admin',  [InstallacioController::class, 'elimina']],

        ['GET',    'inscripcions/meves',            'soci',   [InscripcioController::class, 'meves']],
        ['POST',   'activitats/{id}/inscripcio',    'soci',   [InscripcioController::class, 'inscriu']],
        ['DELETE', 'activitats/{id}/inscripcio',    'soci',   [InscripcioController::class, 'donaDeBaixa']],
        ['GET',    'activitats/{id}/inscripcions',  'admin',  [InscripcioController::class, 'persones']],
        ['DELETE', 'inscripcions/{id}',             'admin',  [InscripcioController::class, 'cancella']],
    ];

    /** @return array<string, mixed> */
    public function despatxa(Peticio $peticio): array
    {
        $rutaExisteix = false;
        foreach (self::RUTES as [$metode, $ruta, $rol, [$controlador, $accio]]) {
            $patro = '#^' . str_replace('{id}', '(\d{1,9})', $ruta) . '$#';
            if (preg_match($patro, $peticio->ruta, $trobat) !== 1) {
                continue;
            }
            $rutaExisteix = true;
            if ($metode === $peticio->metode) {
                $this->autoritza($rol, $peticio);
                return (new $controlador())->$accio($peticio, (int) ($trobat[1] ?? 0));
            }
        }
        throw $rutaExisteix
            ? new AppException('Aquesta operació no està permesa.', 405)
            : AppException::noTrobat('Aquesta adreça de l\'API no existeix.');
    }

    /** Autorització per codi: s'executa abans de cridar cap controlador. */
    private function autoritza(string $rol, Peticio $peticio): void
    {
        if ($rol === 'tothom') {
            return;
        }
        if ($peticio->usuari === null) {
            throw new AppException('Has d\'iniciar la sessió.', 401);
        }
        if ($rol === 'admin' && !$peticio->esAdmin()) {
            throw new AppException('No tens permís per fer aquesta operació.', 403);
        }
    }
}
