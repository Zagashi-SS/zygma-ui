<?php

declare(strict_types=1);

namespace Zygma\Ui;

/**
 * El CSS y el JS que los componentes inyectan, sin los comentarios del fuente.
 *
 * Los comentarios se quitan al SERVIR y no al escribir: son de lo mejor que
 * tiene el paquete —explican de dónde sale cada medida y por qué una regla
 * gana a otra— y perderlos para ahorrar bytes sería un mal negocio. Pero
 * viajaban enteros al navegador, dos tercios de 102 KB repetidos en cada carga
 * porque van embebidos y no se cachean entre páginas, y se leían en el
 * inspector.
 *
 * No es un minificador: solo quita comentarios. Cuanto menos toca, menos puede
 * romper.
 */
final class Assets
{
    /**
     * Quita los comentarios de un fuente CSS o JS.
     *
     * Recorre el texto llevando la cuenta de dónde está —dentro de una cadena,
     * dentro de una expresión regular, fuera de todo—, porque un `/*` dentro
     * de `url()` o un `//` dentro de `'https://…'` no son comentarios y
     * cortarlos ahí parte el archivo.
     */
    public static function withoutComments(string $source, string $language): string
    {
        $out = '';
        $len = strlen($source);
        $i = 0;
        $quote = null;
        $esJs = $language === 'js';

        while ($i < $len) {
            $c = $source[$i];
            $next = $i + 1 < $len ? $source[$i + 1] : '';

            // Dentro de una cadena no hay comentarios: todo se copia tal cual,
            // y una barra invertida se lleva consigo al carácter siguiente.
            if ($quote !== null) {
                $out .= $c;

                if ($c === '\\' && $next !== '') {
                    $out .= $next;
                    $i += 2;

                    continue;
                }

                if ($c === $quote) {
                    $quote = null;
                }

                $i++;

                continue;
            }

            if ($c === '/' && $next === '*') {
                $fin = strpos($source, '*/', $i + 2);
                $i = $fin === false ? $len : $fin + 2;

                continue;
            }

            // `//` solo abre comentario en JS. En CSS no existe, y tratarlo
            // como tal se comería media declaración detrás de una `url()`.
            if ($esJs && $c === '/' && $next === '/') {
                $fin = strpos($source, "\n", $i);
                $i = $fin === false ? $len : $fin;

                continue;
            }

            // Una expresión regular empieza donde cabría un valor, no donde
            // cabría una división. El token anterior lo dice, y sin esta
            // comprobación un patrón que contenga `/*` abriría un comentario
            // que se come el resto del archivo.
            if ($esJs && $c === '/' && self::abreExpresionRegular($out)) {
                $fin = self::finDeExpresionRegular($source, $i);
                $out .= substr($source, $i, $fin - $i);
                $i = $fin;

                continue;
            }

            if ($c === '"' || $c === "'" || ($esJs && $c === '`')) {
                $quote = $c;
            }

            $out .= $c;
            $i++;
        }

        // Cinturón: si al quitar los comentarios el resultado queda
        // desbalanceado, es que se comió código. Se devuelve el original —pesa
        // más y enseña los comentarios, pero funciona—, que es infinitamente
        // mejor que servir un archivo partido.
        return self::balanceado($out) ? $out : $source;
    }

    /** Lo que hay justo antes decide si una barra abre patrón o divide. */
    private static function abreExpresionRegular(string $anterior): bool
    {
        $limpio = rtrim($anterior);

        if ($limpio === '') {
            return true;
        }

        $ultimo = substr($limpio, -1);

        if (str_contains('(,=:[!&|?{};+-*%~^<>', $ultimo)) {
            return true;
        }

        // `return /patrón/` y compañía: una palabra clave también deja hueco
        // para un valor, mientras que un identificador o un cierre no.
        return (bool) preg_match('/\b(return|typeof|instanceof|in|of|new|delete|void|case|do|else|yield|await)$/', $limpio);
    }

    /** Dónde termina el patrón, saltándose lo escapado y las clases `[...]`. */
    private static function finDeExpresionRegular(string $source, int $inicio): int
    {
        $len = strlen($source);
        $i = $inicio + 1;
        $enClase = false;

        while ($i < $len) {
            $c = $source[$i];

            if ($c === '\\') {
                $i += 2;

                continue;
            }

            if ($c === '[') {
                $enClase = true;
            } elseif ($c === ']') {
                $enClase = false;
            } elseif ($c === '/' && ! $enClase) {
                $i++;

                // Las banderas: g, i, m, s, u, y, d.
                while ($i < $len && preg_match('/[a-z]/', $source[$i])) {
                    $i++;
                }

                return $i;
            } elseif ($c === "\n") {
                // Un patrón no cruza la línea: si llegamos aquí, no era uno.
                return $inicio + 1;
            }

            $i++;
        }

        return $len;
    }

    /** Las llaves, los paréntesis y los corchetes cierran tantas veces como abren. */
    private static function balanceado(string $code): bool
    {
        foreach ([['{', '}'], ['(', ')'], ['[', ']']] as [$abre, $cierra]) {
            if (substr_count($code, $abre) !== substr_count($code, $cierra)) {
                return false;
            }
        }

        return true;
    }
}
