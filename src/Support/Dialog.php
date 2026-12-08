<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use Closure;
use InvalidArgumentException;

/**
 * Un diálogo a medio escribir: lo que devuelve `$this->dialog()`.
 *
 * Tiene la forma de la API de TallStackUI, para que migrar una llamada sea
 * cambiar el `use` del trait:
 *
 *     $this->dialog()
 *         ->question('¿Eliminar contacto?', 'Se va de tu lista.')
 *         ->confirm('Eliminar', 'delete', $id)
 *         ->cancel('Cancelar')
 *         ->send();
 *
 * Lo que cambia es lo que no se ve: `<x-zygma-dialogs>` pinta el título y la
 * descripción como texto, nunca como marcado, así que un nombre que escribió
 * la gente se pasa tal cual, sin `e()`.
 */
final class Dialog
{
    /** El evento de navegador que escucha `<x-zygma-dialogs>`, y la llave de la sesión. */
    public const EVENTO = 'zygma-dialog';

    private const HOOKS = ['ok', 'close', 'dismiss'];

    private string $tono = 'info';

    private string $titulo = '';

    private ?string $descripcion = null;

    /** @var array{text: ?string, method: ?string, params: array<mixed>|string|int|null}|null */
    private ?array $confirmar = null;

    /** @var array{text: ?string, method: ?string, params: array<mixed>|string|int|null}|null */
    private ?array $cancelar = null;

    /** @var array<string, array{method: string, params?: mixed}> */
    private array $hooks = [];

    private bool $persistente = false;

    private bool $enSesion = false;

    private bool $despachar = true;

    /** @param  object  $componente  Quien lanza: un componente Livewire, o cualquier cosa con `dispatch()`. */
    public function __construct(private readonly object $componente) {}

    public function success(string $title, ?string $description = null): static
    {
        return $this->con('success', $title, $description);
    }

    public function error(string $title, ?string $description = null): static
    {
        return $this->con('error', $title, $description);
    }

    public function info(string $title, ?string $description = null): static
    {
        return $this->con('info', $title, $description);
    }

    public function warning(string $title, ?string $description = null): static
    {
        return $this->con('warning', $title, $description);
    }

    public function question(string $title, ?string $description = null): static
    {
        return $this->con('question', $title, $description);
    }

    /**
     * El botón que acepta. Con `$method`, al pulsarlo se llama ese método del
     * componente que lanzó el diálogo, con `$params` como único argumento, o
     * sin argumentos si no hay. Sin texto lleva el rótulo del paquete.
     *
     * @param  array<mixed>|string|int|null  $params
     */
    public function confirm(?string $text = null, ?string $method = null, array|string|int|null $params = null): static
    {
        $this->confirmar = ['text' => $text, 'method' => $method, 'params' => $params];

        return $this;
    }

    /**
     * El botón que rechaza, igual que `confirm()`. Sin `cancel()` el diálogo
     * no lleva ese botón.
     *
     * @param  array<mixed>|string|int|null  $params
     */
    public function cancel(?string $text = null, ?string $method = null, array|string|int|null $params = null): static
    {
        $this->cancelar = ['text' => $text, 'method' => $method, 'params' => $params];

        return $this;
    }

    /** Ni Escape ni un clic fuera lo cierran: solo sus botones. */
    public function persistent(): static
    {
        $this->persistente = true;

        return $this;
    }

    /**
     * Métodos del componente para tres momentos: `ok`, al aceptar un diálogo
     * cuyo botón no llama nada; `close`, al cerrarlo con la equis; y
     * `dismiss`, al descartarlo con Escape o un clic fuera.
     *
     *     ->hook(['dismiss' => ['method' => 'olvidar', 'params' => $id]])
     *
     * Cada uno puede ser también una función que devuelve ese arreglo.
     *
     * @param  array<string, array{method: string, params?: mixed}|Closure>  $hooks
     */
    public function hook(array $hooks): static
    {
        foreach ($hooks as $momento => $hook) {
            if (! in_array($momento, self::HOOKS, true)) {
                throw new InvalidArgumentException("El diálogo no tiene el momento [{$momento}]: son ".implode(', ', self::HOOKS).'.');
            }

            $this->hooks[$momento] = $hook instanceof Closure ? $hook() : $hook;
        }

        return $this;
    }

    /**
     * Lo deja en la sesión para la página siguiente: es lo que sobrevive a un
     * redirect. Con `$dispatch` también se abre en esta.
     */
    public function flash(bool $dispatch = false): static
    {
        $this->enSesion = true;
        $this->despachar = $dispatch;

        return $this;
    }

    public function send(): void
    {
        // Sin `dispatch()` lo lanza un controlador, fuera de Livewire: solo
        // puede llegar a la página siguiente, como en TallStackUI.
        if (! method_exists($this->componente, 'dispatch')) {
            $this->enSesion = true;
            $this->despachar = false;
        }

        if ($this->despachar) {
            $this->componente->dispatch(self::EVENTO, ...$this->datos());
        }

        if ($this->enSesion) {
            session()->flash(self::EVENTO, $this->datos());
        }
    }

    private function con(string $tono, string $titulo, ?string $descripcion): static
    {
        $this->tono = $tono;
        $this->titulo = $titulo;
        $this->descripcion = $descripcion;

        return $this;
    }

    /**
     * Lo que viaja en el evento y en la sesión: la misma forma en los dos.
     * `reference` es el componente al que se le llaman los métodos, y nunca
     * otro.
     *
     * @return array{type: string, title: string, description: ?string, confirm: ?array<string, mixed>, cancel: ?array<string, mixed>, hooks: array<string, mixed>, persistent: bool, reference: ?string}
     */
    private function datos(): array
    {
        return [
            'type' => $this->tono,
            'title' => $this->titulo,
            'description' => $this->descripcion,
            'confirm' => $this->confirmar,
            'cancel' => $this->cancelar,
            'hooks' => $this->hooks,
            'persistent' => $this->persistente,
            'reference' => method_exists($this->componente, 'getId') ? $this->componente->getId() : null,
        ];
    }
}
