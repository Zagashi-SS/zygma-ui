---
name: zygma-ui-components
description: >-
    Construye interfaces con los componentes Blade de zygma/ui. Actívala al escribir o
    modificar un x-zygma-select, x-zygma-fold, x-zygma-card, x-zygma-pass, x-zygma-scene, x-zygma-flow, x-zygma-tile,
    x-zygma-group, x-zygma-segmented, x-zygma-input, x-zygma-date-filter, x-zygma-day-picker, x-zygma-calendar, x-zygma-tree, x-zygma-stat, x-zygma-hint, x-zygma-badge, x-zygma-code, x-zygma-callout o x-zygma-panel; al
    mostrar un bloque de código o un aviso, o al pintar los de un markdown; al escribir un
    campo de un formulario; al filtrar una tabla por fecha o por un día; al pedir una fecha o un rango con un calendario; al pintar un menú lateral, un índice o un explorador como árbol; al enseñar una cifra con su nombre; al etiquetar un dato con su estado; al dar un ejemplo o una pista de una línea; al envolver contenido en una
    caja con su cabecera;
    al unir varios botones en una barra o al elegir entre unas pocas opciones con todas a la vista;
    al marcar algo con un icono de tono —aviso, error, información, éxito—; al pasar opciones,
    grupos o retratos a un desplegable; al enlazar uno de estos campos con wire:model o pintar
    su error; al dibujar un diagrama de proceso con nodos y aristas; al instalar el paquete en un
    proyecto nuevo o al ver que un componente sale sin
    color, sin estilos o fuera de tamaño; y al migrar un x-ts- a su equivalente x-zygma-.
---

# zygma-ui

Componentes Blade anónimos con prefijo `x-zygma-`. Conviven con `x-ts-`, así que
la migración desde TallStackUI se hace pieza a pieza y sin día de corte.

## Los props están en el componente, no aquí

Cada componente abre con su bloque `@props`. Esa es la lista autoritativa, no
se queda vieja y se lee en diez segundos:

```
vendor/zygma/zygma-ui/resources/views/components/zygma-select.blade.php
vendor/zygma/zygma-ui/resources/views/components/zygma-fold.blade.php
vendor/zygma/zygma-ui/resources/views/components/zygma-matrix.blade.php
vendor/zygma/zygma-ui/resources/views/components/zygma-card.blade.php
vendor/zygma/zygma-ui/resources/views/components/zygma-pass.blade.php
vendor/zygma/zygma-ui/resources/views/components/zygma-scene.blade.php
```

Lo que sigue es lo que ese bloque **no** dice.

## Instalación en un proyecto nuevo

Tres pasos. El proveedor se registra solo y no hay nada que importar en Vite
—cada componente inyecta su CSS y su JS con `@once`—, pero los tres de abajo
sí hacen falta, y los dos últimos fallan de una forma que no se parece a su
causa.

**1 · Composer.** Mientras el paquete se consuma por ruta, el repositorio va
en `composer.json` con `"type": "path"` y `"symlink": true`, y luego
`composer require zygma/ui:@dev`.

**2 · El montaje, si el proyecto corre en DDEV.** DDEV monta solo el
directorio del proyecto, así que el repositorio hermano no existe dentro del
contenedor y Composer aborta con *«The `url` supplied for the path repository
does not exist»*. Hace falta `.ddev/docker-compose.zygma-ui.yaml`:

```yaml
services:
  web:
    volumes:
      - "../../zygma-ui:/var/www/zygma-ui"
```

Va a `/var/www/zygma-ui` para que `../zygma-ui` resuelva igual dentro del
contenedor que fuera. Docker resuelve ese origen desde `.ddev/`, no desde la
raíz del proyecto — de ahí los dos niveles. Si la ruta está mal, Docker no
falla: crea un directorio vacío y Composer dice que el paquete no se encuentra
en ninguna versión.

**3 · El escaneo de Tailwind**, en `resources/css/app.css`:

```css
@source '../../vendor/zygma/zygma-ui/resources/views/**/*.blade.php';
```

`vendor/` está en `.gitignore`, así que la detección automática no llega y sin
esta línea los componentes salen sin estilo. Para comprobar que surte efecto,
**compara el tamaño del CSS compilado, no busques una clase concreta**: la
aplicación usa muchas de las mismas utilidades y aparecen con línea o sin
ella.

## El contrato con el tema

El paquete no trae paleta. Consume lo que la aplicación define, por dos vías.

**Custom properties**, de donde salen degradados y realces:

| Token | Para qué |
| --- | --- |
| `--ui-panel` | Fondo del panel desplegado |
| `--ui-line` | El filete de una caja flotante |
| `--ui-panel-grad-amber` | Brillo de esquina del campo y del panel |
| `--ui-option-active` | Fila bajo el puntero o el teclado |
| `--ui-primary-500` | Opción elegida y acentos |
| `--ui-danger` | Aviso de campo inválido |
| `--ui-chrome` | Superficie del cristal de un diálogo |
| `--ui-chrome-sheen` | Su brillo de esquina |
| `--ui-glint-core` `--ui-glint-body` `--ui-glint-fade` `--ui-glint-edge` | El reflejo diagonal. En claro van a `transparent`: sobre un marco claro una banda de color no es un reflejo, es una zona sucia |
| `--ui-dialog-backdrop` | El telón que tapa la página detrás del diálogo |
| `--ui-relief` | `1` en un tema claro, `0` en uno oscuro. Decide el relieve del distintivo y la mezcla de la luz de un panel: en claro un tinte OSCURECE lo que toca y en oscuro lo ACLARA, y el paquete no sabe en qué tema está. Sin él vale `0`, que es el comportamiento de antes |
| `--ui-btn-sheen` `--ui-btn-sheen-hover` | El relieve del canto superior de un botón. Es luz, no marca: lo comparten las dos variantes y su valor cambia con el tema, porque sobre un lienzo oscuro hace falta más para que se lea |
| `--ui-btn-primary-from` `--ui-btn-primary-to` | La rampa del primario en reposo |
| `--ui-btn-primary-hover-from` `--ui-btn-primary-hover-to` | La misma al pasar el puntero |
| `--ui-btn-primary-press-from` `--ui-btn-primary-press-to` | Y al pulsar |
| `--ui-btn-primary-shade` `--ui-btn-primary-glow` | Su sombra proyectada y su halo. Sólidos: el porcentaje lo pone la hoja del componente, que es forma y no tema |
| `--ui-btn-danger-from` `--ui-btn-danger-to` | La rampa del destructivo en reposo |
| `--ui-btn-danger-hover-from` `--ui-btn-danger-hover-to` | La misma al pasar el puntero |
| `--ui-btn-danger-press-from` `--ui-btn-danger-press-to` | Y al pulsar |
| `--ui-btn-danger-shade` `--ui-btn-danger-glow` | Su sombra proyectada y su halo. Sólidos: el porcentaje lo pone la hoja del componente, que es forma y no tema |
| `--ui-canvas` | Fondo del lienzo de un flujo |
| `--ui-dot-grid` | Los puntos de su rejilla, que dan escala al arrastre |
| `--ui-line-strong` | El trazo de una arista en reposo |
| `--ui-info` | La luz que recorre el borde de un nodo en curso |
| `--ui-success` | La arista y el nodo que enciende una aprobación |
| `--ui-panel-alt` | El segmento elegido y el realce al pasar el puntero |
| `--ui-content` | El texto del segmento elegido |
| `--ui-shadow-sm` | La sombra de un grupo. Lo expone el tema como `shadow-sm`, así que cambia con él |
| `--ui-content-subtle` | El marco de un campo en reposo, y el afijo que lo acompaña |
| `--ui-content-muted` | El color de un azulejo sin tono, en `@layer components` para que una utilidad del consumidor gane |
| `--ui-code-bg` | El fondo de un bloque de código. Sin él, `--ui-panel-alt` |
| `--ui-code-keyword` `--ui-code-type` | Palabras reservadas, y nombres de clase o de tipo. Sin ellos, `--ui-primary-500` |
| `--ui-code-string` | Cadenas. Sin él, `--ui-success` |
| `--ui-code-comment` | Comentarios, en cursiva. Sin él, `--ui-content-subtle` |
| `--ui-code-number` | Números, y colores y medidas en CSS. Sin él, `--ui-warning` |
| `--ui-code-variable` | Variables, y los `{{ }}` de una plantilla. Sin él, `--ui-info` |
| `--ui-code-function` | Llamadas a función, y comandos en bash. Sin él, `--ui-content` |
| `--ui-warning` | El respaldo de los números de un bloque de código |

Cada uno lleva valor de respaldo: si falta, el componente no se rompe, pero
deja de seguir al tema.

**El destructivo no sale de `--ui-danger`.** Ese token está calibrado para
TEXTO sobre las superficies del sistema: en oscuro vale `#f87171` y como
relleno con blanco encima da 2.7:1. Por eso tiene su propia rampa y su texto
se invierte con el tema. Un token semántico de texto no vale como relleno, y
es el error que se comete leyendo el nombre del token.

**Dónde va el alfa lo decide dónde se pinta.** La rampa vive en un
`linear-gradient`, donde un `color-mix` se aplana, así que sus topes son
sólidos. La sombra y el halo viven en un `box-shadow`, donde `color-mix`
sobrevive, así que el token es sólido y el porcentaje lo pone la hoja. El
relieve es la excepción de la excepción: su token trae el alfa dentro, porque
es blanco y el blanco no tiene escalón más claro al que subir para compensar.

**Nombres de color de Tailwind**, expuestos con `@theme inline`: `content`,
`content-muted`, `content-subtle`, `content-invert`, `line`, `line-strong`,
`panel`, `panel-alt`, `canvas`, `danger`, `warning`, `info`, `success` y la
escala `primary-*`.

Un componente que sale en blanco y negro es casi siempre una de estas dos
listas incompleta, no un fallo del componente.

### Iconos: incrustado o slot, según quién los elige

El paquete no depende de ningún set de iconos, y no va a hacerlo: obligar a
instalar uno es la clase de acoplamiento que este paquete existe para quitar.
Eso deja dos formas, y cuál toca no es cuestión de gusto:

- **Incrustado**, con el SVG escrito dentro del componente, cuando el icono lo
  determina el propio componente: la equis de limpiar, el chevron de abrir, la
  marca de elegido, el círculo que gira mientras carga. El consumidor no lo
  elige, así que no hay nada que preguntarle.
- **Slot opcional**, cuando el icono es contenido que el consumidor elige: el
  de un botón, que dice qué hace ese botón y no qué es un botón.

Un caso mixto y cómo se resuelve: el distintivo de un diálogo lo decide su
`tone`, que es un prop del componente, así que el paquete incrusta uno por
tono; y además acepta un slot para quien quiera otro. Nunca queda hueco, y el
paquete sigue sin saber de iconos.

La regla corta: **si el icono se deduce de los props, va incrustado; si lo
aporta quien usa el componente, va en un slot.**

### Un token semántico de texto no vale como relleno

`--ui-danger` y `--ui-primary-500` están calibrados para **texto**. En oscuro
`--ui-danger` vale `#f87171`: como relleno con blanco encima da 2.7:1, por
debajo del mínimo legible.

Un botón destructivo no se pinta con `--ui-danger`. Lleva su propia rampa
—`--ui-btn-danger-from` / `-to`— que la aplicación define aparte. La regla
vale para cualquier superficie con texto encima: **el token dice para qué
sirve, no solo de qué color es**, y el nombre no lo confiesa.

### El alfa: quién lo pone y cuándo se puede

Un token puede traer su alfa dentro (`rgba(232, 80, 2, 0.26)`) o ser sólido y
dejar que el paquete aplique el porcentaje con `color-mix`. La segunda forma
ahorra tokens y coloca la intensidad donde vive el resto de la forma, pero
**no siempre es segura**.

Lightning CSS, que es quien compila el CSS de la aplicación, trata `color-mix`
de tres maneras:

| Dónde aparece | Qué pasa |
| --- | --- |
| En `box-shadow` | Sobrevive intacto |
| En una propiedad simple | Emite el valor plano y el `color-mix` bajo `@supports` |
| Dentro de un degradado | **Se aplana a opacidad plena** |

De ahí salen las dos reglas:

- **Sombras y resplandores** pueden ser tokens sólidos con el porcentaje en el
  paquete.
- **Rampas y reflejos**, que van dentro de `linear-gradient` o
  `radial-gradient`, llevan el alfa dentro del token.

El CSS que el paquete inyecta con `@@once` no pasa por ningún bundler, así que
ahí `color-mix` es seguro en cualquier sitio. Pero esa inmunidad **se pierde
si alguien publica la hoja** con `vendor:publish --tag=zygma-ui-css` y la
importa en su `app.css`: entonces sí entra en Lightning CSS. La vía inline no
es un detalle de implementación; es lo que hace seguro el `color-mix`.

### Compensar alfa con color, y cuándo no se puede

Cuando una intensidad tiene que variar por tema —un halo rinde menos sobre
negro—, la tentación es subir el alfa en oscuro. Eso obliga al paquete a
ramificar por tema, y el paquete no sabe en qué tema está: ninguna línea de su
CSS menciona `.dark`, y esa es la propiedad de la que depende todo el contrato.

La salida es expresar la compensación en **color**: en oscuro, un tono más
claro con el mismo alfa. Funciona para un color tintado, y tiene tres límites.
Los tres llevan a lo mismo —el alfa vuelve dentro del token, uno por tema o
por estado—:

- **El blanco no tiene a dónde subir.** Es el caso que rompe la regla, no una
  esquina de ella. Un relieve blanco que en claro va al 14% y en oscuro al 24%
  no se puede compensar con «un blanco más claro»: el blanco ya está en el
  tope de los tres canales a la vez. Si la superficie es blanca o negra, el
  alfa va dentro del token y no hay conversación. Medido, aplanar ese 24% a
  14% mueve 20 puntos en el filete superior de un botón, que es la línea que
  da el relieve: se ve.
- **Gama.** Para un color tintado, compensar consume margen de canal. El
  naranja de marca pedía `R=267` para igualar exactamente, y 267 no existe;
  con el clamp el desvío fue de 3 puntos, invisible. Un color ya cerca del
  tope de un canal no tiene ese margen.
- **Promediado.** Un token único para varios estados reparte el error entre
  ellos, y crece con el número de estados o con su separación. Este techo no
  depende del color de marca: le pasa a cualquiera.

Medido sobre los dos fondos reales, la compensación de un halo tintado desvía
como mucho 4 de 255 — 1,6%, que en un halo difuminado no se separa a ojo. La
del relieve blanco desvía 20, y por eso ese lleva token por tema.

### El modo degradado de un token sólido

