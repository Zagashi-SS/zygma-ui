<?php

declare(strict_types=1);

namespace Zygma\Ui\Rules;

use Closure;
use Zygma\Ui\Contracts\CodigosPostales;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Throwable;

/**
 * Las reglas del domicilio que entrega `<x-zygma-address>`, una por clave, para
 * que cada error salga debajo de su campo:
 *
 *     $this->validate(Domicilio::reglas('datos'));
 *     $this->validate(Domicilio::reglas('ubicacion', ['codigo_postal', 'colonia', 'calle'], verificar: true));
 *
 * Con `verificar`, la colonia tiene que ser una del código postal según la
 * fuente enlazada. Si la fuente falla o no hay una, no se bloquea el guardado:
 * el componente deja capturar a mano justo para ese caso.
 */
final class Domicilio implements DataAwareRule, ValidationRule
{
    public const CLAVES = ['codigo_postal', 'estado', 'municipio', 'ciudad', 'colonia', 'calle', 'numero_exterior', 'numero_interior'];

    /** @var array<string, mixed> */
    private array $datos = [];

    private function __construct(private readonly string $base) {}

    /**
     * @param  list<string>  $requeridos
     * @return array<string, list<mixed>>
     */
    public static function reglas(
        string $base,
        array $requeridos = ['codigo_postal', 'estado', 'municipio', 'colonia', 'calle', 'numero_exterior'],
        bool $verificar = false,
    ): array {
        $reglas = [];

        foreach (self::CLAVES as $clave) {
            $reglas["$base.$clave"] = [
                in_array($clave, $requeridos, true) ? 'required' : 'nullable',
                'string',
                match ($clave) {
                    'codigo_postal' => 'digits:5',
                    'numero_exterior', 'numero_interior' => 'max:20',
                    default => 'max:255',
                },
            ];
        }

        if ($verificar) {
            $reglas["$base.colonia"][] = new self($base);
        }

        return $reglas;
    }

    public function setData(array $data): static
    {
        $this->datos = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $cp = (string) data_get($this->datos, "{$this->base}.codigo_postal");

        if (! app()->bound(CodigosPostales::class) || ! preg_match('/^\d{5}$/', $cp)) {
            return;
        }

        try {
            $codigo = app(CodigosPostales::class)->buscar($cp);
        } catch (Throwable $e) {
            report($e);

            return;
        }

        $nombres = array_map(fn (array $colonia): string => self::plegar($colonia['nombre']), $codigo?->colonias ?? []);

        if (! in_array(self::plegar((string) $value), $nombres, true)) {
            $fail(__('zygma-ui::address.colonia_ajena'));
        }
    }

    /** «Roma Norte» casa con «roma norte» y «Doctores» con «Doctóres». */
    public static function plegar(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }
}
