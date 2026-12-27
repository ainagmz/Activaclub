<?php
declare(strict_types=1);

namespace ActivaClub\Tests;

use ActivaClub\Api\Peticio;
use ActivaClub\Api\Router;
use ActivaClub\Dades\Database;
use ActivaClub\Negoci\ActivitatServei;
use ActivaClub\Negoci\AppException;
use ActivaClub\Negoci\AuthServei;
use ActivaClub\Negoci\InscripcioServei;
use ActivaClub\Negoci\InstallacioServei;
use ActivaClub\Negoci\UsuariServei;
use PHPUnit\Framework\TestCase;

/** Proves d'integració: les regles de negoci contra una base de dades real. */
final class ReglesNegociTest extends TestCase
{
    // Identificadors de database/dades_prova.sql
    private const ADMIN = 1;
    private const MARTA = 2;
    private const IOGA = 1;
    private const FORCA = 3;         // 9 de 10 places ocupades
    private const PADEL = 7;         // completa
    private const FAMILIA = 14;      // sense inscripcions
    private const SALA_POLIVALENT = 1;

    protected function setUp(): void
    {
        $db = Database::getInstance();
        foreach (['schema.sql', 'dades_prova.sql'] as $fitxer) {
            $sql = (string) file_get_contents(__DIR__ . '/../database/' . $fitxer);
            foreach (explode(";\n", $sql) as $sentencia) {
                if (trim($sentencia) !== '') {
                    $db->exec($sentencia);
                }
            }
        }
    }

    /** @param callable(): mixed $accio */
    private function esperaError(int $codi, callable $accio): AppException
    {
        try {
            $accio();
        } catch (AppException $e) {
            self::assertSame($codi, $e->codiHttp, $e->getMessage());
            return $e;
        }
        self::fail("S'esperava un error $codi");
    }

    /** @return array<string, mixed> */
    private function dadesActivitat(string ...$canvis): array
    {
        return $canvis + ['nom' => 'Prova', 'categoria' => 'Cardio', 'id_installacio' => '1', 'dia_setmana' => '7',
            'hora_inici' => '10:00', 'durada_min' => '60', 'places_max' => '10', 'preu_mensual' => '0', 'actiu' => '1'];
    }

    public function testIniciDeSessio(): void
    {
        $auth = new AuthServei();
        $usuari = $auth->iniciaSessio(' MARTA@activaclub.test ', 'SociClub2026');
        self::assertSame('soci', $usuari['rol']);
        self::assertArrayNotHasKey('password_hash', $usuari);

        $dolenta = $this->esperaError(401, fn () => $auth->iniciaSessio('marta@activaclub.test', 'incorrecta'));
        $inexistent = $this->esperaError(401, fn () => $auth->iniciaSessio('ningu@activaclub.test', 'incorrecta'));
        self::assertSame($dolenta->getMessage(), $inexistent->getMessage());
        $this->esperaError(401, fn () => $auth->iniciaSessio("' OR '1'='1", "' OR '1'='1"));
    }

    public function testElRegistreIgnoraElRolIDesaNomesElHash(): void
    {
        $dades = ['nom' => 'Ona', 'cognoms' => 'Pla', 'email' => 'ona@activaclub.test', 'data_naixement' => '2000-01-01',
            'contrasenya' => 'contrasenya-llarga', 'rol' => 'admin'];
        $serveis = new UsuariServei();
        self::assertSame('soci', $serveis->registra($dades)['rol']);
        $hash = Database::getInstance()->query("SELECT password_hash FROM usuaris WHERE email = 'ona@activaclub.test'")->fetchColumn();
        self::assertTrue(password_verify('contrasenya-llarga', $hash));

        $e = $this->esperaError(422, fn () => $serveis->registra($dades));
        self::assertArrayHasKey('email', $e->errors);
    }

    public function testNoEsPodenSuperarLesPlacesNiDuplicar(): void
    {
        $servei = new InscripcioServei();
        $this->esperaError(409, fn () => $servei->inscriu(self::MARTA, self::PADEL));
        $this->esperaError(409, fn () => $servei->inscriu(self::MARTA, self::IOGA));      // ja hi és

        $servei->inscriu(self::MARTA, self::FORCA);                                       // ocupa la darrera plaça
        $this->esperaError(409, fn () => $servei->inscriu(self::ADMIN, self::FORCA));
    }