Cuando el porcentaje lo pone el `color-mix` y el CSS **sí** pasa por Lightning
CSS, el fallback que se emite usa el token **sólido, sin el porcentaje**:

```css
/* lo que se emite para un navegador sin color-mix */
box-shadow: 0 1px 1px 0 var(--ui-btn-danger-shade);
/* y el valor real, bajo @supports */
box-shadow: 0 1px 1px 0 color-mix(in srgb, var(--ui-btn-danger-shade) 30%, transparent);
```

O sea que el modo degradado es **sombra y halo a opacidad plena**, no ausentes.
Feo, no roto — pero es un comportamiento que no existía cuando esos valores
eran `rgba` literales, y aparece al tokenizar.

No se evita declarando `browserslist`: medido con `chrome >= 111`,
`safari >= 16.4`, `firefox >= 128`, el bloque `@supports` se sigue emitiendo
igual. Lightning CSS lo pone a la defensiva.

El CSS que el paquete inyecta no tiene este problema **ni este fallback**: ahí
no hay compilador, el `color-mix` viaja solo y o funciona o no se pinta nada.
Es una asimetría real entre los dos caminos, y quien compare los dos bundles
va a pensar que uno de los dos está mal.

## x-zygma-code

Un bloque de código con el lenguaje en la cabecera, botón de copiar y color
puesto en el servidor por `Support\Highlighter`: no carga nada en el
navegador.

```blade
<x-zygma-code lang="php" :code="$fuente" />
```

- **El código entra por `code`, nunca por el slot.** En un slot Blade
  compilaría las llaves y los `@` del propio ejemplo.
- **Para los bloques de un markdown**, `Support\CodeExtension`:
  `str($md)->markdown(['html_input' => 'escape'], [new CodeExtension])`. El
  lenguaje es la primera palabra tras las tres comillas.
- **Lenguajes:** PHP por el tokenizador nativo; JavaScript/TypeScript, bash,
  SQL, CSS, JSON, YAML y marcado (HTML, Blade, Astro, Vue) por reglas. Lo que
  no conoce sale como texto, escapado y sin color.

## x-zygma-callout

Un aviso dentro de un texto, en tarjeta delgada: icono y color de su tono,
un título y el cuerpo.

```blade
<x-zygma-callout tone="warning" title="El error típico">El cuerpo.</x-zygma-callout>
```

- **Tonos:** `note` (un dato), `tip` (un atajo), `important` (la regla del
  tema), `warning` (un error típico) y `caution` (algo que rompe). Sin
  `title`, sale el nombre del tono traducido.
- **Desde un markdown**, `Support\CalloutExtension` convierte una cita que
  empieza con `[!TIPO]` (la sintaxis de GitHub) y acepta un título en la
  misma línea: `> [!TIP] Cuándo usar cada una`. Una cita sin marca sale
  como cita.

## x-zygma-kbd

La tecla de una pista de teclado: un `<kbd>` en línea con borde, el fondo
alterno del panel (`panel-alt`), el texto `content-muted` y la letra de la
interfaz. La etiqueta va en `text` o en el slot; una combinación son varias
teclas con el `+` como texto.

```blade
<p class="text-xs text-content-subtle">
    <x-zygma-kbd size="xs" text="Enter" /> guarda y baja ·
    <x-zygma-kbd size="xs" text="Ctrl" /> + <x-zygma-kbd size="xs" text="Enter" /> agrega una fila
</p>
```

- `size="xs"` es la de una línea de pistas en `text-xs` (22 px de alto); sin
  él, `sm`. Son las medidas de `x-ts-kbd`, para cambiar una por otra.
- **No deja nada antes ni después del `<kbd>`**: «[rueda], trackpad» se lee
  sin un espacio antes de la coma. Lo vigila un test; la vista no termina en
  salto de línea.
- Lleva `font-sans` a propósito: `<kbd>` trae la mono del navegador y del
  preflight de Tailwind.
- Sin `tooltip` ni `borderless`: el tooltip es un atributo más
  (`data-tooltip`), y llega a la tecla como cualquier otro.

## Lo que llega del consumidor

Una librería no decide la autorización, pero sí cómo pinta lo que le llega, y
un fallo aquí lo hereda cada aplicación que la usa (DUI-2). Por eso lo seguro
es el defecto:

- **Iconos de avatar, segmentado y nodo de flujo**: un `Htmlable` —lo que
  devuelve `svg()`— pasa tal cual; un texto se escapa. Marcado en texto, solo
  con `new HtmlString(...)`, que es decir «esto lo armé yo».
- **El `icon` de una opción de select y combobox** es la excepción: viaja en
  JSON y se pinta con `x-html`, así que tiene que ser HTML armado en el
  servidor desde un catálogo propio, nunca texto del usuario.
- **Colores** (`color` de avatar, card, pass, órbita): van dentro de un
  `style`, donde `{{ }}` no escapa CSS. Un valor con `;`, llaves, comillas,
  `url(` o comentarios se descarta (`Support\Color::css`); hexadecimales,
  `var(--ui-…)`, `oklch(…)` y `color-mix(…)` pasan. En select y combobox el
  color de opción va como objeto, y el navegador ignora lo que no es un color.
- **Enlaces** (`href` de botón, enlace de nav, opción de segmentado y nodo de
  árbol): solo relativos o `http`, `https`, `mailto` y `tel`. Un `javascript:`
  o `data:` sale como `#` (`Support\Url::safe`).
- **`search-using`** llama a un método público de tu componente de Livewire:
  cualquiera puede llamarlo con cualquier término. Limita la consulta a lo que
  ese usuario puede ver, como en cualquier acción.

## x-zygma-select

### La forma del catálogo

`options` acepta cuatro formas. La lista plana:

```php
[
    ['value' => 'checking', 'label' => 'Cuenta de cheques'],
    ['value' => 'savings',  'label' => 'Cuenta de ahorro'],
]
```

Con grupos — una opción que lleva `options` dentro. **Un solo nivel**: el
componente aplana en PHP y no anida más:

```php
[
    ['label' => 'América', 'options' => [
        ['value' => 'mx', 'label' => 'México'],
    ]],
]
```

Con retrato — `color` pinta un cuadrado con la inicial, `image` una miniatura:

```php
[
    ['value' => 'bbva', 'label' => 'BBVA', 'color' => '#004481'],
    ['value' => 'otro', 'label' => 'Otro', 'image' => '/img/logo.png'],
]
```

Con icono — `icon` es el SVG ya resuelto en PHP: la lista se pinta en el
navegador, donde no hay `@svg()`. Va con `x-html`, así que es **HTML de
confianza**, armado en el servidor desde un catálogo propio y nunca con texto
del usuario. En el campo cerrado baja con `size`; en la lista mide `size-4`:

```php
['value' => 'pareja', 'label' => 'Pareja', 'icon' => svg('lucide-heart', 'size-4')->toHtml()],
```

### El enlace y el error

Se enlaza como cualquier campo. Con `multiple`, **el dato es un array**: dejar
una cadena en un campo múltiple pinta un chip fantasma.

```php
public ?string $account = null;   // simple
public array $accounts = [];      // multiple
```

El error **no se pasa por prop**. El componente lo busca en la bolsa por el
nombre que lleva su `wire:model`, que es el mismo que usa el validador:

```php
$this->validate(['account' => 'required']);   // el campo se pinta solo
```

Si cambias `multiple` en caliente, cambia también el tipo del dato en el mismo
paso.

### Un catálogo de miles: `search-using`

Cuando el catálogo es demasiado grande para mandarlo en cada render —las
personas de una cuenta, los comercios—, el buscador pregunta al servidor.
`search-using` nombra un método del componente de Livewire que recibe el
término y devuelve las opciones con la forma de siempre (plana; `image` y
`color` siguen valiendo). `options` solo trae lo elegido, para que el campo
cerrado tenga nombre antes de buscar:

```php
#[Renderless]   // buscar no cambia nada: sin esto cada tecla repinta todo
public function buscarPersonas(string $termino): array
{
    return /* como mucho ~50 opciones */;
}

public function elegida(): array   // [] o [la opción de $this->persona]
```

```blade
<x-zygma-select :options="$this->elegida()" search-using="buscarPersonas" wire:model.live="persona" />
```

Al abrir pide la primera página con el término vacío; al escribir, espera
250 ms. Si el método devuelve `[]` con el término vacío, el panel dice
«Escribe para buscar». Solo funciona dentro de un componente de Livewire.

Un catálogo que cambia entre renders —un conteo por opción, otra foto— ya no
vacía el `wire:model`: las opciones viajan en un `<script>` hijo y no en el
`x-data`, así que el componente no se reinicia (DUI-18).

Con buscador, el vacío del panel es el de una tabla en chico: el visor —cuatro
esquinas de cámara que se cierran al aparecer—, el dibujo plano de
`x-zygma-empty` en `sm`, el título y el término en una pill. Sin coincidencias, esquinas de
la marca, corchetes y «Sin resultados para» con lo que se buscó debajo; con
«Escribe para buscar», grises y sin ellos. `empty-text` solo se lee con el
término vacío. Las esquinas son `.zygma-empty-visor` y
`.zygma-empty-esquina-{tl,tr,bl,br}`, de la hoja de `x-zygma-empty`.

### Escape y el foco

Con la lista abierta, Escape la cierra, también desde el buscador. Con la lista
cerrada no lo corta, para que lo oiga quien lo contiene: un diálogo se cierra, y
la celda de una tabla deshace. Al cerrar la lista con el foco dentro —al elegir,
o con Escape—, el foco vuelve al campo (DUI-33).

### Deshabilitado: `disabled`

Visible pero sin abrir, para el campo que todavía no tiene de qué elegir —el
producto antes que el banco—. Ocupa su sitio, así que la pantalla no se
reacomoda al habilitarlo. Es un `<button disabled>` nativo: ni el clic, ni el
foco, ni las flechas ni Enter lo abren, y no lleva la equis de limpiar.

```blade
<x-zygma-select label="Producto" :options="$this->productos()" wire:model.live="producto" :disabled="! $banco" />
```

Deshabilitar no borra el dato: si al cambiar el banco el producto elegido deja
de valer, se vacía en el servidor (`updatedBanco()`).

## x-zygma-autocomplete

Un campo de texto que sugiere mientras se escribe. Frente a `x-zygma-select`
cambia **qué se guarda**: aquí el dato es el texto (`?string`), no el id de
una opción. Es para lo que se escribe a mano pero se repite —la descripción de
un movimiento, un beneficiario, el nombre de una suscripción—. Para guardar
una referencia a otra tabla, el desplegable.

`options` son cadenas sueltas o llevan una línea que las sitúa:

```php
['Netflix', 'Spotify']
[['value' => 'Renta de oficina', 'description' => '12 movimientos']]
```

- **Sin `strict`, cualquier texto vale** y el dato sigue a cada tecla. Usa
  `wire:model`, o `wire:model.live.blur` para validar al salir: con `.live`
  solo, cada letra es una petición. `.blur` sin `.live` no envía nada en
  Livewire 4. El componente reemite `blur` en el elemento del enlace, porque
  el del campo no burbujea hasta él; lo mismo hace `x-zygma-color`.
- **Con `strict`** el dato solo cambia al elegir una sugerencia; al salir, lo
  escrito que no coincide vuelve a lo último aceptado. Coincidir ignora
  mayúsculas y acentos y se queda con la forma de la lista. Vaciarlo vale.
- **`search-using`** igual que en el select: un método `#[Renderless]` que
  recibe lo escrito y devuelve sugerencias con la forma de `options`. Espera
  250 ms entre teclas.
- El filtro local ignora acentos y busca en `value` y en `description`.
- Toma prestadas las hojas de `x-zygma-input` y de `x-zygma-select`: no tiene
  clases propias que tematizar.

## x-zygma-combobox

Elegir de un catálogo escribiendo en el campo mismo: el campo es el buscador.
Guarda el `value` de la opción y enseña su `label`, como `x-zygma-select`;
`options` tiene su misma forma, sueltas o en grupos, y la misma cara a la
izquierda: `image` (URL), `color` (el cuadrado con la inicial, el de un banco
sin logo) o `icon` (SVG ya resuelto en PHP, de una lista cerrada: va con
`x-html`). El filtro busca solo en el label. Es el editor de una
columna de catálogo en una celda de captura, donde se llega con Tab y no se
suelta el teclado.

- **Lo tecleado no es el dato.** Sin escribir, el campo enseña el label de lo
  elegido y la lista sale entera; solo lo tecleado filtra (sin acentos ni
  mayúsculas). Al salir sin elegir, el campo vuelve a lo elegido.
- **Teclas.** ↑↓ mueven el resaltado. Enter elige el resaltado y dispara
  `zygma-cell-enter`, que burbujea, con `detail.value` —el mismo aviso que la
  fecha de celda—; sale en el siguiente tick, cuando el valor ya llegó al
  `x-model`, y el Enter nativo no sigue. Tab elige el resaltado solo si se tecleó o se movió con las flechas
  (llegar y salir no cambia nada) y no se previene.
  Escape cierra la lista abierta; con la lista cerrada pasa, para que la celda
  deshaga.
- **`cell`**: el campo es la celda misma, como en Excel (DUI-36). Llena el
  `<td>` (`absolute inset-0`, `px-4`, el texto a los 16 px de la celda) sin
  borde, radio, sombra ni anillo propios: el recuadro de la activa, el único
  rectángulo, lo pinta el motor encima. Sin rótulo, pista ni error propios;
  toma el foco y abre la lista al montarse. El error lo pone quien lo sabe con
  `x-bind:aria-invalid`, que tiñe el fondo. La lista se ancla al `<td>`, pegada
  a su borde y al menos de su ancho, recta, sin sombra ni brillo.
- **La primera tecla reemplaza lo elegido**, aunque el texto aún no esté
  seleccionado: quien teclea justo al llegar no escribe «BBVAn».
- **`query`** es una expresión de JS, como la de `x-model`: lo primero
  tecleado, que filtra al montarse. La celda le pasa la tecla que la abrió.
- **`options-from`** es otra expresión de JS, evaluada donde se monta: las
  opciones, con la forma de `options` (sueltas o en grupos, con su cara). Es
  para una celda cuyo catálogo depende de su fila —el producto, del banco de
  la misma fila— (DUI-40): el molde de `@editor` es uno por columna, así que su
  JSON es el de la columna entera. Reemplaza a `options`, se lee una vez al
  montarse y `null` cuenta como lista vacía. El label en reposo lo resuelve
  la celda con las mismas opciones.

```blade
<x-zygma-combobox cell x-model="borrador" query="tecleado" options-from="opcionesDeFila" />
```
- La lista sale al `body` y se ancla al campo: la caja con scroll de una
  tabla no la recorta.

