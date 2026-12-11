<?php

declare(strict_types=1);

namespace Zygma\Ui\Rules;

use Closure;
use Zygma\Ui\Support\Mx;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El RFC que entrega `<x-zygma-rfc>`: 13 caracteres la persona física, 12 la
 * moral, con una fecha que existe.
 *
 *     'rfc' => ['nullable', new Rfc(tipo: 'fisica', curp: $this->curp)],
 *     'rfc_empresa' => ['required', new Rfc(tipo: 'moral', digito: true)],
 *
 * - El dígito verificador no se exige por defecto: el SAT tiene RFC vigentes
 *   cuyo dígito no cuadra. Con `digito: true` sí.
 * - Los genéricos (`XAXX010101000`, `XEXX010101000`) solo con `genericos: true`.
 * - Con `curp`, la fecha del RFC de una persona física tiene que ser la de su
 *   CURP. Las letras no se cruzan: la Ñ y las palabras inconvenientes se
 *   resuelven distinto en cada clave.
 */
final readonly class Rfc implements ValidationRule
{
    /** @param 'fisica'|'moral'|null $tipo */
    public function __construct(
        private ?string $tipo = null,
        private bool $genericos = false,
        private bool $digito = false,
        private ?string $curp = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $rfc = Mx::rfc(is_string($value) ? $value : '');

        if ($rfc['motivo'] !== null) {
            $fail(__('zygma-ui::mx.rfc.'.$rfc['motivo']));

            return;
        }

        if ($rfc['tipo'] === 'generico') {
            if (! $this->genericos) {
                $fail(__('zygma-ui::mx.rfc.generico'));
            }

            return;
        }

        if ($this->tipo !== null && $rfc['tipo'] !== $this->tipo) {
            $fail(__('zygma-ui::mx.rfc.'.$this->tipo));

            return;
        }

        if ($this->digito && ! $rfc['digito']) {
            $fail(__('zygma-ui::mx.rfc.digito'));

            return;
        }

        $curp = $this->curp ? Mx::curp($this->curp) : null;
        if ($rfc['tipo'] === 'fisica' && $curp && $curp['motivo'] === null && substr($curp['valor'], 4, 6) !== $rfc['fecha']) {
            $fail(__('zygma-ui::mx.rfc.curp'));
        }
    }
}
