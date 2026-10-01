<?php

declare(strict_types=1);

use Illuminate\Support\HtmlString;

/*
 * Sustituto de `svg()` de blade-icons para las pruebas: el paquete no lo
 * instala y los componentes sólo lo llaman si existe. Devuelve un `<svg>` con
 * el nombre, que es lo que las pruebas necesitan ver.
 */
if (! function_exists('svg')) {
    /** @param array<string, string> $attributes */
    function svg(string $name, string $class = '', array $attributes = []): HtmlString
    {
        $extra = implode(' ', array_map(fn (string $k, string $v): string => $k.'="'.e($v).'"', array_keys($attributes), $attributes));

        return new HtmlString('<svg data-icono="'.e($name).'" class="'.e($class).'" '.$extra.'></svg>');
    }
}