### Dentro de un `<template>`

Su JS y la hoja del panel entran con `@once` en el primer combobox que se
pinta. Si ese primero va dentro de un `<template>` —el `x-if` del editor de
una celda—, solo esa plantilla los trae: abrir antes la celda de otra fila
deja `zygmaCombobox` sin registrar. Adelántalos fuera de la plantilla, con las
mismas claves, y el componente ya no los repite:

```blade
@once('zygma-ui.select-styles')
    <style>{!! app('zygma-ui.select-styles') !!}</style>
@endonce
@once('zygma-ui.combobox')
    <script>{!! app('zygma-ui.combobox') !!}</script>
@endonce
```

## x-zygma-checkbox

Un checkbox nativo escondido y una caja que pinta su estado: el de las
pantallas de acceso de la app de origen. Sí o no, o una de varias sobre un array.

```blade
<x-zygma-checkbox wire:model="form.is_active" label="Activa" description="Sigue generando fechas de pago." />

<x-zygma-checkbox wire:model="accept_terms" required>
    Acepto los <a href="{{ route('public.terms') }}">términos</a>
</x-zygma-checkbox>
```

- **Varias sobre un array**: cada una con su `value` y el mismo `wire:model`,
  dentro de `x-zygma-checkbox.group`. Con `value`, la casilla se marca inválida
  pero no imprime el mensaje; lo imprime el grupo una vez, buscando por
  `field`. El grupo es un `fieldset` con `legend`.

```blade
<x-zygma-checkbox.group label="Permisos" field="permissionList" class="flex-row flex-wrap gap-4">
    <x-zygma-checkbox wire:model="permissionList" value="ver" label="Ver" />
    <x-zygma-checkbox wire:model="permissionList" value="crear" label="Crear" />
</x-zygma-checkbox.group>
```

- **`indeterminate`** es el «algunos» de un «todos» (la cabecera de una tabla,
  la columna de la matriz de permisos). No es un atributo HTML sino una
  propiedad, así que viaja como `data-mixed` y un observador la copia: pasa
  el prop **aunque empiece en `false`**, o el observador no se monta y la
  cabecera no llega nunca a «algunos». Con él, la casilla suele ir con
  `wire:click` en vez de `wire:model`.
- `size="sm"` es la caja de 16 px de una tabla; sin él, 18 px.
- **`cell`** es la casilla de una celda de captura (DUI-37): la caja de 16 px,
  sin rótulo ni anillo —el foco es de la celda y su recuadro el único— y con
  `tabindex="-1"`. El input, invisible, cubre la caja: el clic lo cambia sin
  que tome el foco, que va a la celda (el ancestro con `[tabindex]` más
  cercano), así que las flechas la siguen moviendo. Se enlaza con
  `x-model="borrador"` y el nombre va en `aria-label`. Espacio es de la celda:
  el input nunca tiene el foco.

```blade
<x-zygma-checkbox cell x-model="borrador" aria-label="Frecuente" />
```

- Para encender algo que cambia la pantalla, un interruptor y no esto.

## x-zygma-color

Un color en hexadecimal (`?string`, `#rrggbb` en minúsculas). La muestra abre
el `<input type="color">` del sistema; el campo acepta lo escrito a mano y lo
normaliza: «#ABC» o «abc» llegan como `#aabbcc`, y lo que no es un color no
llega al dato. Vacío es `null`.

```blade
<x-zygma-color label="Color de la tarjeta" wire:model.live="form.color"
              :colors="[['value' => '#004481', 'label' => 'BBVA'], '#820ad1']" />
```

- `colors` son los sugeridos, radios debajo del campo: hexadecimales sueltos o
  con `label`, que es su nombre accesible. Lo que no es un hexadecimal se
  descarta, porque va a un `style`.
- Con `strict` solo quedan los sugeridos, sin campo ni selector: una paleta
  cerrada.
- No trae la paleta de Tailwind (`red-500`): guarda hexadecimales, que es lo
  que guardan las cuentas.

## x-zygma-fold

El mismo trabajo que `x-zygma-select` —elegir de un catálogo, con búsqueda y
teclado— con la lista **dentro del padre** en vez de flotando encima.

Cuál toca:

| Situación | Componente |
| --- | --- |
| Un campo en un formulario, con sitio de sobra alrededor | `x-zygma-select` |
| Varios apilados en una columna estrecha, donde un panel flotante taparía a sus vecinos | `x-zygma-fold` |
| El contenedor recorta lo que se sale (`overflow: hidden`, una card, un rail) | `x-zygma-fold` |
| Hacen falta grupos o retratos por opción | `x-zygma-select` |

Cuatro cosas que no se leen en sus props:

- **El alto lo manda `rows`, no el catálogo.** Abierto mide `rows × 2rem` con
  dos opciones y con trescientas, y filtrar con el buscador no lo cambia: es
  lo que evita que lo de abajo baile mientras se escribe.
- **Elegir no pliega.** El pliegue se cierra con su disparador o con Escape.
  En un panel embebido, esconder la lista al primer clic estorba más que ayuda.
- **Con `multiple` el valor es un array** y el disparador resume —«2
  elegidos»—, sin enumerar lo elegido: en una columna de 216px la lista de
  nombres se corta en el segundo y deja de decir cuántos hay.
- **El catálogo admite las dos formas**, y las normaliza en PHP:

```php
['activo' => 'Solo activos']                        // el mapa corto
[['value' => 'activo', 'label' => 'Solo activos']]  // la lista de pares
```

- **Un catálogo de miles: `search-using`**, igual que en el select (DUI-6). El
  buscador llama a ese método de tu componente con el término, espera 250 ms
  entre teclas y pinta lo que devuelve; `options` solo trae lo elegido. Al
  abrir pide la primera página con el término vacío, y si devuelve `[]` dice
  «Escribe para buscar». El método es una acción pública: limita la consulta
  a lo que ese usuario puede ver.

```blade
<x-zygma-fold :options="$this->proveedorElegido()" search-using="buscarProveedores" wire:model.live="proveedor" />
```

Lo que **no** hace —y es de `x-zygma-select`—: grupos y retratos por opción.

## Los tamaños de una tabla

La barra de una tabla —buscador, filtros, chip de fecha y botones— va a una
sola medida, que se decide con `size` y no con clases en cada vista (DUI-15).
Un formulario se queda con el tamaño de siempre.

| `size` | Alto | Gramática | Dónde |
| --- | --- | --- | --- |
| `sm` | 32 px | `h-8 rounded-lg px-2.5 text-sm`, iconos de trazo fino | la piel normal de zygmatables |
| `xs` | 28 px | `h-7 rounded-md px-2 text-[13px]`, iconos de trazo fino | la piel densa |

- `x-zygma-input` y `x-zygma-select` aceptan `sm` y `xs`; sin `size`, 36 px.
- `x-zygma-fold` y `x-zygma-date-filter` miden 32 px de base y aceptan `xs`.
- `x-zygma-btn` mide 32 de base (`sm`) y acepta `xs`; `md`, 38.
- `variant="secondary"` es la acción que acompaña a la principal en un pie
  —Cancelar, Guardar y agregar otro—: el cristal de `zygma-dialog-chrome` con
  borde, para que junto al primario no se lea como texto suelto. Sin
  `zygma-dialog.css` importada queda en `bg-panel` con su borde. `ghost` sigue
  siendo para barras y grupos, donde un borde por botón sobra.
- `pill` redondea del todo sin cambiar el alto, con un punto más de relleno; en
  `ghost` lleva filete, porque sin relleno un borde redondo sin línea no se lee
  como botón. Es el botón suelto de una barra delgada (DUI-14).
- Con prefijo o sufijo, el campo mide lo mismo que sin ellos.
- Debajo de `sm`, todo lo que se escribe —campos, buscadores, editores de
  celda— mide 16 px (`text-base`) y vuelve a su tamaño desde `sm`: Safari de
  iOS amplía la página al enfocar un campo más chico y no la devuelve (DUI-48).

```blade
<x-zygma-input size="xs" icon="lucide-search" placeholder="Buscar" wire:model.live.debounce.300ms="buscar" />
<x-zygma-select size="xs" placeholder="Todas las personas" :options="$personas" wire:model.live="persona" />
<x-zygma-date-filter size="xs" wire:model.live="fecha" />
<x-zygma-btn size="xs" variant="ghost">Filtros</x-zygma-btn>
```

## x-zygma-date-filter

Un chip `[Fecha | operador | valor | ×]` para filtrar por fecha. Se enlaza con
`wire:model` a **un arreglo**, no a dos propiedades:

```php
public array $fecha = ['from' => null, 'to' => null];

$query->when($this->fecha['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
      ->when($this->fecha['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d));
```

- **Filtra solo con `from` y `to`.** Cada operador ya llega resuelto en un
  rango ISO con los extremos que hagan falta en null: «después del 18 ago» es
  `from` 19 ago y `to` null. Las claves `op`, `date` y `days` que vienen al
  lado son para volver a pintar el chip; no filtres por ellas.
- **Quitar el chip deja `from` y `to` en null**, no el arreglo vacío.
- **Si la pantalla siempre filtra por un rango, `:removable="false"`.** El
  chip no lleva la ×. Sin eso, quitarlo deja «+ Fecha» mientras el servidor
  devuelve el rango de siempre, y parece que no hay filtro.
- **Elegir un operador pide lo que falta**: «entre» abre al momento Desde y
  Hasta; «es el», «después de» o «antes de» sin fecha abren los atajos.
  «Entre» no toca el `wire:model` hasta Aplicar: con Volver o Escape el chip
  queda como estaba (DUI-16).
- **Si solo pones `from`/`to` desde el servidor**, el chip deduce el operador:
  un día es «es el», un extremo abierto es «después de»/«antes de», dos fechas
  son «entre». «En los últimos N días» solo se conserva si lo eligió el usuario.
- **Los atajos van por `shortcuts`**, por clave. Por defecto miran al pasado
  (`today`, `yesterday`, `this_week`, `this_month`, `last_month`,
  `last_30_days`); para un vencimiento, `tomorrow`, `this_weekend`,
  `next_week`, `in_2_weeks`, `in_4_weeks`. Cuentan desde `today`, que por
  defecto es el de la aplicación.
- Mide 32 px, el alto de los controles de zygmatables.

## x-zygma-day-picker

Un solo día, `[‹ | vie 2 oct | ›]`, para lo que se consulta día a día. Se
enlaza con `wire:model` a **una cadena ISO**:

```php
public string $dia;   // '2026-10-02'
```

```blade
<x-zygma-day-picker wire:model.live="dia" :max="now()->toDateString()" />
```

- Las flechas mueven un día **en el cliente** y no pasan de `min`/`max`: no
  hace falta un método `moverDia()` en el componente de Livewire.
- Con el foco en el día, ← y → hacen lo mismo que las flechas; ↓ abre el panel.
- `format="long"` lo lee entero —«Viernes 2 de octubre»—; por defecto,
  «Vie 2 oct». El ancho no cambia al moverse de día: el botón reserva el de la
  etiqueta más larga del año en ese formato.
- El panel ofrece Hoy y Ayer —solo si caben entre `min` y `max`— y otro día
  con `x-zygma-calendar`. Sale al `body`, como los de abajo.

## x-zygma-calendar

El calendario en línea: el mes en cuadrícula, la semana desde el lunes y ‹ ›
para cambiar de mes. Es el que usan por dentro el chip de fecha y el selector
de día, y se pone suelto donde haga falta elegir una fecha **en vez de un
`<input type="date">`**, que cada navegador pinta a su manera y no sigue el
tema.

```php
public ?string $dia = null;      // '2026-10-06'
public array $rango = [];        // ['2026-10-06', '2026-10-09']
```

```blade
<x-zygma-calendar wire:model.live="dia" :max="now()->toDateString()" />
<x-zygma-calendar range wire:model.live="rango" />
```

- Arriba lleva un campo para **escribir** la fecha —con `range` dos, Desde y
  Hasta— **por secciones**: día, mes y año, y cada una llena salta a la
  siguiente (`12101998` queda `12/10/1998`). Un día de 4 a 9 o un mes de 2 a 9
  se completan con cero; Backspace en una sección vacía vuelve a la anterior;
  pegar una fecha entera la reparte. El formato sale del idioma y **el usuario
  lo cambia** con el botón de al lado (`dd/mm/aaaa`, `mm/dd/aaaa`,
  `aaaa-mm-dd`): se guarda en `localStorage` y lo siguen todos los
  calendarios. Un año de dos cifras es de este siglo salvo que caiga más de
  diez años en el futuro (`98` es 1998). Con Enter o al salir elige el día;
  si no es una fecha o cae fuera de `min`/`max`, marca el campo
  (`aria-invalid`) y no aplica. Dentro de un formulario, Enter en Desde pasa a
  Hasta, y en Hasta envía solo con los dos puestos.
- Con `range`, el primer clic marca el inicio y el segundo el fin, en el orden
  que sea; al pasar el ratón se ve el rango antes de cerrarlo. **A medio
  elegir, el modelo vale `[desde, null]`**: si el servidor filtra con
  `wire:model.live`, que espere a tener los dos.
- `min` y `max` apagan los días de fuera y las flechas de los meses de fuera.
  `today` fija el día marcado; sin él, el de la aplicación.
- Una línea separa el campo del mes. Con `bleed` va de lado a lado del marco
  que lo envuelve y no solo del calendario: el marco tiene que estar
  posicionado (`relative`, o el `fixed` de un panel).
- `autofocus` lleva el foco al día elegido —o a hoy— al aparecer. Úsalo al
  abrirlo dentro de un panel: los días se pintan varios ticks después, y un
  `$nextTick` desde fuera no los encuentra.
- Va **sin marco**: suelto en una pantalla, mételo en un `x-zygma-panel` o en
  una card. Mide 16rem de ancho; con `range`, 18rem.
- Con el foco en un día, las flechas mueven el día y RePág y AvPág, el mes.
- Cada elección sale como evento `pick` con el valor nuevo en `detail`
  (`x-on:pick="..."`). Úsalo para actuar al elegir —cerrar un panel, aplicar—
  en vez de un `$watch` sobre el modelo, que llega una vuelta tarde.
- **`cell`** es el editor de la fecha de una celda de captura (DUI-38), como el
  combobox de celda: el campo es la celda, de borde a borde y sin borde propio,
  y el mes va en un panel teletransportado y anclado al `<td>`, recto, sin
  sombra y sin tomar el foco. Sin `range`. Se teclea de corrido: `23/10`,
  `23/10/26` o `23/10/2026` en el orden del formato elegido, con cuatro cifras
  delante año-mes-día, u «hoy»; mientras se teclea, el mes salta a la fecha
  que se lee y la resalta. **El modelo cambia solo al decidir**: Enter, Tab,
  salir o un clic en un día. Enter dispara `zygma-cell-enter`, que burbujea,
  un tick después, con la fecha ya en el `x-model`; si lo tecleado no es una
  fecha, marca el campo (`data-invalido`) y no sigue, y Tab o salir lo
  descartan. El clic en un día no lleva aviso: la celda guarda al cambiar el
  borrador. Escape no se corta: es de la celda. `query`, como en el combobox,
  es la tecla con la que se abrió. Una celda vacía puede llegar como `''`.