    public function testBaixaITornadaAInscriureReutilitzenLaFila(): void
    {
        $servei = new InscripcioServei();
        $compta = fn (): int => (int) Database::getInstance()->query('SELECT COUNT(*) FROM inscripcions')->fetchColumn();
        $abans = $compta();
        $servei->donaDeBaixa(self::MARTA, self::IOGA);
        self::assertFalse($servei->estaInscrita(self::MARTA, self::IOGA));
        $this->esperaError(404, fn () => $servei->donaDeBaixa(self::MARTA, self::IOGA));
        $servei->inscriu(self::MARTA, self::IOGA);
        self::assertTrue($servei->estaInscrita(self::MARTA, self::IOGA));
        self::assertSame($abans, $compta());
    }

    public function testReglesDeLesActivitats(): void
    {
        $servei = new ActivitatServei();
        $id = $servei->crea($this->dadesActivitat());
        self::assertSame('Prova', $servei->obte($id)['nom']);

        $casos = [
            'places_max' => ['places_max' => '21'],         // la sala en té 20
            'hora_inici' => ['hora_inici' => '10:30'],      // se solapa amb la que acabem de crear
            'durada_min' => ['hora_inici' => '23:30'],      // acabaria després de mitjanit
            'id_installacio' => ['id_installacio' => '999'],
        ];
        foreach ($casos as $camp => $canvis) {
            $e = $this->esperaError(422, fn () => $servei->crea($this->dadesActivitat(...$canvis)));
            self::assertArrayHasKey($camp, $e->errors);
        }
        $servei->crea($this->dadesActivitat(hora_inici: '11:00'));       // just a continuació: permès
        $servei->actualitza($id, $this->dadesActivitat(nom: 'Prova 2')); // no xoca amb ella mateixa

        $e = $this->esperaError(422, fn () => $servei->actualitza(self::IOGA, $this->dadesActivitat(hora_inici: '16:00', places_max: '2')));
        self::assertArrayHasKey('places_max', $e->errors);
    }

    public function testEsborrarActivitatIInstallacio(): void
    {
        $installacions = new InstallacioServei();
        $this->esperaError(409, fn () => $installacions->elimina(self::SALA_POLIVALENT));
        $nova = $installacions->crea(['nom' => 'Rocòdrom', 'tipus' => 'Pista', 'capacitat' => '8']);
        $installacions->elimina($nova);
        $this->esperaError(404, fn () => $installacions->obte($nova));

        $activitats = new ActivitatServei();
        self::assertSame(9, $activitats->elimina(self::IOGA));
        self::assertSame(0, $activitats->elimina(self::FAMILIA));
    }

    public function testDesactivarUnaPersonaAlliberaPlacesITallaLAcces(): void
    {
        $servei = new UsuariServei();
        $marta = ['nom' => 'Marta', 'cognoms' => 'Vidal', 'email' => 'marta@activaclub.test', 'data_naixement' => '1984-05-20', 'rol' => 'soci', 'actiu' => false];
        self::assertSame(2, $servei->administra(self::MARTA, $marta, self::ADMIN));
        self::assertNull((new AuthServei())->usuariActiu(self::MARTA));
        $this->esperaError(401, fn () => (new AuthServei())->iniciaSessio('marta@activaclub.test', 'SociClub2026'));

        $jordi = ['nom' => 'Jordi', 'email' => 'admin@activaclub.test', 'data_naixement' => '1991-03-12'] + $marta;
        $this->esperaError(409, fn () => $servei->administra(self::ADMIN, $jordi, self::ADMIN));
    }

    public function testAutoritzacioPerRol(): void
    {
        $router = new Router();
        $soci = ['id_usuari' => self::MARTA, 'rol' => 'soci'];
        $admin = ['id_usuari' => self::ADMIN, 'rol' => 'admin'];

        $this->esperaError(401, fn () => $router->despatxa(new Peticio('GET', 'inscripcions/meves')));
        $this->esperaError(403, fn () => $router->despatxa(new Peticio('GET', 'usuaris', [], [], $soci)));
        $this->esperaError(403, fn () => $router->despatxa(new Peticio('DELETE', 'activitats/1', [], [], $soci)));
        $this->esperaError(405, fn () => $router->despatxa(new Peticio('PUT', 'activitats', [], [], $admin)));
        $this->esperaError(404, fn () => $router->despatxa(new Peticio('GET', 'inventat', [], [], $admin)));
        self::assertSame(12, $router->despatxa(new Peticio('GET', 'usuaris', [], [], $admin))['total']);
    }

    public function testElsFiltresNoPermetenInjeccioSql(): void
    {
        $servei = new ActivitatServei();
        self::assertSame(3, $servei->llista(['dia' => '1'], 1, false)['total']);
        self::assertSame(0, $servei->llista(['categoria' => "' OR 1=1 -- "], 1, false)['total']);
        self::assertSame(0, $servei->llista(['cerca' => '%'], 1, false)['total']);
        self::assertSame(13, $servei->llista(['lliures' => '1'], 1, false)['total']);
    }
}
