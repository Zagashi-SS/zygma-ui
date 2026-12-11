<?php

declare(strict_types=1);

namespace Zygma\Ui\Rules;

use Closure;
use DateTimeInterface;
use Zygma\Ui\Support\Mx;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * La CURP que entrega `<x-zygma-curp>`: 18 caracteres con la forma oficial,
 * una fecha que existe y el dígito verificador correcto.
 *
 *     'curp' => ['nullable', new Curp],
 *     'curp' => ['required', new Curp(nacimiento: $this->fecha_nacimiento)],
 *
 * Con `nacimiento`, la fecha de la CURP tiene que ser esa. Si la fecha no se
 * entiende, el cruce no se hace: esa fecha tiene su propia regla.
 */
final readonly class Curp implements ValidationRule
{
    public function __construct(
        private DateTimeInterface|string|null $nacimiento = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $curp = Mx::curp(is_string($value) ? $value : '');

        if ($curp['motivo'] !== null) {
            $fail(__('zygma-ui::mx.curp.'.$curp['motivo']));

            return;
        }

        if (! $curp['digito']) {
            $fail(__('zygma-ui::mx.curp.digito'));

            return;
        }

        $nacimiento = Mx::fecha($this->nacimiento);
        if ($nacimiento && $nacimiento->format('Y-m-d') !== $curp['nacimiento']) {
            $fail(__('zygma-ui::mx.curp.nacimiento'));
        }
    }
}