```blade
<x-zygma-calendar cell x-model="borrador" query="tecleado" x-bind:aria-invalid="error ? 'true' : null" />
```

### Los paneles salen al body

El menú de `x-zygma-date-filter`, el de `x-zygma-day-picker` y el panel de `x-zygma-select` se teletransportan
al `body` y se anclan a su disparador con `x-anchor`, en `position: fixed`, así
que no los recorta una card con `overflow-hidden` y se recolocan solos al hacer
scroll. Necesitan el plugin `anchor` de Alpine: Livewire 3 y 4 ya lo traen; sin
Livewire, regístralo tú. El clic fuera excluye el panel a mano: si escribes un
envoltorio con `@click.outside`, haz lo mismo con `$refs.panel?.contains()`, o
un clic dentro del panel lo cerrará.

Todos los paneles flotantes —select, autocompletar, combobox, chip de fecha,
selector de día y el menú de formato del calendario— llevan la superficie del
diálogo, el cristal con su reflejo de esquina y su sombra, **si la aplicación
importa `zygma-dialog.css`** en su `app.css`. Si no la importa, se quedan con su
respaldo: `bg-panel`, o el tinte del select. No la inyectan con `@once`: una
`<style>` dentro de un `x-teleport` rompe el árbol de Alpine, y en la raíz
Livewire la añade en una respuesta y no en la otra. Los editores de celda se
quedan rectos y sin sombra, como Excel.

El cristal se suma a `shadow-*` y `ring-*` de Tailwind: un anillo de foco o
una sombra sobre `zygma-dialog-chrome` se ven.

`x-anchor` solo recalcula la posición cuando cambia su referencia. Por eso los
tres la pasan como un objeto nuevo en cada apertura (`{ getBoundingClientRect,
contextElement }`): con el elemento de siempre, el panel se quedaba donde
estaba el disparador al cargar la página, o en la esquina si estaba oculto.

## x-zygma-tree

Un árbol de navegación: carpetas que se abren y hojas que llevan a algún
sitio. Se le pasa la estructura entera:

```blade
<x-zygma-tree label="Componentes" variant="guides" :items="[
    ['label' => 'Formulario', 'count' => 9, 'children' => [
        ['label' => 'Campo', 'href' => route('campo'), 'icon' => 'lucide-text-cursor-input'],
        ['label' => 'Calendario', 'href' => route('calendario'), 'active' => true],
    ]],
    ['label' => 'Correos', 'href' => route('correos')],
]" />
```

- Una entrada con `children` es **carpeta** y se abre con un clic; una con
  `href`, **hoja**, y es un enlace. Una carpeta empieza abierta si contiene la
  entrada `active`; `open` lo fuerza.
- `variant`: `guides` —líneas conectadas con codo, carpeta abierta o cerrada,
  contador en un círculo naranja, la activa como pestaña con su barra y un
  punto donde el codo la toca— o
  `tiles` —cada hoja en un cuadro teñido de su `tone`, y el contador de la
  carpeta activa en sólido—.
- `:icons="false"` quita todos los iconos. El `icon` de cada entrada es un
  nombre de blade-icons; sin `svg()` se usan los de carpeta y archivo del
  paquete.
- `tone` (success, warning, danger, info, primary) solo pinta en `tiles`.
- `new` marca una hoja recién publicada con un punto verde; `navigate`, que
  su enlace vaya con `wire:navigate`.
- El teclado es el del patrón de árbol de WAI-ARIA: una sola entrada en el
  orden de Tab, y desde ella ↑ ↓ → ← Inicio Fin y Enter.

## x-zygma-matrix

La malla de puntos que dibuja una silueta y la recorre una onda. Es fondo de
marca, no un patrón decorativo: cada punto saca su peso del **canal alfa** de
la imagen.

De ahí salen las tres reglas que deciden si una silueta funciona:

- **Va en negro sólido, con transparencia alrededor.** El color lo pone el
  componente. Un SVG ya coloreado sigue dibujándose, pero entonces hay dos
  fuentes de color y una miente.
- **Nada por debajo de dos pasos sobrevive.** Con el `step` por defecto, eso
  son 18px: ni contornos, ni interiores, ni líneas finas. La prueba es entornar
  los ojos. Por debajo de 8 la malla deja de parecer una trama y empieza a
  parecer una imagen.
- **Si la trama va detrás de texto, `fade`.** Una silueta que llega al pie
  compite con lo que hay que leer; `fade="0.3"` apaga el último tercio y sube
  el dibujo.

`scale` por encima de 1 saca la silueta por los lados, que es lo que se quiere
cuando la trama es fondo a sangre y lo que no se quiere en una columna
estrecha: a 1.15 sobre un panel de 504px, el dibujo sale de 580 y se recorta.

**El reparto del rango en claro está medido, no estimado.** Sobre la captura,
con la primera versión el punto de silueta daba 11.3:1 contra el papel y el de
fondo 1.28:1: eso no es una trama con un dibujo dentro, es una mancha flotando
sin malla alrededor. Repartido —fondo ~1.7:1, silueta ~5.7:1— se ven las dos
cosas y ninguna grita. Si retocas `base` o `silueta` para claro, vuelve a
medirlo: a ojo, el fondo siempre parece que sobra y es justo lo que falta.

**Sobre papel claro los puntos no van en naranja.** A la opacidad que pide un
fondo, el naranja se lava contra el papel y la silueta deja de leerse: queda
una textura sin dibujo. Por eso `colorLight` es el neutro oscuro y el acento
vuelve con la onda —`accent`—, que es cuando hay algo que señalar: el punto
vira hacia ese tono conforme la luz lo alcanza. En oscuro los dos son el mismo
naranja y no cambia nada.

**`wave` decide cómo se mueve la luz, y lo decide la silueta.** `anillo` se
expande desde un punto y enciende una forma compacta entera; `barrido` cruza el
lienzo de lado a lado y enciende en orden lo que se cruza, que es lo único que
hace legible una silueta hecha de trozos separados —barras, dígitos, un reloj
de arena—. Con esas, el anillo las ilumina todas a la vez y no se lee nada.

Una onda se pide desde fuera y nace donde se pulsó, aunque el clic caiga fuera
del lienzo —si nace fuera, entra por el borde más cercano: medirlo desde el
punto real deja la cresta llegando tarde y sin fuerza cuando el formulario está
lejos—:

```js
window.dispatchEvent(new CustomEvent('zygma-matrix-wave', {
    detail: { x: evento.clientX, y: evento.clientY },
}));
```

**Si no se mueve, mira `data-trama` en el canvas**: dice `animando`, `quieto`
—el sistema pide menos movimiento— o `sin-silueta`. Sin ese dato esto se
diagnostica a ciegas, y ya costó una tanda de pruebas y una causa equivocada.

## x-zygma-reveal

Una onda de luz que descubre una forma al pasar, y no deja nada detrás.

Es el reverso de `x-zygma-matrix`, y la razón de que exista está medida: **la
trama dibuja con tinta, y sobre papel claro la tinta o se pierde o ensucia.**
No hay término medio. Con luz sí lo hay, porque en claro se comporta como un
reflejo sobre el papel y en oscuro como lo que es.

Cuál usar:

| Situación | Componente |
| --- | --- |
| El fondo tiene que enseñar una forma reconocible, y el tema claro importa | `x-zygma-reveal` |
| Se quiere textura, grano, carácter técnico | `x-zygma-matrix` |
| El fondo va detrás de mucho texto | `x-zygma-reveal`, que cede mejor |

Tres cosas que no se leen en sus props:

- **El oro no es un color, es un salto.** Un dorado plano sobre papel claro da
  1.1:1 —invisible— y el mismo dorado como filo sobre un cuerpo de brasa da
  5.4:1: se lee contra el cuerpo, no contra el papel. Por eso el revelado va en
  tres tonos por tema (`revealEdge` / `reveal` / `revealCore`, y sus `*Light`).
  En claro el oro se consigue moviendo el **tono** hacia el ámbar; en oscuro sí
  se puede subir la luz. Pasado un tono h≈80 ya es latón, y deja de ser la marca.
- **En reposo la onda se para donde la forma se ve entera, y eso se calcula.**
  Fijarlo en mitad del ciclo parece lo mismo y no lo es: con la banda tendida y
  la forma en la mitad alta, el centro de la marca caía a media opacidad.
- **El bucle cierra sin costura porque el recorrido sale de la geometría.** La
  banda tiene que quedar fuera de la pantalla en los dos extremos; si se fija a
  ojo y no llega a salir, al reiniciar salta una cuña entera de un lado al otro,
  una vez por vuelta. Y el avance no es lineal: lento por el centro, donde está
  la forma, rápido por los extremos, donde no hay nada que ver.
- **La banda va estrecha y casi sin desenfoque.** Lo que aparece tiene que ser
  la forma, no una mancha con su contorno. El ambiente sí va muy difuso, que
  para eso es ambiente.
- **Con `prefers-reduced-motion` la onda se para en el centro de la forma**, no
  desaparece: un fondo que se apaga del todo deja media pantalla vacía sin
  explicar por qué.

Si no se ve, mira `data-onda` en el canvas: dice `animando`, `quieto` o
`sin-forma`.

## x-zygma-empty

El dibujo de una lista vacía. Lo que decide es **por qué** está vacía, porque
cada causa pide una salida distinta:

| `cause` | Cuándo | La salida que suele acompañarlo |
| --- | --- | --- |
| `nothing` | Todavía no hay nada que mostrar | Ir a lo último que hubo, o crear lo primero |
| `filter` | Hay datos, pero el filtro no encontró ninguno | Quitar o ampliar el filtro |

Dos dibujos con el mismo idioma —un escáner que lee y nada que se quede
encendido—: `drawing="stamps"` (por defecto, isométrico: una hoja donde cada
registro es una huella de la marca) y `drawing="days"` (plano: el libro
agrupado por día).
`size="sm"` lo baja de 200×119 a 120×71, para dentro de un panel: es el que
pinta `x-zygma-select` con buscador cuando no hay coincidencias.

```blade
<x-zygma-empty :cause="$filtrado ? 'filter' : 'nothing'">
    <x-slot:mark><x-mi-app.logo-trazo /></x-slot:mark>
    <p class="text-base font-semibold text-content">No hay cambios este día</p>
</x-zygma-empty>
```

- **La marca de las huellas va por el slot `mark`**: las formas de un dibujo de
  512×512 **sin color**, que lo pone el componente (gris en las huellas, la
  marca tenue en el lugar de hoy). Un `fill` propio en el trazo gana al heredado y las huellas
  salen del color del archivo. Sin slot, un sello genérico.
- **El slot por defecto va debajo del dibujo**, en columna centrada. Sin slot,
  el componente es sólo el dibujo y la maqueta de alrededor es de quien lo usa.
- **El claro sale de `--ui-relief`.** Sobre casi blanco la misma opacidad pesa
  mucho menos que sobre el lienzo oscuro: con `--ui-relief: 1` la tinta pasa a
  `--ui-content-muted`, las opacidades se multiplican por 1.45 y el suelo se
  calienta con la marca. Sin el token, el dibujo sale con el peso del oscuro y
  en claro se lava.
- Con `prefers-reduced-motion` se queda quieto en su mejor fotograma: el
  escáner a medio camino.

## x-zygma-sheet

La ilustración de cabecera de una importación, decorativa (`aria-hidden`): una
hoja de cálculo en isométrico de la que se levanta una fila y cae como ficha
sobre una pila. El mismo sistema que `drawing="stamps"` de x-zygma-empty.

```blade
<div class="flex h-[230px] items-center">
    <div class="flex-1">…título y «Descargar plantilla»…</div>
    <x-zygma-sheet :color="$marca" :logo="$logoUrl" class="hidden h-full w-[45%] py-5 pr-6 sm:block" />
</div>
```

- **El tamaño lo pone quien lo monta.** El SVG llena su caja con `meet` y el
  `viewBox` se ajusta a lo dibujado; sin alto ni ancho no ocupa nada.
- **`color`** es el acento: la fila marcada y la ficha nueva. Sin prop,
  `--ui-primary-500`. Los neutros salen de `--ui-panel`, `--ui-panel-alt`,
  `--ui-canvas`, `--ui-content`, `--ui-content-muted` y `--ui-content-subtle`,
  con el claro de `--ui-relief`, como el vacío.
- **`logo`** es la URL de una imagen, mejor cuadrada: va tendida en isométrico
  sobre la ficha nueva, en lugar del disco del acento, y con su propio color.
  Sin logo, el disco.
- Un solo movimiento, la ficha que viaja, en bucle de 5 s; con
  `prefers-reduced-motion` se queda a mitad del viaje.

## x-zygma-iso

Figuras isométricas de las herramientas de una tabla, una etiqueta por figura y
decorativas (`aria-hidden`): la hoja de x-zygma-sheet, con su cabecera, y lo que
le pasa.

```blade
<x-zygma-iso.edit :logo="$logoUrl" class="h-40 w-full" />    {{-- el cursor salta de celda --}}
<x-zygma-iso.capture :logo="$logoUrl" class="h-40 w-full" /> {{-- las filas caen una a una --}}
<x-zygma-iso.import :logo="$logoUrl" class="h-40 w-full" />  {{-- un archivo baja y la llena --}}
<x-zygma-iso.export :logo="$logoUrl" class="h-40 w-full" />  {{-- se enciende y sube un archivo --}}
```

- **La hoja se importa desde la app**, no se inyecta:
  `@import "../../vendor/zygma/zygma-ui/resources/css/zygma-iso.css";`. Van
  dentro de desplegables teletransportados y de Livewire, donde un `<style>`
  rompe el árbol de Alpine.
- **El tamaño lo pone quien la monta.** Las cuatro comparten la misma caja, así
  que a igual tamaño la hoja no salta al cambiar de una a otra.
- **`logo`** es la URL de una imagen, mejor cuadrada: va tendida en la cabecera
  de la hoja. Sin logo, o con un esquema que no es seguro, un disco del acento.
- El acento es `--zygma-iso-acento`, `--ui-primary-500` si nadie lo cambia. Los
  neutros salen de `--ui-panel`, `--ui-panel-alt`, `--ui-canvas`,
  `--ui-content`, `--ui-content-muted` y `--ui-content-subtle`, con el claro de
  `--ui-relief`.
