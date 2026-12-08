<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * El paquete lleva su propia documentación para agentes, que Boost recoge al
 * instalarlo: un guideline que se carga siempre y una skill que se activa a
 * demanda.
 *
 * Esa documentación no la lee nadie con los ojos, así que se pudre en
 * silencio: un componente nuevo que no entra en la lista simplemente no
 * existe para el agente. Estos casos son quien la mira.
 */
class DocumentacionParaAgentesTest extends TestCase
{
    private const GUIDELINE = __DIR__.'/../../resources/boost/guidelines/core.blade.php';

    private const SKILL = __DIR__.'/../../resources/boost/skills/zygma-ui-components/SKILL.md';

    /**
     * Todos los componentes publicados, como se escriben en una vista.
     *
     * @return list<string>
     */
    private function componentes(): array
    {
        $base = __DIR__.'/../../resources/views/components';
        $nombres = [];

        foreach (glob($base.'/*.blade.php') ?: [] as $archivo) {
            $nombres[] = basename($archivo, '.blade.php');
        }

        // Un subcomponente se escribe con punto: `zygma-card/back` es
        // `<x-zygma-card.back>`. Las caras del pase quedan fuera: son piezas
        // internas que elige el prop `style`, no una API.
        foreach (glob($base.'/*/back.blade.php') ?: [] as $archivo) {
            $nombres[] = basename(dirname($archivo)).'.back';
        }

        sort($nombres);

        return $nombres;
    }

    public function test_el_guideline_lista_todos_los_componentes(): void
    {
        $guideline = (string) file_get_contents(self::GUIDELINE);

        foreach ($this->componentes() as $nombre) {
            $this->assertStringContainsString(
                "<x-{$nombre}",
                $guideline,
                "El guideline no menciona <x-{$nombre}>, así que para un agente ese componente no existe."
            );
        }
    }

    /**
     * El guideline se carga en cada turno, así que cada línea se paga siempre.
     * El tope no es una cifra sagrada: es el aviso de que lo que crece debería
     * estar en la skill, que solo se carga cuando hace falta.
     */
    public function test_el_guideline_se_mantiene_corto(): void
    {
        $lineas = count(file(self::GUIDELINE) ?: []);

        $this->assertLessThanOrEqual(45, $lineas, "El guideline tiene {$lineas} líneas. Lo que sobre va a la skill.");
    }

    /**
     * El guideline es un Blade, y documentar Blade dentro de Blade tiene una
     * trampa que ya ha mordido tres veces: el compilador reconoce sus propias
     * directivas y sus etiquetas de componente en la prosa. `@once` escrito
     * en una frase abre un bloque; `<x-zygma-select>` escrito en un ejemplo es
     * una llamada sin cerrar. Las dos rompen el archivo entero, y el fallo
     * solo aparece cuando alguien instala el paquete.
     */
    public function test_el_guideline_compila_como_blade(): void
    {
        $salida = Blade::render((string) file_get_contents(self::GUIDELINE));

        // Lo de dentro del bloque literal llega intacto…
        $this->assertStringContainsString('<x-zygma-select />', $salida);
        // …y lo de la prosa llega como texto, no como directiva ejecutada.
        $this->assertStringContainsString('`@once`', $salida);
        $this->assertStringContainsString('`@props`', $salida);
    }

    public function test_la_skill_declara_su_nombre_y_cuando_activarse(): void
    {
        $skill = (string) file_get_contents(self::SKILL);

        $this->assertSame(1, preg_match('/^---\n(.*?)\n---\n/s', $skill, $frontmatter));
        $this->assertStringContainsString('name: zygma-ui-components', $frontmatter[1]);
        $this->assertStringContainsString('description:', $frontmatter[1]);

        // La descripción es el puntero: si no nombra los componentes, el
        // agente no sabe cuándo abrirla y la skill no se activa nunca.
        foreach (['x-zygma-select', 'x-zygma-card', 'x-zygma-pass'] as $disparador) {
            $this->assertStringContainsString($disparador, $frontmatter[1]);
        }
    }

