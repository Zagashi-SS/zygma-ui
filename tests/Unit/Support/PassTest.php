<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit\Support;

use Zygma\Ui\Support\Pass;
use Zygma\Ui\Tests\TestCase;

class PassTest extends TestCase
{
    public function test_la_mrz_son_dos_lineas_de_treinta_sin_acentos_ni_espacios(): void
    {
        [$first, $second] = Pass::mrz('Sandbox', 'Juana Ejémplo', '3987 1634 951', 'Developer', '2026');

        $this->assertSame('P<SANDBOX<<JUANA<EJEMPLO<<<<<<', $first);
        $this->assertSame('39871634951<DEVELOPE<2026<<<<<', $second);
        $this->assertSame(30, strlen($first));
        $this->assertSame(30, strlen($second));
    }

    public function test_la_mrz_recorta_lo_que_no_cabe(): void
    {
        [$first] = Pass::mrz('Una marca con un nombre larguísimo', 'Alguien', null, null, null);

        $this->assertSame(30, strlen($first));
        $this->assertStringStartsWith('P<UNA<MARCA<CON<UN<NOMBRE<LARG', $first);
    }

    public function test_el_monograma_son_dos_letras(): void
    {
        $this->assertSame('KE', Pass::monogram('Keshav'));
        $this->assertSame('AJ', Pass::monogram('A. Jacome'));
        $this->assertSame('MG', Pass::monogram('maría garcía'));
        $this->assertSame('?', Pass::monogram(''));
        $this->assertSame('?', Pass::monogram(null));
    }

    public function test_el_qr_sale_sin_fondo_y_en_el_color_del_texto(): void
    {
        $svg = Pass::qr('https://example.test');

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('width="100%" height="100%" fill="currentColor"', $svg);
        $this->assertStringNotContainsString('#ffffff', $svg);
        $this->assertStringNotContainsString('#000000', $svg);
        $this->assertNull(Pass::qr(null));
        $this->assertNull(Pass::qr('  '));
    }
}