- **`zygma-iso-suelo`** es el suelo de un escenario, para la caja que lleva la
  figura: el piso de x-zygma-empty con la reja isométrica en `--ui-line-strong`,
  desvanecida hacia los bordes.
- Se mueven siempre, en bucle de 3.6 s, y cada una sale de su pose quieta: una
  figura que aparece (de `display: none` a visible) empieza por el fotograma
  que dice qué pasa. Con `prefers-reduced-motion` se queda en esa pose.

## x-zygma-card, x-zygma-pass, x-zygma-scene, x-zygma-exploded, x-zygma-orbit

Geometría física ISO/IEC 7810 ID-1, y **escalan con su contenedor**: todo va en
`cqw`. Quien decide el tamaño es el ancho del padre, no un prop.

```blade
{{-- Bien: el contenedor manda --}}
<div class="w-80"><x-zygma-card bank="BBVA" last4="4821" /></div>
```

Fijar alto, `font-size` o un ancho al propio componente rompe la proporción.

`x-zygma-scene` monta el objeto 3D: el anverso en el slot por defecto y el
reverso en `back`. Los dos slots deben tener la misma proporción — el reverso
se posa sobre el anverso y toma su tamaño.

Los materiales metal y cromo del pase son shaders WebGL que el componente
inyecta una vez por página, con respaldo en CSS. Cada estilo trae su
material; `material` lo cambia sin cambiar la cara (`style="mirror"
material="metal"`: la marca al centro sobre el metal de access). En `mirror`, la esquina superior derecha lleva el `id`; sin él, «Miembro
desde» con `since`, que entonces no se repite al pie. El QR lo genera
`bacon/bacon-qr-code` si está instalado; sin él, el pase sale sin QR y no falla.

Los dos últimos estilos (DUI-3) siguen la anatomía de su objeto real:

- `lanyard`, el gafete de evento, va en lino (`linen`, la trama en CSS sin
  imágenes). El nombre de pila va solo y en grande, el apellido y el cargo
  debajo, y `tier` es la banda del rol al pie («Ponente», «Staff»), en el
  color del texto con la letra en el de la marca.
- `club`, la tarjeta de socio, va en metal y en horizontal. `tier` es el
  protagonista, sesgado y en grande («Oro»); al pie, la persona con «Miembro
  desde» y el número junto al QR.

`linen` también viste a cualquier otra cara (`material="linen"`) y a la
tarjeta bancaria (`finish="linen"`).

`x-zygma-exploded` es el despiece: la tarjeta o el pase van en el slot, el
escenario gira en diagonal y la pieza se separa en sus cinco capas —base,
material, velo, luz del borde y grabado—, con el nombre de cada una junto a su
canto, y vuelve a juntarse. Juntas suman la pieza tal cual: se pinta una vez
por capa y cada copia conserva solo la suya, por la clase `zygma-body` de la
raíz de la tarjeta y del pase.

```blade
<div class="w-[40rem]">
    <x-zygma-exploded radius="5.9cqw">
        <x-zygma-pass brand="Zygma" name="Ana Torres" />
    </x-zygma-exploded>
</div>
```

- `:loop="false"` la deja quieta, en diagonal y separada; igual con movimiento
  reducido. `radius` es el de la pieza (5.9cqw en vertical), para el plano de
  cada capa.
- Solo la copia del material arranca Alpine (el shader del metal y del cromo);
  las demás llevan `x-ignore`. Solo la primera se anuncia: las demás van con
  `aria-hidden`.
- Deja a la izquierda el aire de los nombres y arriba el de las capas al
  subir: dale un contenedor más ancho que la pieza sola.

`x-zygma-orbit` es un sistema solar: lo del slot al centro, quieto y de frente
—el pase, el logo—, y los planetas de `items` girando en anillos inclinados.
Pasan por detrás del sol en la mitad lejana del anillo y por delante en la
cercana, porque comparten el mismo espacio 3D.

```blade
<x-zygma-orbit :items="$instituciones" :rings="3" glow="#eb691e">
    <img src="/images/zygma.svg" alt="Zygma">
</x-zygma-orbit>
```

- `items` tiene la cara del combobox: `label`, e `image` o `color` (la
  inicial sobre ese color). Se reparten entre los anillos; el primero es el
  más cercano y el más rápido (`duration`, y cada uno de fuera tarda más).
- `tilt` y `lean` inclinan y ladean los anillos; `sun` y `size` son los
  anchos del sol y de cada planeta, en `cqw`. `labels`, `dust` (puntos en el
  anillo) y `glow` (un halo que respira) son opcionales.
- Al pasar el puntero, cada planeta enseña su nombre en un tooltip y se
  detiene solo su anillo; los demás siguen. Con movimiento reducido, no gira.

## Al escribir documentación de estos componentes

Blade reconoce una etiqueta de componente aunque venga dentro de un bloque de
código o entre backticks, así que un ejemplo escrito en una vista `.blade.php`
se compila como si fuera una llamada real y rompe el archivo. Envuélvelo en la
directiva que apaga el compilador.

Esa directiva actúa **también dentro de un comentario `{{-- --}}`**: se procesa
antes de que los comentarios se descarten, así que escribir su nombre en un
comentario abre un bloque que se traga el archivo entero.

## Dónde va la hoja de un componente

Cada componente trae su CSS. Dónde se pone no es gusto: hay tres sitios y cada
uno falla de una forma distinta.

| Dónde | Cuándo | Qué falla si te equivocas |
| --- | --- | --- |
| **Dentro del elemento raíz**, con `@once` | El componente es único y estable en la página: una barra de navegación, un diálogo | — |
| **Fuera del raíz**, con `@once` | Nunca | Dos elementos raíz: un componente Livewire cuya vista sea solo esto revienta con `MultipleRootElementsDetectedException` |
| **Importada desde el CSS de la aplicación** | El componente es ubicuo: un botón, un campo | — |

Las dos trampas, en orden de cuándo muerden:

**El elemento raíz.** Un `@once` con `<style>` antes del raíz produce dos
nodos de primer nivel. Se descubre tarde y lejos —en la aplicación que lo
consume, no en el paquete—, así que cada componente tiene un test que cuenta
las raíces con `DOMDocument` y afirma que hay una.

**La primera instancia.** `@once` mete la hoja en la PRIMERA aparición del
componente. Si esa instancia concreta desaparece en un repintado de Livewire,
la hoja se va con ella y el resto de la página se queda sin estilo. Con un
componente ubicuo —cuarenta botones dentro de tablas y diálogos que se
repintan— eso pasa; con uno que vive en el layout, no.

De ahí la regla: **dentro del raíz cuando el componente es único y estable;
importada cuando es ubicuo y su primera instancia puede desaparecer.**

## Al escribir tests sobre estos componentes

Los componentes inyectan su CSS y su JS dentro del propio HTML, así que **un
aserto sobre el documento entero cuenta también lo inyectado**. Ha mordido tres
veces:

| Lo que parecía | Lo que pasaba |
| --- | --- |
| `assertStringNotContainsString('wire:navigate', $html)` | El JS lo nombra en un comentario |
| `substr_count($html, '.zygma-select-field')` | Aparece en varios selectores de la misma hoja |

La salida es acotar antes de asertar: extrae la etiqueta con una expresión
regular, o cuenta un atributo que solo exista en el marcado —`:data-cerrado=`,
`role="combobox"`— en vez de una clase que el CSS también menciona.

Y dos más que no son del paquete pero salen en el mismo sitio:

- **El chasis de la aplicación ya trae `role="dialog"`**, así que buscarlo a
  secas para comprobar que un diálogo está abierto pasa por el motivo
  equivocado. Busca su `aria-labelledby`.
- **Livewire emite `wire:key` en cada nodo**, así que buscar `key` para
  distinguir un icono encuentra cualquier cosa.

### Un test fija la condición previa, no el resultado

Hay una familia de fallos que se repite en estos componentes y que un test de
HTML **no puede ver**: el servidor renderiza el marcado correcto, el navegador
no enseña nada, y la suite queda en verde. Cuatro en un solo día:

| Qué se rompía | Qué decía el HTML |
| --- | --- |
| Un diálogo detrás de la raíz de Livewire | Correcto; Livewire lo descartaba |
| Una caja medida con `display: none` | Correcto; `offsetWidth` daba cero |
| Un `<x-slot:icon>` pegado al `>` | Un `@endslot` literal que nadie miraba |
| Un `@svg(...)` sin clase de tamaño | El SVG entero, con su `path`, a 0×0 |

Lo que se ve en el navegador —un tamaño, una animación, una capa encima de
otra— no se puede asertar sin navegador. Lo que sí se puede fijar es **la
condición sin la cual el efecto es imposible**:

- que las raíces del render sean exactamente una,
- que la clase que engancha la regla de CSS esté puesta,
- que no quede un `@endslot` literal fuera de un bloque de código,
- que el elemento que hay que medir no dependa de `display`.

Esa es la forma que tienen los tests de este paquete, y es deliberada. Cuando
añadas un componente, la pregunta no es «¿cómo compruebo que se ve bien?» sino
**«¿qué tiene que ser cierto para que pueda verse bien?»** — eso es lo
comprobable, y lo otro se mira.

## Pruebas

El paquete se prueba sin base de datos: de un componente se comprueba el HTML
que renderiza.

```bash
cd vendor/zygma/zygma-ui && vendor/bin/phpunit
```

## x-zygma-dialog

`tone` decide el color del distintivo y su icono, y son cuatro: `danger`,
`warning`, `info` y `success`. El icono va incrustado porque lo deduce el
propio prop; el slot `icon` lo reemplaza cuando el diálogo habla de una cosa
concreta —una llave, un archivo— y no de su gravedad.

**`inline` pinta la caja sola, en el flujo.** Se va el telón, la pantalla
completa, el foco robado y el `aria-modal`: un diálogo modal atrapa la
atención, y uno que vive dentro de una página no lo hace y no debe fingir que
sí. Sigue siendo `role="dialog"` porque sigue siendo una caja con su título y
sus acciones.

Sirve para dos cosas: enseñar un diálogo sin abrirlo —una galería de
variantes— y montar una confirmación dentro de una página en vez de encima de
ella.

**`align` describe el diálogo entero, no solo su pie.** Con `end` —el valor por
defecto— el azulejo y el título van a la izquierda y las acciones a la derecha:
es la forma de un diálogo que se lee de un vistazo y se responde. Con `center`
todo se apila por el eje, el azulejo sube a la mitad, crece a `lg`, gana halo y
lleva su luz al centro, y el título cae debajo un escalón más grande.

Centrado es para el diálogo que se LEE antes de responder: uno que explica algo,
o que dice por qué no se puede hacer lo que pediste. Sin nada que lo flanquee,
un distintivo plano se queda corto sosteniendo la mitad superior de la caja, y
por eso el halo entra solo con `center` en vez de dejarse al consumidor.

Centrado, además, el reflejo de esquina cede al **amanecer** del panel —tres
luces en el borde de arriba— teñido del tono: un reflejo de esquina en una caja
simétrica la inclina hacia un lado.

`effect` pasa al distintivo: `beam`, `comet` o `lava`, como en `x-zygma-tile`.

Sin `dismiss` no se emite ningún gancho de Livewire: ni Escape, ni clic en el
telón. Para una decisión que hay que tomar y no esquivar.

## x-zygma-slide

El mismo diálogo anclado a un costado y a todo el alto. Trae su anatomía
—azulejo con tono, título, cuerpo y pie opcional— y **comparte su hoja**:
`zygma-dialog-chrome` y `zygma-dialog-backdrop` son las mismas clases. Duplicarlas
daría dos superficies que se separan la primera vez que alguien calibre una.

| Prop | Tipo | Qué hace |
|---|---|---|
| `open` | `bool` | Cerrado no pinta nada, ni su hoja |
| `title` | `string` | El titular, al lado del azulejo |
| `tone` | `string` | `danger`, `warning`, `info` (por defecto) o `success` |
| `side` | `string` | `right` (por defecto) o `left`: de qué costado entra |
| `width` | `string` | `sm`, `md` (por defecto), `lg` o `xl` —24, 28, 36 y 48 rem—, o una medida CSS (`32rem`, `40vw`). Nunca más ancho que la pantalla |
| `height` | `string` | `full` (por defecto) ocupa el costado entero; `auto` o una medida (`28rem`, `60vh`) lo deja flotando arriba, con 1rem de margen y las cuatro esquinas redondas |
| `dismiss` | `?string` | Método Livewire que lo cierra. Ata el aspa, el telón y la tecla de escape |
| `name` | `string` | Prefijo del `id` del título, para `aria-labelledby` |

```blade
<x-zygma-slide :open="$abierto" title="Nombre ante el banco" dismiss="cerrarAyuda">
    <x-slot:icon>@svg('lucide-user-round')</x-slot:icon>

    <p>La explicación larga, con el sitio que necesite.</p>
</x-zygma-slide>
```

**Sin `dismiss` no dibuja el aspa** ni escucha la tecla de escape: un panel que
no sabe cerrarse no debe prometer que sí.

**El cuerpo se desplaza por dentro**, no la página. Un panel a todo el alto cuyo
contenido empuje el documento deja el título fuera de la pantalla justo cuando
hace falta para saber qué se está leyendo.

**Se teletransporta al `body`, y el diálogo no.** `position: fixed` deja de
anclarse a la ventana en cuanto un ancestro tiene `transform`, `filter`,
`perspective` o `contain`. Un panel que se suelta al lado de un campo no puede
exigir que nadie use ninguna de esas cosas por encima. Medido en un asistente
por pasos cuyo carril usa `translateX`: el panel salía a `y: -353`, fuera de la
pantalla, con `display: flex` y `opacity: 1` — el DOM decía que estaba visible.

El diálogo no lo necesita porque sus consumidores lo montan en la raíz de su
vista; si algún día uno deja de hacerlo, le pasará lo mismo.

**El canto pegado a la pantalla no lleva radio.** Una esquina redonda contra el
borde del navegador deja ver el telón por el hueco y el panel parece despegado
de nada.

**El slot `rail` lleva acciones sobre el propio panel** —ampliarlo, abrir la
página completa—: una columna de 44 px del lado que mira al centro, y el
contenido pasa a una tarjeta apartada del marco. Debajo de `sm` el panel ya
ocupa la pantalla, así que la columna desaparece y las mismas acciones van en
fila en la cabecera, junto al aspa (DUI-48). El slot se pinta dos veces y CSS
esconde una: no pongas `id` ni `x-ref` dentro.


### Una ficha rápida flota; una ayuda ocupa el costado

