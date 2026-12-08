<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

/**
 * Lo poco de color que los componentes deciden en el servidor: si sobre un
 * fondo el texto va claro u oscuro. Los tonos derivados los hace `color-mix()`
 * en CSS, que para eso está.
 */
final class Color
{
    /** Luminancia relativa según WCAG 2, de 0 (negro) a 1 (blanco). */
    public static function luminance(string $hex): float
    {
        $hex = ltrim(trim($hex), '#');

        if (strlen($hex) === 3) {
            $hex = preg_replace('/(.)/', '$1$1', $hex);
        }

        [$r, $g, $b] = array_map('hexdec', str_split(str_pad(substr($hex, 0, 6), 6, '0'), 2));

        $linear = fn (int $channel): float => ($c = $channel / 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
    }

    /**
     * El color tal cual si es un solo valor de CSS, o null. Se imprime dentro
     * de un `style`, donde `{{ }}` escapa el HTML pero no el CSS: un `;`
     * añadía otra declaración y un `url()` pedía una imagen a otro origen
     * (DUI-2). `var(--ui-…)`, `oklch(…)` y `color-mix(…)` siguen pasando.
     */
    public static function css(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || preg_match('/[;{}<>"\'\\\\]|url\s*\(|\/\*|expression\s*\(/i', $value) ? null : $value;
    }

    /**
     * Si sobre este color el texto debe ir claro. Solo sabe leer un hex: con
     * `var()`, `oklch()` o un nombre supone un fondo de marca, oscuro, y el
     * texto claro. Para un fondo claro que no sea hex, `tone="dark"`.
     */
    public static function wantsLightText(string $color): bool
    {
        return ! preg_match('/^#?(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', trim($color))
            || self::luminance($color) <= 0.4;
    }
}
