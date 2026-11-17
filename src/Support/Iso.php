<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

/**
 * El dibujo de las figuras isométricas de x-zygma-iso: la proyección, las
 * piezas y la hoja que comparten. Cada figura es una etiqueta que solo
 * describe su escena; lo que se repite vive aquí.
 *
 * El sistema es el de x-zygma-sheet y x-zygma-empty: x baja a la derecha, y a
 * la izquierda, z sube. Todo se pinta de atrás hacia delante, así que el
 * orden de las llamadas es la oclusión. Las clases y los colores los pone la
 * hoja `zygma-iso.css`.
 */
final class Iso
{
    /**
     * La caja de todas las figuras: la misma, para que vayan a la misma
     * escala. Ciñe la pose quieta, no lo que recorre la animación: lo que se
     * sale de ella lo hace con opacidad cero o casi, y el SVG no recorta.
     */
    private const CAJA = [100, 66];

    /** La hoja: tres columnas y, debajo de la cabecera, tres filas. */
    public const COLUMNAS = 3;

    public const FILAS = 3;

    public const ANCHO_CELDA = 1.0;

    public const FONDO_FILA = .7;

    /** La cabecera, más honda que una fila para que el logo se lea. */
    public const CABECERA = .9;

    public const GRUESO = .2;

    /** @var array{float, float, float, float} */
    private array $caja = [INF, INF, -INF, -INF];

    /**
     * La caja de la hoja sola: el centro de todas las figuras, así que la
     * hoja cae en el mismo sitio en las cuatro aunque una lleve un archivo
     * en el aire.
     *
     * @var array{float, float, float, float}|null
     */
    private ?array $cajaDeLaHoja = null;

    public function __construct(private readonly float $u = 18) {}

    /** Un punto del espacio en la pantalla, y la caja crece para contenerlo. */
    public function p(float $x, float $y, float $z = 0): string
    {
        $sx = round(($x - $y) * .866 * $this->u, 2);
        $sy = round(($x + $y) * .5 * $this->u - $z * $this->u, 2);
        $this->caja = [min($this->caja[0], $sx), min($this->caja[1], $sy), max($this->caja[2], $sx), max($this->caja[3], $sy)];

        return "$sx,$sy";
    }

    /** @param  list<array{0: float, 1: float, 2?: float}>  $puntos */
    public function puntos(array $puntos): string
    {
        return implode(' ', array_map(fn (array $p): string => $this->p(...$p), $puntos));
    }

    /** Un rectángulo tendido en el plano z. */
    public function plano(float $x, float $y, float $w, float $d, float $z, string $clase): string
    {
        return '<polygon class="'.$clase.'" points="'.$this->rombo($x, $y, $w, $d, $z).'" />';
    }

    /** Un prisma con sus tres caras visibles; `base` es hoja, ficha o acento. */
    public function prisma(float $x, float $y, float $w, float $d, float $z, float $alto, string $base): string
    {
        $arriba = $z + $alto;

        return '<g class="zygma-iso-pieza zygma-iso-'.$base.'">'
            .'<polygon class="zygma-iso-l" points="'.$this->puntos([[$x, $y + $d, $z], [$x + $w, $y + $d, $z], [$x + $w, $y + $d, $arriba], [$x, $y + $d, $arriba]]).'" />'
            .'<polygon class="zygma-iso-r" points="'.$this->puntos([[$x + $w, $y, $z], [$x + $w, $y + $d, $z], [$x + $w, $y + $d, $arriba], [$x + $w, $y, $arriba]]).'" />'
            .'<polygon class="zygma-iso-t" points="'.$this->rombo($x, $y, $w, $d, $arriba).'" />'
            .'</g>';
    }

    /** Un paso en el espacio, en píxeles de pantalla: lo que mueve una animación. */
    public function paso(float $dx, float $dy, float $dz = 0): string
    {
        return 'translate('.round(($dx - $dy) * .866 * $this->u, 2).'px, '.round((($dx + $dy) * .5 - $dz) * $this->u, 2).'px)';
    }

    /**
     * Un grupo que se mueve: la clase nombra su animación en la hoja, y los
     * puntos por los que pasa van en variables. Se dibuja en su pose quieta,
     * que es de donde sale y adonde vuelve la animación.
     *
     * @param  array<string, string>  $variables
     */
    public function mueve(string $animacion, string $contenido, array $variables = [], float $retraso = 0): string
    {
        $estilo = array_map(fn (string $k, string $v): string => "--$k: $v", array_keys($variables), $variables);
        if ($retraso > 0) {
            $estilo[] = "animation-delay: {$retraso}s";
        }

        return '<g class="zygma-iso-m zygma-iso-'.$animacion.'"'.($estilo ? ' style="'.implode('; ', $estilo).'"' : '').'>'.$contenido.'</g>';
    }