Con `height` propio el panel deja de ser un costado y pasa a ser una ficha:
un perfil, los datos de una tarjeta. Se queda arriba, cerca de lo que lo
abre, y el cuerpo se desplaza por dentro si no cabe. Una medida que no sea un
número con unidad conocida (`rem`, `em`, `px`, `vw`, `vh`, `dvh`, `svh`, `%`)
cae al valor por defecto: va a un atributo `style` y no se deja pasar
cualquier cadena.

```blade
<x-zygma-slide :open="$perfil" title="Ana Torres" width="sm" height="auto" dismiss="cerrar">
    …
</x-zygma-slide>
```
## x-zygma-nav

Barra horizontal con paneles. Cuatro piezas, y el reparto no es decorativo:

```blade
<x-zygma-nav>
    <x-slot:bar>
        <x-zygma-nav.trigger for="productos">Productos</x-zygma-nav.trigger>
        <x-zygma-nav.link href="/precios">Precios</x-zygma-nav.link>
    </x-slot:bar>

    <x-zygma-nav.panel for="productos">…</x-zygma-nav.panel>
</x-zygma-nav>
```

**El disparador y su panel van en slots distintos, atados por el `for`.** No es
verbosidad: los paneles viven dentro de una caja común que es la que cambia de
tamaño al pasar de uno a otro. Si cada panel fuera hijo de su disparador sería
su propio globo, y ese cambio de tamaño —que es lo que hace que la barra se vea
cara— no existiría.

Tres detalles que explican por qué el código está escrito así:

- **Los paneles están siempre montados y en posición absoluta.** Así medir el
  alto del que va a entrar no mueve nada de lo ya pintado, y la caja puede ir a
  su tamaño ANTES de enseñarlo en vez de dar un salto. Un panel cerrado lleva
  `inert`, así que no lo alcanza el tabulador.
- **La primera aparición no transiciona.** Ni la píldora ni la caja: no hay un
  «desde» del que salir, así que se vería a la píldora viajar desde el origen y
  a la caja crecer desde cero. Se colocan con la transición apagada, se fuerza
  una lectura del layout, y luego se encienden.
- **El sentido de entrada sale de la posición, no del tiempo.** Ir del primer
  disparador al tercero entra por la derecha; al revés, por la izquierda.

Los retardos del puntero se ajustan con `open-delay` y `close-delay`. Cerrar
tarda más que abrir a propósito: hace falta margen para bajar en diagonal del
disparador al panel sin perderlo por el camino.

El disparador señalado se marca con un **fondo tintado**, no con una píldora
que se desliza. Es lo que hace laravel.com, y a este tamaño el desplazamiento
apenas se lee: costaba medir cajas y compensar el primer reflow para conseguir
un efecto que casi nadie distingue.

**Lo que no hace, a propósito:**

- **No detecta colisiones** contra los bordes de la ventana. La caja se ancla
  al principio de la barra o centrada bajo ella —`align`—. Si necesitas un
  panel que se recoloque solo junto a un borde, eso es otro componente.
- **No tiene cajón de móvil.** Por debajo de 48rem la caja deja de flotar y
  ocupa el ancho, y eso es todo. Un menú de este tamaño pide otra cosa:
  laravel.com monta un cajón a pantalla completa con navegación en dos niveles
  en vez de reutilizar sus paneles. Es una segunda implementación, no un media
  query.

## x-zygma-flow

Visor de flujos. Recibe dos listas —nodos y aristas— y coloca el diagrama;
no se dan posiciones ni tamaños.

| Prop | Tipo | Qué hace |
|---|---|---|
| `nodos` | `array` | Las cajas. Claves de cada una en la tabla de abajo |
| `aristas` | `array` | Las líneas: `desde`, `hasta`, y opcionales `etiqueta`, `trazo`, `rama` |
| `direccion` | `string` | `TB` (por defecto), `BT`, `LR` o `RL` |
| `vista` | `string` | `tarjeta` (por defecto) o `compacta`: cuadrado con el rótulo debajo |
| `ramas` | `array` | `['clave' => ['rotulo' => '…', 'tono' => 'success']]`; pinta los botones en el nodo que bifurca |

| Clave del nodo | Qué hace |
|---|---|
| `id` | Lo que `desde` y `hasta` nombran |
| `titulo`, `detalle`, `pie` | Texto principal, secundario y el de la banda inferior |
| `icono` | Un `Htmlable`: `svg('lucide-user-plus')`. Un texto se escapa. Sin él, un disco |
| `tipo` | `evento`, `decision`, `accion`, `fin` o `error`: tiñe el azulejo del icono |
| `estado` | `ok`, `error`, `espera`, `corriendo`, `inactivo` u `omitido`: pone la insignia |
| `accion` | Rótulo de un botón en el nodo (solo en `vista="compacta"`) |
| `rama` | A qué rama pertenece, para encenderla con los botones |

```blade
<x-zygma-flow
    :nodos="[
        ['id' => 'alta', 'tipo' => 'evento', 'titulo' => 'Alta solicitada',
         'icono' => svg('lucide-user-plus'), 'detalle' => 'Desde el formulario',
         'pie' => 'UserController', 'estado' => 'ok'],
        ['id' => 'valida', 'tipo' => 'decision', 'titulo' => '¿Correo válido?'],
    ]"
    :aristas="[
        ['desde' => 'alta', 'hasta' => 'valida', 'etiqueta' => 'Sí', 'trazo' => 'punteado'],
    ]"
/>
```

### Los conjuntos son cerrados

Cuatro trazos (`solido` por defecto, `punteado`, `debil`, `vivo`), seis
estados, dos vistas, cuatro direcciones. Cada opción nueva es una decisión más
en cada diagrama; un componente de documentación que pide decisiones deja de
usarse. `tipo` y `estado` son ejes independientes y opcionales.

### El icono del nodo es un `x-zygma-tile`

Teñido por `tipo`: `evento` → info, `decision` → warning, `fin` → success,
`error` → danger; sin tipo, neutro. En `vista="compacta"` el cuadrado es el
nodo entero y se tiñe por su cuenta.

### Una arista `vivo` lleva un haz

Un tramo de luz recorre la línea de principio a fin, del color de la rama
elegida o, sin rama, del de «en curso». Con `prefers-reduced-motion` queda solo
el guion de base.

### El botón de un nodo es una compuerta

Pulsarlo abre el paso en el lienzo: la arista que le llega y las de aguas abajo
se encienden en verde con el haz, el nodo pasa a `ok` y los que esperaban
(`inactivo`, `espera`) pasan a `corriendo`. Otra compuerta cerrada detiene la
señal. Es solo visual y no se deshace; para persistirlo, el componente emite
`zygma-flow-accion` con `{ nodo: id }` en `detail`:

```blade
<div x-on:zygma-flow-accion="$wire.aprobar($event.detail.nodo)">
    <x-zygma-flow :nodos="$nodos" :aristas="$aristas" vista="compacta" />
</div>
```

### Dagre va dentro del paquete

Es la única librería de terceros que se empaqueta: 17 KB comprimidos, inline
con el resto del JS, una vez por página y solo en las que pintan un flujo. Para
actualizarla se copia el `dist` de npm encima de `resources/js/dagre.min.js`.

### Fuera de alcance

Arrastrar nodos, conectarlos a mano, minimapa. Esto documenta un proceso;
editarlo es otro componente.

## x-zygma-inspector

El detalle de lo elegido en una columna a la derecha que **empuja** el
contenido: lo de al lado sigue a la vista y se pasa de un elemento a otro con
el inspector abierto. Es el de Bitácora › Actividad. Para lo que interrumpe,
`x-zygma-slide`.

```blade
<div class="flex min-h-0 flex-1">
    <ol class="min-w-0 flex-1">…</ol>

    @if ($entrada)
        <x-zygma-inspector title="Negación de reactivación" time="Hoy a las 01:31:52"
            summary="Ana García negó la reactivación de la cuenta de Oscar Martínez."
            close="$wire.set('entrada', null)">
            <x-slot:icon>@svg('lucide-user-cog')</x-slot:icon>

            <x-zygma-inspector.section title="Evento">
                <x-zygma-inspector.item label="Cuándo">8 oct 2026, 01:31:52</x-zygma-inspector.item>
            </x-zygma-inspector.section>
            <x-zygma-inspector.section title="Persona" layout="cells">
                <x-zygma-inspector.item label="Usuario" mono>@ana.garcia</x-zygma-inspector.item>
                <x-zygma-inspector.item label="Rol">Administradora</x-zygma-inspector.item>
                <x-zygma-inspector.item label="Correo" wide>ana@despacho.mx</x-zygma-inspector.item>
            </x-zygma-inspector.section>
        </x-zygma-inspector>
    @endif
</div>
```

- **Va como hermano del contenido, en un `flex` en fila.** En `lg` mide 23rem
  y empuja; por debajo entra por encima desde la derecha, con telón.
- **`close` es una expresión de Alpine** y llega a la equis, al telón y a
  Escape. Sin ella, no hay ninguno de los tres.
- **El ancho no se anima:** el contenido de al lado se encogería cuadro a
  cuadro, recortando sus textos. Entra con movimiento el contenido del panel,
  y sólo al aparecer.
- **La fila elegida** la marca quien pinta la lista, con un color distinto del
  hover: `aria-current="true"` con `bg-primary-500/7` y una barra de 2px a la
  izquierda (`shadow-[inset_2px_0_0_var(--ui-primary-500)]`).
- **`layout` de la sección:** `rows` (por defecto) pone nombre y valor lado a
  lado, para lo que se compara; `cells` los pone de dos en dos con el nombre
  encima, y `wide` hace que uno ocupe la fila. Una celda suelta al final
  tiene que ser `wide`, o su hueco se ve del color de la línea.
- **El item** acepta `mono` (IP, hash, ruta) y `muted` (lo que falta). El
  valor se parte donde haga falta: va en un `<dl>`, no en una tabla, porque
  zygmatables no deja partir las dos primeras columnas de las tablas ajenas.
- **`resizable`** deja arrastrar su borde izquierdo desde `lg`, entre `min` y
  `max` en px (288 y 640 por defecto, y nunca más de media pantalla), o
  moverlo con ← → en pasos de 16px. Con `persist="registros"` el ancho se
  guarda en `localStorage`; sin `persist` dura hasta recargar. La manija es la
  misma del rail: una franja de 8px entre las columnas, `| : |`, con tres
  puntos tenues al centro, que la columna reserva con padding. El borde y los
  puntos se encienden en primario al pasar el cursor, al enfocarla y al
  arrastrar.

## x-zygma-rail

La barra de la izquierda de una pantalla con lista y detalle: filtros,
archivos, secciones. Es sólo la columna —ancho, filete y scroll—; lo de dentro
llega por el slot. Es la de Bitácora › Registros.

```blade
<div class="flex min-h-0 flex-1 max-lg:flex-col">
    <x-zygma-rail label="Filtrar registros" resizable persist="registros">
        <section>…</section>
    </x-zygma-rail>

    <ol class="min-w-0 flex-1">…</ol>
</div>
```

- **`width`** es el ancho de partida desde `lg` (`15rem`); por debajo va
  arriba, a todo lo ancho, con el filete abajo.
- **`resizable`** deja arrastrar su borde derecho, entre `min` y `max` en px
  (192 y 384 por defecto, y nunca más de media pantalla), con ← → en pasos
  de 16px. `persist` como en el inspector, con su propia clave.
- **El ancho vive en una variable de `<html>`** (`--zygma-w-rail-{persist}`), no
  en la columna: el morph de Livewire reescribe los atributos de la columna en
  cada respuesta y se perdería. Por eso tampoco hay que ponerle `wire:ignore`.
- **Con `persist`, la primera pintura sale con `width`** y salta al guardado
  cuando arranca Alpine. En el inspector no se nota: se abre con Alpine ya
  arrancado.

### Sus secciones: x-zygma-rail.section y x-zygma-rail.option

Lo de dentro del riel, con su propia hoja: no hace falta zygmatables para que
se vea como en Zygma. Cada sección es un encabezado con icono y una lista;
cada opción, un botón con su cuenta a la derecha.

```blade
<x-zygma-rail label="Filtrar comandos" resizable persist="comandos">
    <x-zygma-rail.section title="Tipo">
        <x-slot:icon>@svg('lucide-layers')</x-slot:icon>

        @foreach ($tipos as $clave => $nombre)
            <x-zygma-rail.option wire:key="tipo-{{ $clave }}" wire:click="$set('tipo', {{ \Illuminate\Support\Js::from($clave) }})"
                :active="$tipo === $clave" :empty="$conteos[$clave] === 0" :count="$conteos[$clave]">
                <span class="truncate">{{ $nombre }}</span>
            </x-zygma-rail.option>
        @endforeach
    </x-zygma-rail.section>
</x-zygma-rail>
```

- **`active`** la pinta puesta, con el filete a la derecha, y pone
  `aria-current="true"`. **`empty`** la apaga cuando no hay nada con ese valor,
  salvo que esté puesta: la elegida no se atenúa aunque se quede en cero.
- **`count`** es opcional; sin él, la opción no lleva cuenta.
- **Los atributos van al botón** (`wire:click`, `data-tooltip`), salvo
  `wire:key`, que va al `<li>`: es el que Livewire compara en un bucle.
- **La clave va con `{{ Js::from() }}`, no con `@js()`.** Dentro de una
  etiqueta de componente Blade no compila directivas: `@js($clave)` llega
  tal cual al navegador y el clic no hace nada.
- **Las secciones van una tras otra**, sin envoltorio: de la segunda en
  adelante llevan un filete encima.
- **El estado puesto** tiñe con la escala `--color-primary-*` si la app la
  tiene y, si no, con mezclas de `--ui-primary-500`. En oscuro lo decide la
  clase `.dark` del documento.

## x-zygma-tile

Distintivo de tono: un icono centrado en una caja teñida por lo que significa.
Es el de la esquina de `x-zygma-dialog` y el del nodo de `x-zygma-flow`; suelto,
abre la primera columna de una lista.

| Prop | Tipo | Qué hace |
|---|---|---|
| `tone` | `?string` | `danger`, `warning`, `info` o `success`: color e icono incrustado. Sin tono, caja neutra para un dato que no es un estado |
| `size` | `string` | `sm` 32 px, `md` 36 px (por defecto), `lg` 56 px; icono de 16, 18 y 24 |
| `light` | `string` | Origen de la luz del tinte: `top-left` (por defecto; `top` si es redondo), `center`, `top`, `right`, `bottom`, `left`, `top-right`, `bottom-left`, `bottom-right` |
| `round` | `bool` | Medalla: círculo con un segundo aro fino por dentro. Para la cabecera de una sección o junto a un título |
| `halo` | `bool` | Luz quieta alrededor |
| `pulse` | `bool` | Anillo que late cada dos segundos; con `prefers-reduced-motion` queda quieto |
| `effect` | `?string` | Movimiento por dentro: `beam` (un haz que cruza y descansa), `comet` (un punto de luz que recorre el borde) o `lava` (cera que sube y baja). Se excluyen entre sí y se combinan con `halo` y `pulse` |
| `label` | `?string` | Nombre para el lector de pantalla. Sin él, `aria-hidden` |

