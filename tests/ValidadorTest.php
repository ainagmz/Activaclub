<?php
declare(strict_types=1);

namespace ActivaClub\Tests;

use ActivaClub\Negoci\AppException;
use ActivaClub\Negoci\Validador;
use PHPUnit\Framework\TestCase;

final class ValidadorTest extends TestCase
{
    public function testSanejaEspaisICaractersDeControl(): void
    {
        self::assertSame('Ioga suau', Validador::saneja("  Ioga \t  suau\x00\x07 "));
        self::assertSame("línia 1\nlínia 2", Validador::saneja("línia 1\r\nlínia 2"));
        self::assertSame('', Validador::saneja(['no', 'és', 'text']));
    }

    public function testDescartaElsCampsNoDemanats(): void
    {
        $net = (new Validador(['nom' => 'Marta', 'rol' => 'admin']))->text('nom', 1, 50)->valida();
        self::assertSame(['nom' => 'Marta'], $net);
    }

    public function testRetornaTotsElsErrorsAlhora(): void
    {
        try {
            (new Validador(['email' => 'no-es-un-correu', 'places' => '-3']))
                ->text('nom', 1, 50)->email('email')->enter('places', 1, 100)->valida();
            self::fail('Hauria d\'haver llançat una excepció');
        } catch (AppException $e) {
            self::assertSame(422, $e->codiHttp);
            self::assertSame(['nom', 'email', 'places'], array_keys($e->errors));
        }
    }

    public function testEdatMinima(): void
    {
        $avui = new \DateTimeImmutable('today');
        $just = $avui->modify('-16 years')->format('Y-m-d');
        self::assertSame(['d' => $just], (new Validador(['d' => $just]))->dataNaixement('d', 16)->valida());

        $this->expectException(AppException::class);
        (new Validador(['d' => $avui->modify('-16 years +1 day')->format('Y-m-d')]))->dataNaixement('d', 16)->valida();
    }

    public function testRebutjaValorsDolents(): void
    {
        $casos = [
            'data impossible' => fn (Validador $v) => $v->dataNaixement('x', 16),
            'hora impossible' => fn (Validador $v) => $v->hora('x'),
            'import negatiu' => fn (Validador $v) => $v->decimal('x', 0, 100),
            'contrasenya curta' => fn (Validador $v) => $v->contrasenya('x'),
            'telèfon amb lletres' => fn (Validador $v) => $v->telefon('x'),
        ];
        $valors = ['2000-02-31', '25:00', '-1', '1234567', '600abc111'];
        foreach (array_keys($casos) as $i => $nom) {
            try {
                $casos[$nom](new Validador(['x' => $valors[$i]]))->valida();
                self::fail("S'ha acceptat: $nom");
            } catch (AppException $e) {
                self::assertArrayHasKey('x', $e->errors, $nom);
            }
        }
    }
}