    /**
     * La hoja de todas las figuras: la losa, la cabecera con el logo y las
     * filas, llenas o vacías. Sin logo, la cabecera lleva un disco del acento.
     */
    public function hoja(?string $logo, bool $llena): string
    {
        [$w, $d, $g] = [$this->ancho(), $this->fondo(), self::GRUESO];

        $reja = [];
        for ($r = 0; $r < self::FILAS; $r++) {
            $reja[] = 'M'.$this->p(0, $this->y($r), $g).' L'.$this->p($w, $this->y($r), $g);
        }
        for ($c = 1; $c < self::COLUMNAS; $c++) {
            $reja[] = 'M'.$this->p($c * self::ANCHO_CELDA, $this->y(0), $g).' L'.$this->p($c * self::ANCHO_CELDA, $d, $g);
        }

        $svg = $this->prisma(0, 0, $w, $d, 0, $g, 'hoja')
            .$this->plano(0, 0, $w, self::CABECERA, $g, 'zygma-iso-cabecera')
            .'<path class="zygma-iso-reja" d="'.implode(' ', $reja).'" />'
            .$this->marca($logo, .1, .08, .74, $g)
            .$this->plano(1.02, .36, 1.5, .18, $g, 'zygma-iso-tinta');

        $this->cajaDeLaHoja = $this->caja;

        if ($llena) {
            for ($r = 0; $r < self::FILAS; $r++) {
                for ($c = 0; $c < self::COLUMNAS; $c++) {
                    $svg .= $this->dato($c, $r);
                }
            }
        }

        return $svg;
    }

    /** Lo escrito en una celda de datos: fila 0 es la primera bajo la cabecera. */
    public function dato(int $c, int $r, string $clase = 'zygma-iso-tinta'): string
    {
        $largo = [.62, .4, .74][($c + 2 * $r) % 3];

        return $this->plano($c * self::ANCHO_CELDA + .16, $this->y($r) + .26, (self::ANCHO_CELDA - .32) * $largo, .18, self::GRUESO, $clase);
    }

    /** Una fila entera de datos, de lado a lado. */
    public function fila(int $r, string $clase): string
    {
        return $this->plano(.16, $this->y($r) + .26, $this->ancho() - .32, .18, self::GRUESO, $clase);
    }

    /** Dónde empieza en y la fila de datos `r`. */
    public function y(int $r): float
    {
        return self::CABECERA + $r * self::FONDO_FILA;
    }

    public function ancho(): float
    {
        return self::COLUMNAS * self::ANCHO_CELDA;
    }

    public function fondo(): float
    {
        return self::CABECERA + self::FILAS * self::FONDO_FILA;
    }

    /**
     * Un archivo: una ficha con la franja del encabezado y dos renglones,
     * centrada sobre la hoja a la altura `z`.
     */
    public function archivo(float $z): string
    {
        [$w, $d] = [1.7, 1.3];
        [$x, $y] = $this->dondeArchivo();

        return $this->prisma($x, $y, $w, $d, $z, .1, 'ficha')
            .$this->plano($x, $y, $w, .3, $z + .1, 'zygma-iso-brillo')
            .$this->plano($x + .2, $y + .55, $w - .6, .16, $z + .1, 'zygma-iso-tinta')
            .$this->plano($x + .2, $y + .9, $w - .9, .16, $z + .1, 'zygma-iso-tinta');
    }

    /** El `viewBox`: la caja común, centrada en la hoja. */
    public function viewBox(): string
    {
        [$w, $h] = self::CAJA;
        $caja = $this->cajaDeLaHoja ?? $this->caja;
        [$cx, $cy] = [($caja[0] + $caja[2]) / 2, ($caja[1] + $caja[3]) / 2];

        return implode(' ', [round($cx - $w / 2, 2), round($cy - $h / 2, 2), $w, $h]);
    }

    private function rombo(float $x, float $y, float $w, float $d, float $z): string
    {
        return $this->puntos([[$x, $y, $z], [$x + $w, $y, $z], [$x + $w, $y + $d, $z], [$x, $y + $d, $z]]);
    }

    /**
     * La esquina de atrás del archivo.
     *
     * @return array{float, float}
     */
    private function dondeArchivo(): array
    {
        // Hacia el frente y a la derecha, para que en el aire no tape el logo
        // de la cabecera.
        return [$this->ancho() - 1.7 - .15, $this->y(0) + self::FILAS * self::FONDO_FILA - 1.3 - .15];
    }

    /**
     * El logo tendido en el plano z, como las huellas de x-zygma-empty: un
     * cuadrado de 512 proyectado con una matriz. Sin logo, o con uno de un
     * esquema que no es seguro, el disco del acento.
     */
    private function marca(?string $logo, float $x, float $y, float $lado, float $z): string
    {
        $url = Url::safe($logo);

        if (blank($url)) {
            $r = $lado / 2;

            return '<polygon class="zygma-iso-brillo" points="'.$this->puntos(array_map(
                fn (int $i): array => [$x + $r + $r * .8 * cos($i * M_PI / 12), $y + $r + $r * .8 * sin($i * M_PI / 12), $z],
                range(0, 23),
            )).'" />';
        }

        [$ex, $ey] = explode(',', $this->p($x, $y, $z));
        $k = $lado * $this->u / 512;
        $m = implode(' ', array_map(fn (float $n): float => round($n, 5), [.866 * $k, .5 * $k, -.866 * $k, .5 * $k]));

        return '<image href="'.e($url).'" width="512" height="512" transform="matrix('.$m.' '.$ex.' '.$ey.')" />';
    }
}