    /**
     * El contrato con el tema tiene dos mitades y esta es la que se olvida.
     *
     * Las custom properties las vigila el caso de abajo. Pero las vistas usan
     * además utilidades de Tailwind —`text-content`, `bg-warning/10`— que solo
     * existen si la aplicación declara esos nombres con `@theme inline`. No
     * son valores con respaldo: son clases que se generan o no se generan, y
     * si no, el componente sale sin estilo.
     *
     * Mudar un componente que traiga un color nuevo pone esto en rojo, en vez
     * de dejar el descubrimiento para el día en que alguien lo instale.
     */
    public function test_la_skill_documenta_todos_los_colores_de_tailwind_que_las_vistas_usan(): void
    {
        $skill = (string) file_get_contents(self::SKILL);
        $usados = [];

        // Los nombres del tema son un conjunto cerrado: lo que la aplicación
        // expone en su `@theme inline`. Acotar por ese prefijo evita tener que
        // distinguir `text-content` de `text-xs` o de `stroke-width`.
        $familias = 'content|line|panel|canvas|success|warning|danger|info|primary';
        $utilidades = 'bg|text|border|ring|outline|divide|from|to|via|fill|stroke|placeholder|accent|caret|decoration|shadow';

        foreach ($this->vistas() as $vista) {
            preg_match_all(
                "/(?<![\w-])(?:{$utilidades})-(({$familias})(?:-[a-z0-9]+)?)(?![a-z-])/",
                $vista,
                $encontrados
            );
            $usados = [...$usados, ...$encontrados[1]];
        }

        $usados = array_unique($usados);
        $this->assertNotEmpty($usados);

        foreach ($usados as $color) {
            // La escala numérica se documenta entera, como `primary-*`.
            $buscado = preg_replace('/-\d+$/', '-*', $color);

            $this->assertStringContainsString(
                (string) $buscado,
                $skill,
                "Las vistas usan la utilidad `{$color}` y la skill no documenta ese nombre en el contrato con el tema."
            );
        }
    }

    /**
     * @return list<string>
     */
    private function vistas(): array
    {
        $contenidos = [];
        $arbol = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(__DIR__.'/../../resources/views')
        );

        foreach ($arbol as $archivo) {
            if ($archivo->isDir() || ! str_ends_with($archivo->getFilename(), '.blade.php')) {
                continue;
            }

            // Los comentarios se descartan: el del select nombra
            // `dark:bg-dark-700` y `text-gray-400` para explicar por qué el
            // componente existe, y eso no es una dependencia.
            $contenidos[] = (string) preg_replace(
                '/\{\{--.*?--\}\}/s',
                '',
                (string) file_get_contents($archivo->getRealPath())
            );
        }

        return $contenidos;
    }

    /**
     * El contrato de tokens es lo primero que se rompe al instalar el paquete
     * en un proyecto nuevo. Si el CSS empieza a leer un token que la skill no
     * documenta, quien lo instale se queda sin saber qué le falta.
     */
    public function test_la_skill_documenta_todos_los_tokens_que_el_css_consume(): void
    {
        $skill = (string) file_get_contents(self::SKILL);
        $tokens = [];

        foreach (glob(__DIR__.'/../../resources/css/*.css') ?: [] as $hoja) {
            preg_match_all('/var\((--ui-[a-z0-9-]+)/', (string) file_get_contents($hoja), $encontrados);
            $tokens = [...$tokens, ...$encontrados[1]];
        }

        $tokens = array_unique($tokens);
        $this->assertNotEmpty($tokens);

        foreach ($tokens as $token) {
            $this->assertStringContainsString(
                $token,
                $skill,
                "El CSS del paquete consume {$token} y la skill no lo documenta."
            );
        }
    }

    /**
     * La skill promete que cada token lleva valor de respaldo: si el tema no
     * lo define, el componente deja de seguirlo pero no se rompe. Seis hojas
     * no lo cumplían, y sin `--ui-content-subtle` el dibujo de un vacío
     * desaparecía entero (DUI-67).
     */
    public function test_cada_token_lleva_su_respaldo(): void
    {
        foreach (glob(__DIR__.'/../../resources/css/*.css') ?: [] as $hoja) {
            preg_match_all('/var\((--ui-[a-z0-9-]+)\)/', (string) file_get_contents($hoja), $sinRespaldo);
            $this->assertSame([], array_values(array_unique($sinRespaldo[1])), basename($hoja).' lee tokens sin respaldo');
        }
    }

    /** Un mismo token, un mismo respaldo: el acento tenía tres. */
    public function test_el_acento_tiene_un_solo_respaldo(): void
    {
        $respaldos = [];
        foreach (glob(__DIR__.'/../../resources/css/*.css') ?: [] as $hoja) {
            preg_match_all('/var\(--ui-primary-500,\s*([^)]+)\)/', (string) file_get_contents($hoja), $m);
            $respaldos = [...$respaldos, ...array_map('trim', $m[1])];
        }

        $this->assertSame(['#c44000'], array_values(array_unique($respaldos)));
    }
}
