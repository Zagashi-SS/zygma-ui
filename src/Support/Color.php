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

    /** Si sobre este color el texto debe ir claro. */
    public static function wantsLightText(string $hex): bool
    {
        return self::luminance($hex) <= 0.4;
    }
}