```blade
<x-zygma-tile tone="warning" />
<x-zygma-tile tone="info" size="lg">{{ svg('lucide-credit-card') }}</x-zygma-tile>
<x-zygma-tile tone="danger" pulse label="Pide atención" />
<x-zygma-tile tone="info" effect="beam">{{ svg('lucide-radio') }}</x-zygma-tile>
<x-zygma-tile class="text-(--ui-primary-500)"><x-mi-marca /></x-zygma-tile>
<x-zygma-tile tone="info" size="sm" round>{{ svg('lucide-globe') }}</x-zygma-tile>
```

### El relieve: hacia fuera en los dos temas

El tinte es una luz que nace en una esquina. En oscuro el color aclara esa
esquina y la caja sale; en claro la oscurece, y una sombra arriba se lee como
un hueco: la caja parecía abollada. Con `--ui-relief: 1` en el tema claro el
color se va al espejo de la luz —empujado hacia el borde— y del lado de la luz
queda un canto blanco. `light` sigue mandando: el componente calcula el punto
y su espejo para cada una de las nueve posiciones.

Con la luz abajo (`bottom*`) se sigue viendo hundido en claro, y no tiene
arreglo: el ojo supone que la luz viene de arriba.

### Cuándo moverse

Un efecto es para una pieza, no para una lista: `beam` para lo que acaba de
cambiar, `comet` para lo que está en curso, `lava` para una cabecera que
decora. Si se mueve todo, nada llama la atención. En una fila de varios, la
lava arranca cada uno en otro punto del ciclo para que no se muevan a la vez.

### El icono: incrustado por tono, o el del slot

Sin slot, el componente incrusta uno por tono. Con slot, va el del consumidor
y el azulejo solo lo dimensiona; un SVG que traiga clase de tamaño o `width`
conserva la suya.

### Todo sale de `currentColor`

El componente escribe `text-{tono}` y la hoja deriva de ahí el borde, el tinte
y el halo. El color del azulejo sin tono va en `@layer components`, por debajo
de las utilidades, así que cualquier `text-*` del consumidor gana. Para un
color fuera de los cuatro tonos —la marca— basta esa clase y el SVG con
`fill="currentColor"`.

### Cuatro tonos, y la marca es identidad

Regla D18 de la app de origen: el tratamiento sale de lo que significa. La marca no
es un estado, así que no es un tono; se pinta por clase como en el ejemplo.

### Cuándo latir

`pulse` es para lo que pide una decisión ahora. Si late todo, no late nada.

### Trampas

- `@svg('…')` sin clase renderiza un SVG sin tamaño; dentro del azulejo lo
  cubre `--zygma-tile-icon`.
- Un azulejo sin `label` es decoración. Lleva `label` cuando no haya texto al
  lado que diga lo mismo.

## x-zygma-group

Une varios controles en una sola pieza: un marco, y un filete entre cada dos.
Lo que va dentro lo decides tú.

| Prop | Tipo | Qué hace |
|---|---|---|
| `size` | `string` | `sm` (por defecto) o `md`. El redondeo casa con el del botón del mismo tamaño |
| `label` | `?string` | Nombre para el lector de pantalla; pone `role="group"`. Sin él no hay rol, porque un grupo sin nombre solo añade ruido |

```blade
<x-zygma-group label="Portapapeles">
    <x-zygma-btn variant="ghost">Copiar</x-zygma-btn>
    <x-zygma-btn variant="ghost">Cortar</x-zygma-btn>
    <x-zygma-btn variant="ghost">Pegar</x-zygma-btn>
</x-zygma-group>
```

### De aquí salen el partido, el paso y la paginación

No son componentes: son este grupo con otra cosa dentro.

```blade
{{-- Botón partido: la acción y su menú --}}
<x-zygma-group>
    <x-zygma-btn variant="ghost" wire:click="guardar">Guardar</x-zygma-btn>
    <x-zygma-btn variant="ghost" aria-label="Más formas de guardar">{{ svg('lucide-chevron-down') }}</x-zygma-btn>
</x-zygma-group>

{{-- Paso --}}
<x-zygma-group x-data="{ n: 1 }">
    <x-zygma-btn variant="ghost" x-on:click="n--">−</x-zygma-btn>
    <input x-model="n" class="w-12 text-center font-mono text-sm" inputmode="numeric">
    <x-zygma-btn variant="ghost" x-on:click="n++">+</x-zygma-btn>
</x-zygma-group>

{{-- Campo con prefijo --}}
<x-zygma-group>
    <span class="grid place-items-center px-3 font-mono text-xs text-content-subtle">https://</span>
    <input class="w-56 px-3 text-sm" placeholder="ejemplo.com">
</x-zygma-group>
```

Un campo dentro del grupo pierde su borde y su fondo solo; el anillo de foco
se dibuja hacia dentro para no salirse del marco.

### Dentro del grupo un botón no se levanta

`x-zygma-btn` sube un píxel al pasar el puntero. Suelto es un acuse de recibo;
dentro de un marco deja un agujero, así que la hoja lo anula y el acuse lo da
el fondo.

## x-zygma-selection

La barra de lo seleccionado en una tabla (DUI-14): el contador, las acciones
juntas en un `x-zygma-group` y, si se le pide, la equis que vacía la selección.

```blade
<x-zygma-selection :count="count($seleccion)" clear="limpiarSeleccion">
    <x-zygma-btn variant="ghost" wire:click="asignar">Asignar</x-zygma-btn>
    <x-zygma-btn variant="ghost" wire:click="restablecer">Restablecer</x-zygma-btn>
    <x-zygma-btn wire:click="despachar">Despachar</x-zygma-btn>
</x-zygma-selection>
```

- **El contador lleva su plural** («1 seleccionado», «8 seleccionados») y va en
  una región `aria-live`.
- **En 0 se esconde con `hidden`, no sale del DOM**: una región `aria-live` que
  aparece de golpe no se anuncia.
- **La equis solo con `clear`**, el nombre de la acción de Livewire que vacía
  la selección. Sin él no hay equis: el paquete no inventa acciones.
- Las acciones son botones normales del slot; el grupo solo los junta.

## x-zygma-segmented

Elegir uno de unos pocos con todos a la vista. Cuando no caben, eso es un
desplegable (`x-zygma-fold`) y no esto.

| Prop | Tipo | Qué hace |
|---|---|---|
| `options` | `array` | Mapa corto `['grid' => 'Grid']`, o lista de pares con `value`, `label` y los opcionales `icon` y `href` |
| `name` | `?string` | El `name` de los radios. Sin él se inventa uno: dos grupos con el mismo nombre se roban la selección |
| `value` | `?string` | Cuál está elegido |
| `size` | `string` | `sm` (por defecto) o `md` |
| `label` | `?string` | Nombre del grupo para el lector de pantalla |
| `variant` | `string` | `segmented` (por defecto) o `pills` |
| `iconsOnly` | `bool` | Solo en `pills`: la píldora se queda con el icono y el rótulo pasa a `sr-only` |

```blade
<x-zygma-segmented
    name="vista"
    wire:model.live="vista"
    value="grid"
    label="Cómo se ven los registros"
    :options="[
        ['value' => 'grid', 'label' => 'Rejilla', 'icon' => svg('lucide-layout-grid')],
        ['value' => 'list', 'label' => 'Lista',   'icon' => svg('lucide-list')],
    ]"
/>
```

### Son radios nativos, y por eso no trae JavaScript

Un `<label>` por opción con su `<input type="radio">` en `sr-only` dentro. De
ahí salen gratis las flechas del teclado, un solo punto de tabulación para
todo el grupo y `wire:model`, que va a los radios; la clase y el resto de
atributos van al contenedor.

`sr-only` y no `display: none`: escondido del todo, el radio sale del grupo y
el teclado deja de recorrerlo.

### Una opción con `href` es un enlace

Cuando lo que cambia es la página —un filtro que vive en la URL—, la opción se
pinta como `<a>` con `aria-current="page"` en vez de como radio. Así se
comparte, se abre en otra pestaña y vuelve con el botón de atrás.

### `pills`: cuando son muchas y no caben en una línea

```blade
<x-zygma-segmented variant="pills" name="cuenta" wire:model.live="cuentaId" :options="[
    ['value' => '', 'label' => 'Todas'],
    ['value' => $a->id, 'label' => $a->alias, 'icon' => svg('lucide-credit-card')],
]" />
```

Piezas sueltas que envuelven, cada una con su marco. Lo elegido lleva el
**acento de marca** y no el gris de la ficha: el acento significa selección, que
es exactamente lo que es (D18).

No lleva la clase `zygma-group`: una pista con una ficha que envuelve a dos
renglones no significa nada, así que aquí no hay pieza única y no hay marco que
deshacer.

**Una opción con valor vacío llega como `''`, no como `null`.** Es la opción
«Todas» de un filtro. Si la consulta distingue, normalízalo: `$this->cuentaId ?: null`.

**`iconsOnly` para un selector de icono.** La píldora se vuelve cuadrada y el
rótulo pasa a `sr-only`, que es lo único que sigue nombrando la opción: una
píldora con solo un icono dentro no tiene nombre accesible. Sustituye a los
`role="radio"` escritos a mano, que además se quedaban sin flechas del teclado.

### El peso de la letra no cambia al elegir

Una negrita es más ancha, y con el ancho cambiando el grupo da un salto en
cada pulsación. La diferencia la hacen el fondo y el color.

## x-zygma-input

Un campo de texto con su rótulo, su error y su pista. Con `rows` es un área.

| Prop | Tipo | Qué hace |
|---|---|---|
| `label` | `?string` | El rótulo, atado al campo por `for`/`id` |
| `hint` | `?string` | Una línea bajo el campo |
| `required` | `bool` | Asterisco decorativo más «(obligatorio)» para el lector de pantalla |
| `type` | `string` | `text` por defecto; cualquiera de los nativos |
| `rows` | `?int` | Con él, el control es un `<textarea>` de ese alto |
| `prefix` / `suffix` | `?string` | Lo que acompaña a lo que se escribe: `$`, `%`, `@` |
| `icon` | `?string` | Un icono de blade-icons a la izquierda (`lucide-search`, la lupa de un buscador); no va con afijo ni con `rows`, y sin `svg()` se ignora |
| `size` | `string` | `md` (36 px), `sm` (32) o `xs` (28); ver «Los tamaños de una tabla» |
| `money` | `bool` | El campo enseña `1,250.50` y la propiedad enlazada guarda **125050** |
| `decimals` | `int` | Los decimales de la moneda; `2` por defecto |
| `id` | `?string` | Fija el id; sin él se inventa uno |

```blade
<x-zygma-input label="Alias" wire:model="form.alias" placeholder="Cómo la llamas" required />
<x-zygma-input label="Monto" type="number" min="0" step="0.01" prefix="$" wire:model="form.monto" />
<x-zygma-input label="Notas" rows="4" wire:model.blur="form.notas" />
```

- **`cell`**, con `rows`, es el editor de una celda de captura para un texto
  largo (DUI-42), como el combobox o el calendario de celda. El área sale al
  `body` y se ancla encima del `<td>`, desde su esquina; mide lo mayor entre
  24rem y el td y crece de 3 a 8 líneas (`field-sizing: content`), con el
  recuadro de la activa crecido. `x-model` va al `<textarea>` y escribe en
  vivo; `x-bind:maxlength` también llega. Abre con el cursor al final, nunca
  con todo seleccionado. Enter avisa con `zygma-cell-enter` un tick después;
  Mayús o Alt+Enter, salto de línea. ⤢ lleva la misma área a un panel grande
  y centrado con la forma de `x-zygma-dialog` (su caja y su telón, el
  distintivo en la cabecera y `x-zygma-btn` en el pie; DUI-43), con `title-from` de título (una expresión de JS, evaluada en la
  celda), Guardar —`zygma-cell-save`: guarda y se queda— y Cancelar; ahí Enter
  es salto de línea, Ctrl o Cmd+Enter guarda y Escape vuelve. Tab y Escape del
  área anclada son de la celda: como el área vive en el `body`, Tab y la
  salida del foco se oyen en `window` con `dentro()`, y su Escape se reenvía
  desde la raíz, que sí está en la celda.

```blade
<x-zygma-input cell rows="3" x-model="borrador" title-from="contextoDeFila" x-bind:maxlength="limite.max" />
```

### Todo lo nativo va en la bolsa, no en un prop

`placeholder`, `min`, `max`, `step`, `maxlength`, `autocomplete`, `inputmode` y
cualquier `wire:model` llegan al control sin que el componente los enumere.
Enumerarlos sería una lista que siempre va por detrás del HTML.

La `class` es la excepción: va al bloque, que es lo que se coloca en una
rejilla (`class="md:col-span-2"`), no al control.

### El error sale del `wire:model`

El nombre del campo se lee de la bolsa buscando por prefijo, así que vale
cualquier cadena de modificadores: `wire:model`, `wire:model.live`,
`wire:model.live.debounce.400ms`. Ese nombre es el mismo que usa el validador,
y de ahí salen el mensaje, el `aria-invalid` y el icono dentro del campo.

### Un campo sin `wire:model` no lleva error

`MessageBag::has(null)` no pregunta por un campo sin nombre: devuelve si hay
**algún** error. Un `@error($campo)` con `$campo` nulo pinta el primer mensaje
del formulario bajo un campo que no lo pidió, así que el bloque va dentro de un
`@if ($campo)`.

**Dos deudas de `x-zygma-select`, para cuando se toque:** busca tres variantes
sueltas de `wire:model` (`.live`, `.blur`) y se le escapan las encadenadas, y
su `@error` no lleva esa guarda.

### El afijo no cambia el alto

El campo mide 36 px de fuera a fuera, con prefijo o sin él: dentro de la caja
el marco es de ella, así que al control se le descuentan sus dos píxeles de
borde. Sin ese descuento, dos campos hermanos en una rejilla quedan
desalineados por dos píxeles.

### `money`: lo que se ve son pesos, lo que se guarda son centavos

```blade
{{-- La propiedad es un ENTERO de centavos --}}
<x-zygma-input label="Monto" money prefix="$" wire:model="form.amount_cents" />
```

