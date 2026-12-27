<?php
declare(strict_types=1);

// Front controller de l'API REST: totes les peticions a /api/* entren per aquí.

use ActivaClub\Api\Peticio;
use ActivaClub\Api\Router;
use ActivaClub\Api\Sessio;
use ActivaClub\Negoci\AppException;
use ActivaClub\Negoci\AuthServei;

require __DIR__ . '/../src/autoload.php';

ini_set('display_errors', '0');     // els errors tècnics van al registre, no a la pantalla
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    Sessio::obre();
    $id = Sessio::idUsuari();
    $usuari = $id === null ? null : (new AuthServei())->usuariActiu($id);
    if ($id !== null && $usuari === null) {
        Sessio::tanca();            // compte desactivat amb la sessió oberta
    }

    $peticio = Peticio::actual($usuari);
    if ($peticio->metode !== 'GET') {
        Sessio::comprovaCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
    $codi = 200;
    $resposta = (new Router())->despatxa($peticio);
    if ($peticio->metode === 'POST' && $peticio->ruta !== 'sessio') {
        $codi = 201;
    }
} catch (AppException $e) {
    $codi = $e->codiHttp;
    $resposta = ['missatge' => $e->getMessage(), 'errors' => (object) $e->errors];
    if ($codi === 403 && !Sessio::csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        $resposta['csrf'] = Sessio::csrf();     // el client pot tornar-ho a provar amb el testimoni nou
    }
} catch (PDOException $e) {
    error_log('[ActivaClub] ' . $e->getMessage());
    // 23000 = s'ha violat una clau única o forana (p. ex. dues peticions simultànies)
    [$codi, $missatge] = $e->getCode() === '23000'
        ? [409, 'Aquesta operació entra en conflicte amb dades que ja existeixen.']
        : [503, 'Ara mateix no podem accedir a les dades. Torna-ho a provar d\'aquí a una estona.'];
    $resposta = ['missatge' => $missatge];
} catch (Throwable $e) {
    error_log('[ActivaClub] ' . $e);
    $codi = 500;
    $resposta = ['missatge' => 'Hi ha hagut un error inesperat. Torna-ho a provar.'];
}

http_response_code($codi);
echo json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
