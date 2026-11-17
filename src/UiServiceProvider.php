<?php

declare(strict_types=1);

namespace Zygma\Ui;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * El único punto de arranque del paquete.
 *
 * Vive aquí y no en `AppServiceProvider` para que el paquete se instale y se
 * quite entero, sin dejar rastro en la aplicación que lo consume.
 */
class UiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // El JS de los materiales y la hoja de texturas de <x-zygma-pass>, para
        // que el componente los inyecte inline con @once y ninguna aplicación
        // tenga que tocar su Vite. Se leen una vez por petición.
        $this->app->singleton('zygma-ui.materials', fn (): string => self::asset('js/zygma-materials.js'));
        $this->app->singleton('zygma-ui.styles', fn (): string => self::asset('css/zygma-pass.css'));
        $this->app->singleton('zygma-ui.scene', fn (): string => self::asset('css/zygma-scene.css'));
        $this->app->singleton('zygma-ui.exploded-styles', fn (): string => self::asset('css/zygma-exploded.css'));
        $this->app->singleton('zygma-ui.orbit-styles', fn (): string => self::asset('css/zygma-orbit.css'));
        $this->app->singleton('zygma-ui.select', fn (): string => self::asset('js/zygma-select.js'));
        $this->app->singleton('zygma-ui.select-styles', fn (): string => self::asset('css/zygma-select.css'));
        $this->app->singleton('zygma-ui.autocomplete', fn (): string => self::asset('js/zygma-autocomplete.js'));
        $this->app->singleton('zygma-ui.combobox', fn (): string => self::asset('js/zygma-combobox.js'));
        $this->app->singleton('zygma-ui.color', fn (): string => self::asset('js/zygma-color.js'));
        $this->app->singleton('zygma-ui.fold', fn (): string => self::asset('js/zygma-fold.js'));
        $this->app->singleton('zygma-ui.dialog-styles', fn (): string => self::asset('css/zygma-dialog.css'));
        $this->app->singleton('zygma-ui.rail-styles', fn (): string => self::asset('css/zygma-rail.css'));
        $this->app->singleton('zygma-ui.nav', fn (): string => self::asset('js/zygma-nav.js'));
        $this->app->singleton('zygma-ui.nav-styles', fn (): string => self::asset('css/zygma-nav.css'));
        $this->app->singleton('zygma-ui.btn-styles', fn (): string => self::asset('css/zygma-btn.css'));
        $this->app->singleton('zygma-ui.money', fn (): string => self::asset('js/zygma-input.js'));
        $this->app->singleton('zygma-ui.input-styles', fn (): string => self::asset('css/zygma-input.css'));
        $this->app->singleton('zygma-ui.group-styles', fn (): string => self::asset('css/zygma-group.css'));
        $this->app->singleton('zygma-ui.stat-styles', fn (): string => self::asset('css/zygma-stat.css'));
        $this->app->singleton('zygma-ui.hint-styles', fn (): string => self::asset('css/zygma-hint.css'));
        $this->app->singleton('zygma-ui.code-styles', fn (): string => self::asset('css/zygma-code.css'));
        $this->app->singleton('zygma-ui.callout-styles', fn (): string => self::asset('css/zygma-callout.css'));
        $this->app->singleton('zygma-ui.avatar-styles', fn (): string => self::asset('css/zygma-avatar.css'));
        $this->app->singleton('zygma-ui.roster-styles', fn (): string => self::asset('css/zygma-roster.css'));
        $this->app->singleton('zygma-ui.tile-styles', fn (): string => self::asset('css/zygma-tile.css'));
        $this->app->singleton('zygma-ui.panel-styles', fn (): string => self::asset('css/zygma-panel.css'));
        $this->app->singleton('zygma-ui.empty-styles', fn (): string => self::asset('css/zygma-empty.css'));
        $this->app->singleton('zygma-ui.sheet-styles', fn (): string => self::asset('css/zygma-sheet.css'));
        $this->app->singleton('zygma-ui.iso-styles', fn (): string => self::asset('css/zygma-iso.css'));
        $this->app->singleton('zygma-ui.flow', fn (): string => self::asset('js/zygma-flow.js'));
        $this->app->singleton('zygma-ui.flow-styles', fn (): string => self::asset('css/zygma-flow.css'));
        $this->app->singleton('zygma-ui.matrix', fn (): string => self::asset('js/zygma-matrix.js'));
        $this->app->singleton('zygma-ui.reveal', fn (): string => self::asset('js/zygma-reveal.js'));

        // La única librería de terceros que el paquete empaqueta. Va aparte de
        // `zygma-ui.flow` porque es código ajeno y se reemplaza copiando el
        // `dist` de npm encima, sin leerlo ni tocarlo: por eso tampoco pasa
        // por `asset()`, que ya viene minificado y no es nuestro.
        $this->app->singleton('zygma-ui.dagre', fn (): string => file_get_contents(__DIR__.'/../resources/js/dagre.min.js'));
    }

    /**
     * Un asset del paquete, listo para inyectar.
     *
     * Los comentarios se quitan aquí y no del fuente: explican de dónde sale
     * cada medida y hacen falta al leer el paquete, pero en el navegador eran
     * dos tercios de 102 KB repetidos en cada carga —va embebido, así que no
     * se cachea entre páginas— y se leían en el inspector.
     */
    private static function asset(string $ruta): string
    {
        $source = (string) file_get_contents(__DIR__.'/../resources/'.$ruta);

        return Assets::withoutComments($source, str_starts_with($ruta, 'js/') ? 'js' : 'css');
    }

    public function boot(): void
    {
        $vistas = __DIR__.'/../resources/views';

        $this->loadViewsFrom($vistas, 'zygma-ui');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'zygma-ui');

        // Los componentes anónimos se registran SIN prefijo de namespace para
        // que se escriban `<x-zygma-tarjeta>` y no `<x-zygma-ui::tarjeta>`. Es lo
        // que permite migrar desde TallStackUI componente a componente: las dos
        // familias conviven porque los prefijos no chocan, `x-ts-` y `x-zygma-`.
        Blade::anonymousComponentPath($vistas.'/components');

        $this->publishes([
            __DIR__.'/../resources/css' => resource_path('css/zygma-ui'),
        ], 'zygma-ui-css');

        $this->publishes([
            __DIR__.'/../lang' => lang_path('vendor/zygma-ui'),
        ], 'zygma-ui-lang');
    }
}