El dinero se guarda en centavos y en una columna entera. Sin este modo, cada
formulario repite `(int) round((float) $x * 100)` —en la app de origen son 48 sitios
en 25 archivos— y cada repetición es una ocasión de olvidar el `round`.

**Ninguna conversión pasa por un flotante.** `parseFloat('0.29') * 100` da
`28.999999999999996`, y truncarlo son 28 centavos: uno menos. Le pasa a una de
cada once cantidades. Un `round` lo tapa, pero hay que acordarse siempre; aquí
la cadena se parte por el punto, se rellenan los decimales y se pegan, y no hay
nada que recordar. `node tests/js/money.check.mjs` lo vigila.

**El `wire:model` va al elemento de Alpine, no al control.** Lo que se teclea es
texto con comas; si se colara en el control, Livewire guardaría «1,250.50» en
una columna `integer` y llegaría truncado sin que nadie viera un error. El
puente es `x-modelable`, el mismo que usa `x-zygma-select`.

`window.zygmaMoney.aCentavos` y `.aTexto` quedan expuestas para formatear un
total con la misma regla.

### Un campo dentro de un grupo es otra cosa

`prefix` es para lo que acompaña al dato. Para pegarle un botón —un «Buscar»,
un desplegable de moneda— eso es `x-zygma-group` con un `<input>` dentro.

## x-zygma-stat

Un dato con su nombre: el rótulo pequeño en versalitas encima, el valor debajo
y, si hace falta, una nota que lo matiza. El valor va en el slot.

| Prop | Tipo | Qué hace |
|---|---|---|
| `label` | `string` | El nombre del dato |
| `note` | `?string` | Una línea bajo el valor: un mes, una unidad, de dónde sale |
| `tone` | `?string` | `success`, `warning`, `danger` o `info`. Sin tono, el valor va en el color del texto |
| `size` | `string` | `sm`, `md` (por defecto), `lg`, `xl` |
| `mono` | `bool` | Monoespaciada de ancho fijo; `true` por defecto |

```blade
<x-zygma-stat label="Corte" note="Septiembre">15</x-zygma-stat>
<x-zygma-stat label="Disponible" size="xl" :tone="$saldo > 0 ? 'success' : 'danger'">
    ${{ number_format($saldo, 2) }}
</x-zygma-stat>
<x-zygma-stat label="Parentesco" :mono="false">Papá</x-zygma-stat>
```

### El tono es estado, no paleta

`tone` da `text-success` y `text-danger`, no `text-green-400`. Es la regla D18:
el tratamiento sale de lo que significa. Un dato que no es bueno ni malo —un
parentesco, un folio— va sin tono, porque un color prometería una semántica
que el dominio no tiene.

### Las cifras en monoespaciada, el texto no

`mono` trae `font-mono tabular-nums`: en una fila de cifras es lo que las
alinea y lo que evita que bailen al cambiar de valor. Un valor de texto pide
`:mono="false"`.

### En una lista, la cifra va sola

`x-zygma-stat` es para una cifra que va suelta y necesita que le digan cómo se
llama. En una lista o una tabla ese trabajo lo hace la cabecera de la columna, y
repetir el rótulo en cada fila es ruido.

### La fila y su separador son de quien lo usa

El componente es un dato, no una fila de datos. El `flex`, el hueco y el filete
vertical entre dos los pone la vista, que es la que sabe cuántos caben.

## x-zygma-badge

Una etiqueta corta al lado de un dato. El tratamiento sale de lo que
significa (regla D18 de la app de origen), y son tres:

| Uso | Props | Cómo se ve |
|---|---|---|
| Dato categórico —un parentesco— | sin `tone` | Contorno fino, sin color ni punto |
| Estado normal, uno de varios esperados | `tone` | Contorno, texto del color y un punto |
| Estado excepcional, pide atención | `tone` + `strong` | Fondo tintado, sin punto |

| Prop | Tipo | Qué hace |
|---|---|---|
| `tone` | `?string` | `success`, `warning`, `danger`, `info` o `neutral`. `neutral` es un estado sin color («Inactivo»): lleva punto, y eso lo separa del dato categórico |
| `strong` | `bool` | Estado excepcional: fondo tintado en vez de punto |
| `icon` | `?string` | Nombre de un icono de blade-icons (`lucide-link`), no marcado. Ocupa el lugar del punto en los tres tratamientos |

```blade
<x-zygma-badge>Papá</x-zygma-badge>
<x-zygma-badge tone="success">Vinculado</x-zygma-badge>
<x-zygma-badge tone="danger" strong>Eliminado</x-zygma-badge>
<x-zygma-badge tone="success" icon="lucide-link" data-tooltip="Desde el 3 de mayo">Contacto vinculado</x-zygma-badge>
<x-zygma-badge :icon="$parentesco->icon">{{ $parentesco->name }}</x-zygma-badge>
```

### El icono en lugar del punto

Con `icon` la pastilla abre con el icono, en `currentColor`; sin él y con tono
no fuerte, con el punto. Nunca los dos: antes el icono iba en el slot y con
`tone` salían juntos, y la salida era quitar el tono —y el color— para perder
el punto.

`icon` es un nombre y no un slot porque suele llegar de una variable, como el
icono de un parentesco guardado en la base. Se pinta con `svg()`: el paquete no
instala blade-icons, y sin él en la aplicación el nombre se ignora y queda el
punto.

### Si todo es `strong`, nada lo es

`strong` es para lo que interrumpe —«Eliminado», «Vencida»—. En una columna de
estados normales, un fondo tintado en cada fila la convierte en una mancha y
el ojo deja de recorrerla. El acento de marca no es un tono: significa
selección, no estado.

## x-zygma-hint

Una pista de una línea: el icono a la izquierda y el texto en el slot. Es una
franja, no una tarjeta: del ancho de su texto y centrada en su columna. Sirve
para un ejemplo o una aclaración breve, no para avisar —para eso, un panel con
un `x-zygma-tile` de tono—.

| Slot | Qué hace |
|---|---|
| (el slot) | El texto. Lo importante va en `<strong>`; el resto sale atenuado |
| `icon` | Opcional. Sin él sale una cita, incrustada |

```blade
<x-zygma-hint>
    <strong>Tu papá</strong>, <strong>tu hermana</strong>,
    <strong>el puesto de tortas</strong> al que le pagaste una vez.
</x-zygma-hint>

<x-zygma-hint class="mx-0">
    <x-slot:icon>@svg('lucide-lightbulb')</x-slot:icon>
    Pulsa <strong>Enter</strong> para guardar sin salir del campo.
</x-zygma-hint>
```

### Una línea, no un párrafo

Si el texto pide dos frases, no es una pista: es un panel. La franja parte en
dos líneas parejas (`text-wrap: balance`) cuando la columna es estrecha, pero
pensada para una.

## x-zygma-panel

El marco donde vive casi todo: borde, fondo y redondeo, con cabecera y pie
opcionales separados por su filete. Sin `glow` no trae hoja — todo lo que hace
son utilidades.

| Prop | Tipo | Qué hace |
|---|---|---|
| `title` | `?string` | Atajo para una cabecera de solo título |
| `size` | `string` | `sm`, `md` (por defecto) o `lg`: mueve el redondeo y la sangría |
| `padded` | `bool` | Acolcha el contenido. Apagado por defecto |
| `glow` | `bool\|string` | Luz de cabecera: `dawn` (tres luces arriba, para una cabecera centrada; `glow` a secas), `corner` (desde la esquina, cabecera a la izquierda) o `edge` (un filo arriba, la más discreta) |
| `tint` | `?string` | El color de esa luz, cualquier color CSS. Sin él, `--ui-primary-500` |

```blade
<x-zygma-panel glow tint="#8a5a00">
    <div class="flex flex-col items-center px-6 pb-6 pt-10 text-center">
        <x-zygma-tile size="lg" class="text-[#8a5a00]">{{ svg('lucide-credit-card') }}</x-zygma-tile>
        <h3 class="mt-4 text-lg font-semibold">Tarjeta oro</h3>
    </div>
</x-zygma-panel>
```

### La luz es para abrir, no para listar

`glow` es para el panel que abre algo —una tarjeta, un resumen, una
bienvenida—. En una lista o una tabla compite con las filas. Un solo color
basta: la malla y el filo se derivan de `tint` con color relativo de oklch, y
en oscuro pasan a ser luz con alfa. `tint` es identidad, no estado: las filas
de dentro conservan sus tonos.

```blade
<x-zygma-panel title="Periodo de corte">
    <ul class="divide-y divide-line">…</ul>

    <x-slot:footer>
        <x-zygma-btn variant="ghost">Cancelar</x-zygma-btn>
        <x-zygma-btn>Guardar</x-zygma-btn>
    </x-slot:footer>
</x-zygma-panel>
```

### No acolcha por defecto, y eso sale de contar

De los 231 paneles que la app de origen escribe a mano, **176 no llevan relleno**:
dentro suele haber una lista o una tabla cuyos filetes tienen que llegar de
borde a borde, y un relleno en el marco los deja cortos. `padded` es para los
otros 55.

Sin `padded` el slot va a pelo, sin un `<div>` intermedio: un envoltorio que no
hace nada rompe un `grid` o un `flex` montado sobre el panel.

### Se llama panel y no card

`<x-zygma-card>` es una tarjeta bancaria, con su chip, su banda y su geometría
ISO/IEC 7810. Son cosas distintas y el nombre lo dice. Este sale del token
sobre el que se pinta: `--ui-panel`.

### El slot `header` manda sobre `title`

`title` es el atajo para el caso corriente. Cuando la cabecera lleva un botón,
una insignia o un contador, va en el slot y el atajo se ignora.

**Un slot con nombre como primer hijo no compila en `Blade::render()` sobre una
cadena de una línea**: el `@endslot` sale como texto. En un archivo de vista no
pasa; en una prueba, escríbelo en varias líneas.

## x-zygma-roster

Elegir a alguien de una lista con cara: retrato, nombre y una línea que lo
sitúa. Sale de `contact-select` de la app de origen, repetido en siete formularios.

**Cuál de los dos.** `<x-zygma-select>` también admite `color` e `image`, así
que la frontera no es el retrato: es la densidad y el sitio.

| | `x-zygma-select` | `x-zygma-roster` |
| --- | --- | --- |
| Dónde sale la lista | Flota sobre lo demás | Dentro del contenedor |
| La fila | Una línea, 2rem | Cara y dos líneas, 3.5rem |
| Qué lleva | `label` | `label`, `note`, `tag` |
| Por dentro | Alpine y `x-modelable` | Radios nativos |

Un catálogo de veinte cuentas es un select. Veinte personas entre las que hay
que reconocer a una, con su parentesco debajo, es un roster.

### La forma del catálogo

La lista plana o la agrupada, igual que el select. **Un solo nivel.**

```php
[
    ['value' => 3, 'label' => 'Ana Sofía', 'note' => 'Hermana', 'tag' => 'Familia'],
]

[
    ['label' => 'Familia', 'options' => [
        ['value' => 3, 'label' => 'Ana Sofía', 'note' => 'Hermana'],
    ]],
]
```

Las sueltas y los grupos conviven: lo suelto sube arriba y va sin encabezado,
que es como se pinta un «sin asignar» delante del resto.

### La cara sale de la primera que haya

`image` antes que `icon`, y `icon` antes que la inicial del nombre. `color`
tiñe el fondo de las dos últimas y no toca al retrato.

El degradado de reserva sale de `--ui-primary-500` con `color-mix`, no de un
`--ui-primary-700`: ese token casi ningún tema lo define, así que caería
siempre a su valor de reserva y pintaría el naranja de la app de origen encima de
cualquier otra marca.

### Se busca por todo lo que se ve

El índice de búsqueda lleva `label`, `note` y `tag`. Quien escribe «hermana»
está buscando por la línea de debajo, y con un índice hecho sólo del nombre la
lista se queda vacía sin decir por qué.

El encabezado de un grupo se esconde con sus filas: uno colgando sin nadie
debajo dice que hay resultados donde no los hay.

### Son controles nativos, y por eso no trae JavaScript

Radios con la etiqueta encima, o casillas con `multiple`. De ahí salen gratis
las flechas del teclado, un punto de tabulación para toda la lista y
`wire:model`. Lo único que hay de Alpine es el filtro del buscador.

```php
public ?int $contactId = null;   // simple
public array $contactIds = [];   // multiple
```

### Para dejarlo sin elegir, declara la opción vacía

No hay prop de limpiar, y es a propósito. Un radio no se desmarca solo, y el
vacío que habría que poner depende del tipo de la propiedad: `''` revienta
contra un `?int`, `null` revienta contra un `public string`. El paquete no
puede adivinarlo, así que lo declara quien lo sabe:

```php
['value' => '', 'label' => 'Cualquiera']
```

### El alto lo manda `rows`, no el catálogo

Con seis fichas o con seiscientas la lista mide `rows` × 3.5rem. Es lo que
impide que buscar mueva lo que hay debajo mientras se escribe.

## x-zygma-avatar

La cara de alguien —o de algo con identidad—. Sale de `zygma/avatar.blade.php`
de la app de origen, 13 usos en 7 vistas, y de que `<x-zygma-roster>` la estaba
dibujando por su cuenta.

### Lo que se ve sale de la primera que haya

`image` antes que `icon`, y `icon` antes que la inicial de `label`. Sin
`label`, un interrogante.

### Dos papeles, y el fondo los distingue

Los 13 usos medidos se reparten en dos, y no es decoración:

| | Persona | Marca |
| --- | --- | --- |
| Forma | Redonda | `square` |
| Sin imagen | Inicial sobre el degradado | Inicial sobre `color` |
| Sin imagen ni `color` | Degradado de marca | **Hueco neutro** |

Esa última casilla es la que se escapa. Una cuadrada sin color **no** cae al
degradado: el naranja de marca detrás de la inicial de un banco dice «esto es
nuestro», y no lo es.

`color` tiñe la inicial o el icono y **no toca al retrato**. Un color de fondo
detrás de una foto no se ve, pero pisar el degradado sí, y ahí el retrato
desaparecería.

### La escala es cerrada

`xs` 20px · `sm` 28px (el defecto) · `md` 36px · `lg` 48px. Son los cuatro que
la app de origen usa hoy y ninguno más. Un tamaño que no esté cae a `sm`, que es mejor
que una cara sin medida. La hoja y la vista se comprueban entre sí: añadir uno
es tocar los dos.

`<x-zygma-roster>` pide `md`, y ese es el que ata su fila de 3.5rem.

### Es decorativa

Lleva `aria-hidden` y el retrato va con `alt=""`. En los 13 usos el nombre va
siempre al lado, así que anunciarla lo diría dos veces —y con el retrato, lo
diría con la URL del archivo. Si alguna vez va sola, el nombre se pone en lo
que la envuelve.
