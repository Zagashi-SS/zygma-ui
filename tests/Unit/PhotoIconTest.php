<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * La cara de `<x-zygma-photo>` sin foto: la silueta es de una persona, y el
 * logotipo de un banco o de una tienda pide su propio dibujo (`icon`).
 */
class PhotoIconTest extends TestCase
{
    private const BANCO = '<svg data-prueba="banco"></svg>';

    // La cabeza de la silueta, lucide-user.
    private const SILUETA = '<circle cx="12" cy="7" r="4"/>';

    public function test_el_icono_reemplaza_a_la_silueta(): void
    {
        $html = Blade::render('<x-zygma-photo wire:model="logo" shape="square" :icon="$i" />', ['i' => new HtmlString(self::BANCO)]);

        $this->assertStringContainsString('data-prueba="banco"', $html);
        $this->assertStringNotContainsString(self::SILUETA, $html);
    }

    public function test_el_icono_gana_a_la_inicial_como_en_el_avatar(): void
    {
        $html = Blade::render('<x-zygma-photo wire:model="logo" record="Banorte" :icon="$i" />', ['i' => new HtmlString(self::BANCO)]);

        $this->assertStringContainsString('data-prueba="banco"', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*B\s*</', $html);
    }

    /**
     * Con `card` la cara es la tarjeta, sin silueta ni inicial: el icon
     * reemplaza su contorno. Antes de DUI-94, un `svg()` en `:icon` caía en
     * los atributos y la vista tronaba con `trim()`.
     */
    public function test_con_card_el_icono_reemplaza_el_contorno_de_tarjeta(): void
    {
        $contorno = '<rect width="20" height="14" x="2" y="5" rx="2"/>';

        $html = Blade::render('<x-zygma-photo wire:model="cardImage" shape="card" :icon="$i" />', ['i' => new HtmlString(self::BANCO)]);
        $this->assertStringContainsString('data-prueba="banco"', $html);
        $this->assertStringNotContainsString($contorno, $html);

        $this->assertStringContainsString('&lt;b&gt;', Blade::render('<x-zygma-photo wire:model="cardImage" shape="card" icon="<b>x</b>" />'));
        $this->assertStringContainsString($contorno, Blade::render('<x-zygma-photo wire:model="cardImage" shape="card" />'));
    }

    public function test_sin_icono_siguen_la_silueta_y_la_inicial(): void
    {
        $this->assertStringContainsString(self::SILUETA, Blade::render('<x-zygma-photo wire:model="foto" icon="" />'));
        $this->assertMatchesRegularExpression('/>\s*A\s*</', Blade::render('<x-zygma-photo wire:model="foto" record="Ana" />'));
    }
}
