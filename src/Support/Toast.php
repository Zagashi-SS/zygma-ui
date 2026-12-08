<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

/**
 * Un toast a medio escribir: lo que devuelve `$this->toast()`.
 *
 * Tiene la forma de la API de TallStackUI —`->success('…', '…')->send()`—
 * para que migrar una llamada sea cambiar el `use` del trait.
 */
final class Toast
{
    /** El evento de navegador que escucha `<x-zygma-toast>`. */
    public const EVENTO = 'zygma-toast';

    private string $tono = 'info';

    private string $titulo = '';

    private ?string $descripcion = null;

    private ?int $duracion = null;

    private bool $enSesion = false;

    /** @param  object  $componente  Quien lanza: cualquier cosa con `dispatch()`, como un componente Livewire. */
    public function __construct(private readonly object $componente) {}

    public function success(string $title, ?string $description = null): static
    {
        return $this->con('success', $title, $description);
    }

    public function error(string $title, ?string $description = null): static
    {
        return $this->con('error', $title, $description);
    }

    public function warning(string $title, ?string $description = null): static
    {
        return $this->con('warning', $title, $description);
    }

    public function info(string $title, ?string $description = null): static
    {
        return $this->con('info', $title, $description);
    }

    /** Lo que dura a la vista, en milisegundos. Sin esto, lo que dure su tono. */
    public function timeout(int $milliseconds): static
    {
        $this->duracion = $milliseconds;

        return $this;
    }

    /**
     * Lo deja en la sesión para la página siguiente en vez de despacharlo:
     * es lo que sobrevive a un redirect, también con `navigate: true`.
     */
    public function flash(): static
    {
        $this->enSesion = true;

        return $this;
    }

    public function send(): void
    {
        if (! $this->enSesion) {
            $this->componente->dispatch(self::EVENTO, ...$this->datos());

            return;
        }

        // Se acumula solo sobre lo flasheado en ESTA petición. Lo de la
        // anterior sigue en la sesión mientras se pinta, y sumarlo aquí lo
        // enseñaría otra vez en la siguiente.
        $sesion = session();
        $deEstaPeticion = in_array(self::EVENTO, (array) $sesion->get('_flash.new', []), true);

        $sesion->flash(self::EVENTO, [...($deEstaPeticion ? (array) $sesion->get(self::EVENTO, []) : []), $this->datos()]);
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
     *
     * @return array{type: string, title: string, description: ?string, timeout: ?int}
     */
    private function datos(): array
    {
        return ['type' => $this->tono, 'title' => $this->titulo, 'description' => $this->descripcion, 'timeout' => $this->duracion];
    }
}
