<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Las hojas y los scripts de las piezas van con `@assets` (DUI-65): Livewire
 * los sube al `<head>` en la primera carga y los conserva entre renders. Con
 * `@once` se pintaban donde caía la primera pieza, y eso rompía dos cosas.
 * Dentro de un componente de Livewire, el árbol cambiaba entre la carga y el
 * repintado, y el morph se llevaba el foco. Y una pieza fuera del componente
 * perdía su estilo cuando el componente se repintaba sin la suya.
 *
 * Livewire mete esos `@assets` en el `<head>` con un `preg_replace`, que se
 * come las `\` y trata `$1` como referencia. Lo que pasa por ahí no puede
 * llevar ninguna de las dos, ya servido (sin comentarios).
 */
class AssetsEnElHeadTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function servidosPorAssets(): array
    {
        $claves = [];
        foreach (glob(__DIR__.'/../../resources/views/{components,parts}/**/*.blade.php', GLOB_BRACE) ?: [] as $vista) {
            preg_match_all("/@assets\s*<(?:script|style)>\{!! app\('zygma-ui\.([a-z-]+)'\) !!\}/", (string) file_get_contents($vista), $m);
            $claves = [...$claves, ...$m[1]];
        }
        foreach (glob(__DIR__.'/../../resources/views/{components,parts}/*.blade.php', GLOB_BRACE) ?: [] as $vista) {
            preg_match_all("/@assets\s*<(?:script|style)>\{!! app\('zygma-ui\.([a-z-]+)'\) !!\}/", (string) file_get_contents($vista), $m);
            $claves = [...$claves, ...$m[1]];
        }

        return collect($claves)->unique()->sort()->mapWithKeys(fn (string $c): array => [$c => [$c]])->all();
    }

    #[DataProvider('servidosPorAssets')]
    public function test_lo_que_va_por_assets_no_lleva_barras_ni_dolares(string $clave): void
    {
        $servido = app("zygma-ui.$clave");

        // En el reemplazo de `preg_replace` solo cuentan tres cosas: `\\`, que
        // queda en una barra; una barra seguida de un dígito, y `$n` o `${n}`,
        // que son referencias. Una `\s`, un `\n` o una plantilla `${1 - n}` pasan
        // intactos.
        $this->assertStringNotContainsString('\\\\', $servido, "zygma-ui.$clave lleva «\\\\»: Livewire lo deja en una barra al subirlo al head");
        $this->assertDoesNotMatchRegularExpression('/\\\\\d/', $servido, "zygma-ui.$clave lleva una barra con un dígito: Livewire la toma por referencia");
        $this->assertDoesNotMatchRegularExpression('/\$\d|\$\{\d+\}/', $servido, "zygma-ui.$clave lleva un \$n: Livewire lo toma por referencia");
    }

    /**
     * Ninguna pieza vuelve a inyectar su hoja con `@once`. Sin Livewire, como
     * en estas pruebas, `@assets` se porta como `@once` y la hoja sale en
     * línea; con él, va al head. Lo que se vigila es el fuente.
     */
    public function test_ninguna_pieza_inyecta_su_hoja_con_once(): void
    {
        foreach (glob(__DIR__.'/../../resources/views/components/{,*/}*.blade.php', GLOB_BRACE) ?: [] as $vista) {
            $this->assertDoesNotMatchRegularExpression("/@once(\\('[^']*'\\))?\\s*<style>\\{!! app\\('zygma-ui\\./", (string) file_get_contents($vista), basename($vista).' inyecta su hoja con @once');
        }
    }

    /** Una hoja compartida va una vez aunque la usen varias piezas. */
    public function test_la_hoja_compartida_va_una_vez(): void
    {
        $html = Blade::render('<x-zygma-input label="Nombre" /><x-zygma-color label="Color" /><x-zygma-group>a</x-zygma-group><x-zygma-segmented :options="[1 => \'x\']" />');

        $this->assertSame(1, substr_count($html, app('zygma-ui.input-styles')));
        $this->assertSame(1, substr_count($html, app('zygma-ui.group-styles')));
    }

    /**
     * Fuera de un componente, Livewire guarda los `@assets` en un arreglo
     * estático que solo vacía en sus pruebas de componentes: dos peticiones en
     * el mismo proceso heredaban las hojas de la anterior (lo vio ZYGMADOCS con
     * la paleta en su /login). El proveedor lo vacía al terminar la petición.
     */
    public function test_al_terminar_la_peticion_vacia_el_estado_de_livewire(): void
    {
        $livewire = new class
        {
            public int $vaciado = 0;

            public function flushState(): void
            {
                $this->vaciado++;
            }
        };
        $this->app->instance('livewire', $livewire);

        $this->app->terminate();

        $this->assertSame(1, $livewire->vaciado);
    }
}
