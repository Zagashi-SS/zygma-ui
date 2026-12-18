---
name: zygma-ui-components
description: >-
    Construye interfaces con los componentes Blade de zygma/ui. Actívala al escribir o
    modificar un x-zygma-select, x-zygma-fold, x-zygma-card, x-zygma-pass, x-zygma-scene, x-zygma-flow, x-zygma-tile,
    x-zygma-group, x-zygma-segmented, x-zygma-input, x-zygma-date-filter, x-zygma-day-picker, x-zygma-calendar, x-zygma-tree, x-zygma-stat, x-zygma-hint, x-zygma-badge, x-zygma-code, x-zygma-callout o x-zygma-panel; al
    mostrar un bloque de código o un aviso, o al pintar los de un markdown; al escribir un
    campo de un formulario; al subir un documento o una foto de perfil con x-zygma-file o x-zygma-photo, o al generar una contraseña; al filtrar una tabla por fecha o por un día; al pedir una fecha o un rango con un calendario; al pintar un menú lateral, un índice o un explorador como árbol; al enseñar una cifra con su nombre; al etiquetar un dato con su estado; al dar un ejemplo o una pista de una línea; al envolver contenido en una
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
vendor/zygma/ui/resources/views/components/zygma-select.blade.php
vendor/zygma/ui/resources/views/components/zygma-fold.blade.php
vendor/zygma/ui/resources/views/components/zygma-matrix.blade.php
vendor/zygma/ui/resources/views/components/zygma-card.blade.php
vendor/zygma/ui/resources/views/components/zygma-pass.blade.php
vendor/zygma/ui/resources/views/components/zygma-scene.blade.php
```

Lo que sigue es lo que ese bloque **no** dice.

## Instalación en un proyecto nuevo

`composer require zygma/ui`. Pide PHP 8.5, Laravel 13 y Livewire 4. El
proveedor se registra solo y no hay nada que importar en Vite —cada componente
manda su CSS y su JS con `@assets`, que Livewire sube al `<head>`—, pero dos
cosas sí hacen falta, y fallan de una forma que no se parece a su causa.

**El escaneo de Tailwind**, en `resources/css/app.css`:

```css
@source '../../vendor/zygma/ui/resources/views/**/*.blade.php';
```

`vendor/` está en `.gitignore`, así que la detección automática no llega y sin
esta línea los componentes salen sin estilo. Para comprobar que surte efecto,
**compara el tamaño del CSS compilado, no busques una clase concreta**: la
aplicación usa muchas de las mismas utilidades y aparecen con línea o sin
ella. Al subir de versión, **recompila el CSS de la aplicación**: las clases de
un componente nuevo no existen en el CSS que ya estaba compilado.

**El tema**, que es la sección siguiente.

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
| `--ui-content-invert` | El texto sobre un relleno del primario: el de un afijo encendido al enfocar su campo |
| `--ui-btn-primary-hover-from` `--ui-btn-primary-hover-to` | La misma al pasar el puntero |
| `--ui-btn-primary-press-from` `--ui-btn-primary-press-to` | Y al pulsar |
| `--ui-btn-primary-shade` `--ui-btn-primary-glow` | Su sombra proyectada y su halo. Sólidos: el porcentaje lo pone la hoja del componente, que es forma y no tema |
| `--ui-btn-danger-from` `--ui-btn-danger-to` | La rampa del destructivo en reposo |
| `--ui-btn-danger-hover-from` `--ui-btn-danger-hover-to` | La misma al pasar el puntero |
| `--ui-btn-danger-press-from` `--ui-btn-danger-press-to` | Y al pulsar |
| `--ui-btn-danger-shade` `--ui-btn-danger-glow` | Su sombra proyectada y su halo. Sólidos: el porcentaje lo pone la hoja del componente, que es forma y no tema |
| `--ui-btn-success-from` `--ui-btn-success-to` `--ui-btn-success-hover-from` `--ui-btn-success-hover-to` `--ui-btn-success-press-from` `--ui-btn-success-press-to` `--ui-btn-success-shade` `--ui-btn-success-glow` | Lo mismo para `variant="success"`, la acción que acepta o confirma (DUI-83). Sin ellos queda la rampa del tema claro |
| `--ui-btn-info-from` `--ui-btn-info-to` `--ui-btn-info-hover-from` `--ui-btn-info-hover-to` `--ui-btn-info-press-from` `--ui-btn-info-press-to` `--ui-btn-info-shade` `--ui-btn-info-glow` | Lo mismo para `variant="info"`, la acción que informa o reenvía (DUI-83). Sin ellos queda la rampa del tema claro |
| `--ui-btn-warning-from` `--ui-btn-warning-to` `--ui-btn-warning-hover-from` `--ui-btn-warning-hover-to` `--ui-btn-warning-press-from` `--ui-btn-warning-press-to` `--ui-btn-warning-shade` `--ui-btn-warning-glow` | Lo mismo para `variant="warning"`, la acción que atiende algo pendiente (DUI-83). Sin ellos queda la rampa del tema claro |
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

El CSS que el paquete inyecta con `@assets` no pasa por ningún bundler, así que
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

`options` acepta cinco formas. La lista plana:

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

Con descripción — `description` es una segunda línea bajo el rótulo, en texto
pequeño, como en el combobox (DUI-79). Va con `x-text`, así que puede salir de
la base sin escaparla antes, y la búsqueda local también la lee:

```php
['value' => 'tasa', 'label' => 'Tasa', 'description' => 'Interés anual que cobra el producto'],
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

### Crear lo que no está: el slot `action`

Una acción fija al pie del panel, separada por una línea, para crear lo que la
lista no tiene sin salir del formulario (DUI-71). No es una opción: va fuera
del `listbox`, no se marca, no entra en el `wire:model` y la búsqueda no la
esconde. Se ve con resultados, sin ellos y con una búsqueda que no encontró
nada.

```blade
<x-zygma-select label="Parentesco" :options="$this->parentescos()" wire:model.live="parentesco" searchable>
    <x-slot:action>
        <button type="button" wire:click="nuevoParentesco(search)">Agregar un parentesco</button>
    </x-slot:action>
</x-zygma-select>
```

- **`search` es lo que se buscó**, para abrir el alta con el nombre ya
  escrito. Llega como cadena, vacía si no se escribió nada.
- **Al pulsar un botón o un enlace del pie, el panel se cierra.** El clic de la
  aplicación corre antes, con `search` todavía puesto.
- **Un botón o un enlace sin clases toma la forma de una fila** de la lista.
  La hoja vive en `@layer components`, así que una utilidad de Tailwind gana.
- **La búsqueda ignora acentos y mayúsculas**: «peru» encuentra Perú y
  «mexico», México. Busca en el rótulo, la descripción y el grupo.
- **Cerrado, lo elegido lleva su grupo delante** («Personal › Comida»): fuera
  del panel el grupo hace falta. Con `:group-in-label="false"` no lo lleva,
  para cuando el grupo solo ordena, como Latinoamérica en los países.
- **Teclado.** Las opciones salen del orden de Tab y se recorren con las
  flechas: Tab salta del buscador, o del campo sin buscador, a la acción. Tab
  desde la acción vuelve al campo y cierra; Escape cierra como siempre.
- **El panel vive en el `body`**, y Livewire resuelve las variables de un
  `wire:click` subiendo por el DOM: desde ahí no vería las del select. El pie
  trae su propio alcance con `search` para que el nombre llegue. Otra
  variable del select no llega: a `wire:click` solo se le pasa `search`.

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

### Sin rótulo: `aria-label`

En la barra de una tabla no cabe el rótulo. El nombre llega con `aria-label` o
`aria-labelledby`, que van al combobox, lo que el lector de pantalla enfoca.
Sin ninguno de los tres, el campo se anuncia por su placeholder o por lo
elegido, y nunca dice qué filtra:

```blade
<x-zygma-select size="sm" aria-label="Persona" placeholder="Todas las personas" :options="$personas" wire:model.live="persona" />
```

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
`x-html`). El filtro busca en el label y en la `description`. Es el editor de una
columna de catálogo en una celda de captura, donde se llega con Tab y no se
suelta el teclado.

- **Lo tecleado no es el dato.** Sin escribir, el campo enseña el label de lo
  elegido y la lista sale entera; solo lo tecleado filtra (sin acentos ni
  mayúsculas). Al salir sin elegir, el campo vuelve a lo elegido.
- **Teclas.** ↑↓ mueven el resaltado. Enter elige el resaltado y dispara
  `zygma-cell-enter`, que burbujea, con `detail.value`, `detail.ctrlKey` y
  `detail.metaKey` —el mismo aviso que la fecha y el texto de celda; con Ctrl,
  la celda guarda y pide fila—; sale en el siguiente tick, cuando el valor ya
  llegó al `x-model`, y el Enter nativo no sigue. Tab elige el resaltado solo
  si se tecleó o se movió con las flechas (llegar y salir no cambia nada) y no
  se previene. Con el texto borrado no hay resaltado, y Enter o Tab vacían el
  campo con el vacío con que llegó (`''` o `null`): es su única forma de
  vaciarse. Escape cierra la lista abierta; con la lista cerrada pasa, para que
  la celda deshaga. A media composición (IME), Enter, Escape y las flechas son
  del IME. Un clic en la lista, caiga o no en una opción, deja el foco en el
  campo.
- **La lista se llama** como el rótulo, o como el `aria-label` del campo, o
  «Opciones». Lo tecleado que no casa con nada lo anuncia una región viva.
- **Id, pista y error, como los demás campos** (DUI-61): el id sale del dato
  (ver «El id de un campo»), el error del `wire:model` y el campo apunta a los
  dos con `aria-describedby`.
- **`cell`**: el campo es la celda misma, como en Excel (DUI-36). Llena el
  `<td>` (`absolute inset-0`, `px-4`, el texto a los 16 px de la celda) sin
  borde, radio, sombra ni anillo propios: el recuadro de la activa, el único
  rectángulo, lo pinta el motor encima. Sin rótulo, pista ni error propios;
  toma el foco y abre la lista al montarse. El error lo pone quien lo sabe con
  `x-bind:aria-invalid`, que tiñe el fondo. La lista se ancla al `<td>`, pegada
  a su borde y al menos de su ancho, recta, sin sombra ni brillo.
- **La primera tecla reemplaza lo elegido**, aunque el texto aún no esté
  seleccionado: quien teclea justo al llegar no escribe «BBVAn». Borrar al
  llegar lo borra entero. Si ya movió el cursor (flechas, Inicio, Fin, un
  clic), no: «BBVA», Fin y «x» es «BBVAx». La selección de la llegada no pisa
  lo que ya se tecleó.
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
- **`search-using`** (DUI-64), igual que en el select: un método `#[Renderless]`
  del componente de Livewire que recibe lo tecleado y devuelve las opciones,
  con la forma de `options`. Sin `#[Renderless]`, cada búsqueda repinta el
  componente y el morph puede reemplazar el combobox con la lista abierta.
  Con él, `options` solo trae lo elegido, para ponerle nombre antes de buscar.
  Espera 250 ms entre teclas y solo vale la última respuesta; mientras llega,
  afina en el cliente lo que hay, así que Tab no elige de una lista vieja.
  **Enter espera la respuesta** antes de elegir: en captura se teclea «bbv» y
  Enter de corrido. Sin teclear, la lista es lo que el servidor dé para `''`;
  si no da nada, dice «Escribe para buscar».
- **`limit`** (100): las filas que se pintan. Lo demás se cuenta debajo
  («1900 más: escribe para afinar»). La lista solo se pinta abierta.
- **Opciones `disabled` y `description`.** Una `disabled` se ve apagada, con
  `aria-disabled`; las flechas la saltan y ni el clic ni Enter la eligen, pero
  si es la elegida sigue enseñando su nombre. `description` es una segunda
  línea, como en el autocompletado, y también se busca.
- **El hueco `empty`** (`<x-slot:empty>`) va fuera de la lista, que solo admite
  opciones, y se ve cuando lo tecleado no casa con nada, debajo de «No está en
  la lista». Dentro valen el estado del combobox: `text` es lo tecleado, y
  `reset()` y `close()`. **Enter, sin resultados, pulsa su primer botón**: así
  «crear este banco» llega con el teclado. Si el botón crea en el servidor, que
  el servidor deje elegido lo creado: `model = await $wire.crear(text)` se
  pierde, porque la respuesta llega con el valor de antes y lo pisa.

```blade
<x-zygma-combobox :options="$this->categorias()" wire:model="categoria">
    <x-slot:empty>
        <button type="button" x-on:click="await $wire.crear(text); reset(); close()">
            Crear «<span x-text="text"></span>»
        </button>
    </x-slot:empty>
</x-zygma-combobox>
```
- La lista sale al `body` y se ancla al campo: la caja con scroll de una
  tabla no la recorta.

### Dentro de un `<template>`

Con Livewire no hay nada que hacer: la hoja y el JS van en `@assets`, que los
saca al `<head>` aunque el primer combobox vaya dentro de un `<template>`, como
el `x-if` del editor de una celda. Sin Livewire, `@assets` se porta como
`@once`, y la hoja que solo trae una plantilla no aplica. Ahí se adelanta fuera
de la plantilla con el mismo parcial, que el componente ya no repite:

```blade
@include('zygma-ui::parts.hojas.select')
```

El `<script>` también, y su guarda (`Alpine.__zygmaCombobox`) evita que se
registre dos veces.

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

- Para encender algo que se aplica al pulsar, `x-zygma-switch` y no esto.

## x-zygma-switch

El interruptor de un estado que se aplica al pulsar —activar un contacto,
pausar una cuenta—, sin formulario que guardar después. Es un
`<button role="switch">`: el estado lo pone quien lo pinta y el clic va por
atributo.

```blade
<x-zygma-switch :checked="$contacto->is_active" on="Activo" off="Fuera de circulación"
    wire:click="alternar({{ \Illuminate\Support\Js::from($contacto->id) }})" />

<x-zygma-switch :checked="$cuenta->is_active" on="Activa" off="Inactiva"
    :locked="$cuenta->contact->is_active ? null : 'Primero activa a '.$cuenta->contact->name" />

{{-- En un formulario, con la identidad de la opción --}}
<x-zygma-switch label="Con intereses" color="amber" wire:model.live="form.has_interest" />
```

- **Todo el dibujo sale de `aria-checked`**, que es el `checked` del servidor.
  Los dos rótulos se pintan y CSS enseña el del estado, así que Alpine lo
  mueve igual con `x-bind:aria-checked`.
- **Con `wire:model` o `x-model` es el de un formulario** (DUI-84): la opción
  que enseña o esconde una parte, como «Con intereses» en un diferido. Alpine
  lleva el estado con `x-modelable` y el clic lo cambia; bloqueado, no. Para
  el sí o no de una lista de campos sigue siendo `x-zygma-checkbox`.
- **El nombre no cambia con el estado.** Es `label` o, sin él, `on`: el lector
  dice «Activo, interruptor, apagado». El rótulo visible es `aria-hidden`.
- **Encendido es `success`** (D18: el acento de marca es selección, no
  estado). Mientras Livewire atiende el clic, su `data-loading` lo atenúa.
- **`color`** (`amber`, `purple` o `cyan`) es la identidad de la opción en su
  pantalla, cuando la tiene: en un diferido, el ámbar es el interés, el morado
  el pago compartido y el cyan la compra de un tercero, y así se pintan
  también su franja y su icono. Pinta el riel con su degradado y, en una
  celda, el aro y el tinte. Un valor que no existe cae en `success`.
- **`locked` es el motivo**, no un booleano: lo pone en `data-tooltip` y en
  `aria-description`, pinta un candado y quita `wire:click`, `x-on:click` y
  `@click`. Es `aria-disabled` y no `disabled`, para que siga en Tab y el
  lector llegue al motivo.
- **`cell`** es el de una celda de hoja, y la celda entera es el interruptor:
  el `::before` del botón la cubre, así que la celda tiene que estar
  posicionada —el `<td>` de una hoja ya es `relative`—. Se pinta como el
  botón de encendido de los listados de la app de origen: un aro de 24 px con el
  glifo, o el candado y el aro punteado si está bloqueado, y encendida, un
  tinte `success` al 11 % que muere al 58 %. Con el rótulo `text-xs`,
  «Fuera de circulación» cabe en los 144 px que deja una columna de 11rem.
  Es `tabindex="-1"` y sin anillo, porque el foco es de la celda: al pulsarlo
  el foco va al ancestro con `[tabindex]`. Espacio o Enter sobre el `[data-celda]` activo lo pulsan y no
  siguen a la tabla, que con Enter abriría un editor. No necesita contrato
  nuevo del motor: lo escucha el propio interruptor.
- **`x-zygma-switch.option` es la opción entera de un formulario**, como las
  de un diferido: título, pista e icono, el interruptor a la derecha y lo que
  va en el slot debajo, al encenderla. La fila se tiñe de su color con un
  degradado que se desvanece; el color se dice una vez y lo toman el tinte,
  el azulejo y el riel. El enlace va a la fila, que abre el slot con `x-show`
  sin esperar al servidor; lo que lleva sigue en el DOM aunque esté apagada.

  ```blade
  <x-zygma-switch.option title="Con intereses" hint="Meses con interés + IVA" icon="lucide-percent"
      color="amber" wire:model.live="form.has_interest">
      <x-zygma-input label="Interés total" wire:model="form.interest_amount" />
  </x-zygma-switch.option>
  ```
- **En una e2e, ve por el rol, no por el rótulo.** Los dos rótulos están en
  el DOM y CSS esconde uno, así que `getByText('Inactiva')` o un `hasText`
  encuentran también los encendidos. Usa `getByRole('switch', { name })` y
  `aria-checked`, o acota por la fila.

## x-zygma-choice

La tarjeta de una opción: el glifo en un azulejo a la izquierda, el título y
una pista de dos líneas como mucho (entera en el `title`), y una palomita a la
derecha. Encendida, toma el anillo de su tono y un tinte que entra por la
izquierda y se desvanece. La tarjeta entera es el control.

```blade
<x-zygma-choice wire:model="form.is_disposable" title="Desechable"
    hint="Para un solo pago, no queda en tu libreta" icon="lucide-timer" tone="warning" />

<fieldset>
    <legend class="sr-only">Tipo</legend>
    <x-zygma-choice wire:model="form.type" name="tipo" value="bank" title="Banco" icon="lucide-landmark" tone="primary" />
    <x-zygma-choice wire:model="form.type" name="tipo" value="fintech" title="Fintech" icon="lucide-smartphone" tone="primary" />
</fieldset>
```

**Sin `value` es un sí o no; con `value`, una opción de un grupo.** Va sobre un
input nativo escondido dentro de un `label`: un checkbox, o un radio con su
`name`. Las flechas del teclado y el grupo del `fieldset` salen gratis, y
`wire:model` (o `x-model`) llega directo al input.

**El estado lo pinta el CSS**, con `has-checked`, sin Alpine: la tarjeta sigue
a lo que diga el servidor después de cada respuesta.

**El tono dice qué significa encenderla** (D18). `success` para un estado
normal, como Activa; `warning` para uno que cambia lo que pasa después, como
Desechable; `primary` para una opción elegida de un grupo, como el tipo, porque
el acento de marca es selección. `info` y `danger`, para lo que signifiquen.

`locked="Primero activa la cuenta"` la deja quieta: el input queda
`aria-disabled`, con el motivo en `aria-description`, y el clic se cancela.
Sigue en Tab, como x-zygma-switch, para que el lector llegue al motivo. La
burbuja lo dice con `data-tooltip` y un candado ocupa el lugar de la palomita. Sin icono, o sin `svg()`, el
azulejo lleva la inicial del título.

Es la versión baja de una tarjeta de opción. La grande de una aplicación (como
`x-zygma.toggle-card` en la app de origen) puede convivir con ella.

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

## x-zygma-file

Un documento que se sube: la caja punteada donde se hace clic o se suelta el
archivo, su avance con cancelar y, ya subido, los tres botones de reemplazar,
ver y quitar. Sale del `file-drop` de Kasba —INE, acta, constancia fiscal—.

```blade
<x-zygma-file
    label="INE · Frente"
    wire:model="documents.ine_front"
    accept="image/jpeg,image/png,application/pdf"
    max="10240"
    :url="$doc?->url" :filename="$doc?->name" :filesize="$doc?->size"
    remove="removeDocument('ine_front')"
/>
```

**Sube con Livewire y sin `<input wire:model>`.** El componente necesita
`WithFileUploads` y la propiedad recibe un archivo temporal, como siempre;
pero quien sube es el motor, con `$wire.$upload`, porque lo que se sube no
siempre sale de un `<input>`: también se suelta en la caja. A cambio **emite
los mismos eventos** que ese input —`livewire-upload-start`, `-progress`,
`-finish`, `-error` y `-cancel`, con su mismo `detail`—, así que un formulario
que apaga su botón mientras sube, o un `wire:loading` con `wire:target`, no
notan la diferencia. La propiedad va **sin tipo**, como la documenta Livewire.

**`accept` y `max` avisan antes de subir; no son seguridad.** `max` va en
kilobytes, como la regla del validador. Lo que no entra se dice en la caja sin
mandarlo —también lo que se suelta, que no pasa por el selector—. Las reglas
`file`, `mimes` y `max` van igual en el validador, y las de la subida temporal,
en `config/livewire.php`. De `accept` y `max` sale la línea de la caja vacía
(«JPG, PNG o PDF, hasta 10 MB»); `formats` la reemplaza.

**Valida en `updated()`.** Con `validateOnly`, cada archivo se revisa en
cuanto llega y su error anterior se limpia. Sin eso, el error de una subida
rechazada se queda bajo la caja hasta el siguiente `validate()`: la bolsa de
Livewire no se vacía sola.

**Dos verdades: lo del servidor y lo local.** `servidor` es lo que el campo
ya tenía al pintarse: la subida temporal que sigue en la propiedad
(`Support\Archivo::temporal`) o el guardado de `url`, `filename` y
`filesize` (bytes). `local` es lo recién elegido, con su `blob:` para verlo.
Lo temporal gana a lo guardado, y por eso **vaciar la propiedad es guardar**:
al ponerla en `null` la caja pasa sola al guardado. Cambiar de sección y
volver no pierde la subida: la propiedad sigue llena y el servidor la vuelve
a decir.

- **Miniatura**: una imagen se pinta en la caja; un PDF también, con el visor
  del navegador en un `<iframe>` sin puntero (la primera página a todo lo
  ancho). Donde `navigator.pdfViewerEnabled` es falso, o el PDF no tiene
  dirección, queda el icono con su extensión. Lo recién elegido es un
  `blob:`: la CSP de la aplicación tiene que admitir `frame-src 'self' blob:`.
  El guardado se enmarca desde la página, así que su respuesta no puede
  llevar `X-Frame-Options: DENY` ni `frame-ancestors 'none'`: `SAMEORIGIN` y
  `'self'` bastan. De un PDF temporal tras un render solo hay
  dirección si la aplicación añade `pdf` a `livewire.temporary_file_upload.preview_mimes`.
- **Ver**: una imagen o un PDF se abren en grande aquí mismo, en un
  `<dialog>` (el PDF con la barra del visor, montado solo mientras está
  abierto); lo demás, o un PDF sin visor en el navegador, en una pestaña
  nueva. De una subida temporal que no es imagen solo hay dirección mientras
  el campo siga montado.
- **Quitar** pide confirmación, con el foco en Cancelar. Una subida temporal
  se borra del disco temporal con `$removeUpload`; el guardado lo borra la
  aplicación con `remove`, **la expresión de un `wire:click`**, y sin ella el
  guardado solo se reemplaza. La caja se vacía sin esperar; si el servidor no
  lo borra, su respuesta lo devuelve. Emite además `zygma-file-remove`
  (`detail.property`, `.name`, `.stored`).
- **El error** de la subida se queda en la caja con Reintentar —el mismo
  archivo, sin volver a elegirlo— y la equis, que deja el campo como estaba.
  Sin red también falla: Livewire avisa de un fallo con una petición, y sin
  conexión no avisaría nunca. El error de validación sale bajo la caja, como
  en cualquier campo, y la pinta de rojo.
- **`url` pasa por `Url::safe`** y puede ser una ruta con `auth` que sirva el
  archivo del disco privado: una identificación no va en `public/`.
- Lo nativo —`name`, `capture`, `disabled`— llega al `<input type="file">`.
  Sin `wire:model` el archivo se queda en él y viaja con el formulario.
- Los diálogos llevan `wire:ignore`: un morph de Livewire **cierra** un
  `<dialog>` abierto que en el servidor no lo está.

## x-zygma-photo

La foto de perfil: la cara de `x-zygma-avatar`, en grande, con «Cambiar foto»
y «Quitar». Elegir una imagen abre un editor donde se encuadra —arrastrar,
acercar, girar— y **lo que sube es el recorte**, ya de su tamaño.

```blade
<x-zygma-photo
    label="Foto de perfil"
    wire:model="photo"
    :url="$user->photo_url"
    :record="$user->name"
    remove="removePhoto"
/>
```

Comparte con `x-zygma-file` la subida y sus dos verdades (`zygma-upload.js`):
`WithFileUploads`, propiedad sin tipo, los eventos de Livewire, `url`,
`remove` y `zygma-photo-remove`. Lo suyo es el editor.

**`shape` decide el marco, la cara y el recorte.** `round` para una persona
y `square` para una marca, como en `x-zygma-avatar` y `x-zygma-delete`; los dos
recortan un cuadrado, también en redondo: guardar un círculo sería guardar
esquinas vacías, y el círculo lo pone quien pinta la foto. `card` es la foto
de una tarjeta física: el recorte sale apaisado en la proporción ISO ID-1 de
`x-zygma-card` (85,60 × 53,98 mm), y el marco del editor y la cara llevan sus
esquinas, del 3,72 % del ancho.

```blade
<x-zygma-photo label="Imagen de la tarjeta" wire:model="cardImage"
              :url="$product->card_image_url" shape="card" format="png" />
```

La cara de `card` mide 128 px de ancho y no lleva inicial: sin foto enseña el
contorno de una tarjeta. Lo guardado se pinta con las mismas esquinas, que
son relativas al ancho: `@container` en la caja y `rounded-[3.72cqw]` en la
imagen.

**La original no sale del navegador.** Llega un archivo de `output` píxeles
de lado (512; de 64 a 2048; con `card`, el lado largo) en `format` (`jpeg`, `webp` o `png`) y `quality`
(0.9): no hay nada que redimensionar en el servidor, pero **se valida igual**
(`image`, `max`). El JPEG no tiene transparencia: lo que una PNG deje sin
pintar sale en blanco; para un logotipo, `format="png"`.

- **Canvas 2D y Pointer Events, sin librerías.** Un dedo o el ratón mueven,
  dos dedos o la rueda acercan hacia donde apuntan, y el control llega a 4×.
  El marco nunca enseña un hueco: con zoom 1 la foto lo cubre justo, así que
  un logotipo apaisado no cabe entero en un marco cuadrado.
- **EXIF.** Un celular guarda los píxeles como cayeron en el sensor y apunta
  el giro en una etiqueta: `createImageBitmap` con `imageOrientation:
  "from-image"` la aplica, y donde no existe, un `<img>` hace lo mismo.
- **Las fotos grandes se reducen al abrir**, hasta que su lado corto mida
  `output × 4`: lo justo para que el recorte más cerrado salga nítido, y
  poco para mover. 48 megapíxeles enteros serían 190 MB por cuadro.
- **Con el teclado**: el lienzo recibe el foco al abrir; las flechas mueven
  (con Mayús, de a poco) y más y menos acercan. Escape cancela.
- **`record`** es de quién es: sin foto se ve su inicial; sin nombre, una
  silueta. **`icon`** cambia la silueta por el dibujo de lo que se sube, como
  un banco para el logotipo de una institución. Es marcado, como el `icon` de
  `x-zygma-avatar`: `:icon="svg('lucide-landmark')"`. Un texto se escapa y se
  lee tal cual, así que `icon="lucide-landmark"` pinta esas letras. Con
  `record` también gana a la inicial, como en el avatar, y con
  `shape="card"` reemplaza el contorno de tarjeta. La cara mide 80 px y no
  uno de los cuatro tamaños del avatar: aquí es lo que se elige, no el
  acompañante de un nombre.
- **Quitar no pide confirmación**: se deshace eligiendo otra.
- Lo que no se puede leer —un HEIC en Chrome, un archivo roto— se dice bajo
  los botones, sin abrir el editor.
- El bitmap y el encuadre viven **fuera de lo reactivo**: Alpine envuelve sus
  datos en un Proxy, y un `ImageBitmap` envuelto ya no lo acepta `drawImage`.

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
- `x-zygma-btn` con `href` abre en otra pestaña con `new-tab`. `target` no sirve para eso: es el método de Livewire que hace girar el botón.
- `variant="secondary"` es la acción que acompaña a la principal en un pie
  —Cancelar, Guardar y agregar otro—: el cristal de `zygma-dialog-chrome` con
  borde, para que junto al primario no se lea como texto suelto. Sin
  `zygma-dialog.css` importada queda en `bg-panel` con su borde. `ghost` sigue
  siendo para barras y grupos, donde un borde por botón sobra.
- `success`, `info` y `warning` son el relieve del primario para una acción
  que significa algo (DUI-83): aceptar o confirmar un pago, pagar o reenviar,
  atender lo pendiente. Se eligen por lo que significan y no por el color
  (D18), así que el verde, el cyan, el azul, el ámbar y el amarillo de
  TallStackUI caen en uno de los tres. `warning` va claro y con tinta oscura
  en los dos temas: un ámbar con blanco encima se confunde con el naranja del
  primario. Siguen siendo excepción: el pie de un formulario lleva `primary`.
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
  `last_30_days`); también hay `last_week` y `last_15_days`; para un vencimiento, `tomorrow`, `this_weekend`,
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

## x-zygma-date

La fecha de un formulario, **en vez de `<input type="date">`** (DUI-62). Va en
la caja del campo de texto, con su rótulo, su pista y su error, y se enlaza
con `wire:model` a **una cadena ISO**, como el calendario:

```blade
<x-zygma-date wire:model="form.fecha" label="Fecha de compra" required :max="now()->toDateString()" />
```

- Es `x-zygma-calendar` con `field`: el campo por secciones del calendario
  —día, mes y año, en el formato elegido— y un botón que abre el mes en un
  panel que sale al `body`. Valen sus props (`min`, `max`, `today`) y su
  evento `pick`.
- Elegir un día cierra el panel y devuelve el foco al botón. Escape lo cierra
  sin llegar a un diálogo de fuera. Tab lo cierra y sigue desde el botón.
- **Vaciar las tres secciones deja `''`, no null**: cabe en una propiedad
  `string`, donde un null sería un 500. Si la fecha no puede faltar, `required`.
- **El formato no se elige aquí**: sigue al que se eligió en otro calendario,
  que se guarda en el navegador, o al del idioma.
- Id, pista y error, como los demás campos (ver «El id de un campo»): el id es
  del grupo de las secciones, y cada sección apunta al error y a la pista con
  `aria-describedby`. El rótulo no lleva `for`, porque el grupo no es un
  campo; un clic en él lleva a la primera sección.
- Ocupa su fila, salvo que `class` traiga su ancho.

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
- **El mes es una rejilla ARIA** (DUI-63), con el patrón de calendario de las
  guías de ARIA: `role="grid"` nombrado por el título del mes, cabeceras con el
  día entero y una sola parada de Tab. Con el foco en un día, las flechas
  mueven el día, Inicio y Fin van al lunes y al domingo, RePág y AvPág cambian
  de mes y, con Mayús, de año; Enter y Espacio eligen. **El día es la celda**
  (`[data-dia]`, `role="gridcell"`), no un botón: lo elegido se lee en
  `aria-selected` —con `range`, también los días de en medio—, lo apagado en
  `aria-disabled` y el tono en la pastilla de dentro. En un test, busca la
  celda y no `getByRole('button')`.
- Cada elección sale como evento `pick` con el valor nuevo en `detail`
  (`x-on:pick="..."`). Úsalo para actuar al elegir —cerrar un panel, aplicar—
  en vez de un `$watch` sobre el modelo, que llega una vuelta tarde.
- `label`, `hint` y `required`, y el error del `wire:model`, como en
  `x-zygma-date`: el rótulo arriba y el pie abajo. En la celda no van.
- **`cell`** es el editor de la fecha de una celda de captura (DUI-38), como el
  combobox de celda: el campo es la celda, de borde a borde y sin borde propio,
  y el mes va en un panel teletransportado y anclado al `<td>`, recto, sin
  sombra y sin tomar el foco. Sin `range`. Se teclea de corrido: `23/10`,
  `23/10/26` o `23/10/2026` en el orden del formato elegido, con cuatro cifras
  delante año-mes-día, u «hoy»; mientras se teclea, el mes salta a la fecha
  que se lee y la resalta. **El modelo cambia solo al decidir**: Enter, Tab,
  salir o un clic en un día. Enter dispara `zygma-cell-enter`, que burbujea,
  un tick después, con la fecha ya en el `x-model` y los modificadores en
  `detail`; a media composición (IME), no. La primera tecla reemplaza la
  fecha, como en el combobox, salvo que ya se haya colocado el cursor: el día
  seleccionado con Mayús+→ se reemplaza solo. Si lo tecleado no es una
  fecha, marca el campo (`data-invalido`) y no sigue, y Tab o salir lo
  descartan, y Enter avisa además con `zygma-cell-invalid`, que burbujea desde
  la raíz con `detail.message` («No es una fecha: escríbela como
  dd/mm/aaaa.»), para que la celda pinte su aviso (DUI-66). El campo vacío
  enseña el patrón de `placeholder`. El clic en un día no lleva aviso: la celda guarda al cambiar el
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
  `@import "../../vendor/zygma/ui/resources/css/zygma-iso.css";`. Van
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

El texto claro u oscuro sale del `color` si es hex; con `var()`, `oklch()` o un
nombre va claro, y un fondo claro pide `tone="dark"`. El nombre accesible de la
tarjeta y del pase lleva todo lo que pintan, también lo que dice el QR; sin
nada que decir no son una imagen.

`x-zygma-scene` monta el objeto 3D: el anverso en el slot por defecto y el
reverso en `back`. Los dos slots deben tener la misma proporción — el reverso
se posa sobre el anverso y toma su tamaño.

Los materiales metal y cromo del pase son shaders WebGL que el componente
inyecta una vez por página, con respaldo en CSS. Pintan en un `<canvas
wire:ignore>` que deja el servidor, no montan en los clones del morph de
Livewire y sueltan su contexto al desmontarse: Chrome corta en unos 16
contextos vivos, y un lienzo perdido se retira y deja ver el respaldo. Cada estilo trae su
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

Cada componente manda su CSS con `@assets`, como el JS (DUI-65). Livewire lo
sube al `<head>` en la primera carga y, en una actualización, lo manda aparte
y lo añade una vez; no lo quita nunca. Antes iba con `@once`, en la primera
aparición de la pieza, y fallaba de tres formas que `@assets` borra:

- **El elemento raíz.** Un `<style>` antes del raíz eran dos nodos de primer
  nivel, y un componente Livewire cuya vista fuera solo esa pieza reventaba con
  `MultipleRootElementsDetectedException`. En el head no cuenta.
- **La primera instancia.** La hoja vivía en la primera pieza que se pintaba.
  Si esa pieza estaba en un componente de Livewire que se repintaba sin ella,
  la hoja se iba y el resto de la página se quedaba sin estilo: el avatar de
  la barra de la app de origen pasaba de 36 px a 12. Y al revés: si la primera estaba
  fuera, el componente cargaba sin la hoja y la traía al repintarse, el árbol
  cambiaba entre renders y el morph se llevaba el foco.
- **Dentro de un `<template>`.** Un `<style>` dentro de una plantilla no
  aplica, y el editor de una celda se quedaba sin hoja.

Dos reglas al escribir una pieza:

- **Una hoja que comparten varias piezas va en su parcial**
  (`parts/hojas/*`). Livewire cuenta cada `@assets` por la vista donde está
  escrito, y repetido en cada pieza la subiría varias veces.
- **Lo que va por `@assets` no lleva `\\`, ni una barra con un dígito, ni
  `$n`.** Livewire lo mete en el head con un `preg_replace` que los toma por
  referencias. `AssetsEnElHeadTest` lo vigila sobre lo servido, ya sin
  comentarios. Un JS que los necesite se queda en `@once`.

Sin Livewire, el proveedor define `@assets` con la semántica de `@once` y
esas trampas vuelven. El botón sigue importado desde el CSS de la aplicación.

## El JS de un componente va en `@assets`

Un `<script>` que llega en un morph de Livewire no se ejecuta. Con `@once`, un
componente que no estaba en la carga inicial —un select dentro de un
`x-zygma-dialog`, que pinta su contenido solo con `@if ($open)`— llega sin su
JS, y la consola dice `zygmaSelect is not defined`. Las pruebas no lo ven:
renderizan el HTML, y ahí el `<script>` está.

Por eso el JS va en `@assets`, de Livewire: en la carga inicial lo pone en el
`<head>`, y en una actualización lo manda en la clave `assets` de la respuesta
y lo ejecuta antes del morph. zygma-ui no depende de Livewire: sin él, el
proveedor define `@assets` con la semántica de `@once`.

- **La hoja también**, desde DUI-65: ver «Dónde va la hoja de un componente».
- **Sin clave.** `@assets` no acepta una, y su identidad sale de la vista y de
  la posición: dos vistas que inyecten el mismo JS lo cargan dos veces. Por eso
  cada script de Alpine lleva su guarda (`if (Alpine.__zygmaSelect) return`).
- **La trama y el revelado no se arreglan con esto.** `zygma-matrix` y
  `zygma-reveal` no son de Alpine: arrancan con `DOMContentLoaded` y
  `livewire:navigated`. Uno que llegue en un morph sigue sin arrancar; viven
  en el fondo de una página, no en un diálogo.
- **Lo comprueba la aplicación**, no el paquete. Sus pruebas no tienen
  Livewire, así que la prueba es preguntar al endpoint de actualización, como
  el navegador, y mirar la clave `assets` de la respuesta.

## Al escribir tests sobre estos componentes

Los componentes inyectan su CSS dentro del propio HTML, y su JS también
cuando no hay Livewire, así que **un aserto sobre el documento entero cuenta
también lo inyectado**. Ha mordido tres veces:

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
cd vendor/zygma/ui && vendor/bin/phpunit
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

**`sweep` enciende una luz del tono al abrirse**: nace en el centro del borde
de arriba, se abre por el borde hacia los dos lados a la vez y se apaga al
llegar a los costados, sin dar la vuelta. Es para el diálogo que pide atención
antes de algo que no se deshace; quien pide menos movimiento no la ve.

Sin `dismiss` no se emite ningún gancho de Livewire: ni Escape, ni clic en el
telón. Para una decisión que hay que tomar y no esquivar.

Escape no cierra mientras haya un `<dialog>` modal abierto encima, como el
editor de `x-zygma-photo`: ese Escape es suyo (DUI-93, lo cuenta `x-zygma-slide`).

## x-zygma-delete

La confirmación de eliminar un registro, sobre `x-zygma-dialog` centrado y con
su luz al abrirse. Lo que dice lo pone la aplicación: el componente no sabe si
algo se puede borrar ni qué lo usa.

```blade
<x-zygma-delete
    :open="$confirmando"
    label="producto"
    outcome="forever"
    title="Se borra para siempre"
    :record="$producto->name"
    :color="$producto->institution->brand_color"
    :points="['Nadie lo usa.', 'Esta acción no se puede deshacer.']"
    wire:model="deleteConfirmation"
    dismiss="cancelDelete"
    :action="'softDelete(\''.$producto->id.'\')'"
/>
```

**El desenlace decide el tono y el icono.** `forever` es rojo con la papelera;
`trash`, ámbar con el archivo, para lo que se puede restaurar. Sin desenlace,
rojo y el glifo del tono, con el título «Eliminar producto»: la tabla que
solo archiva pasa su detalle como viñetas. `tone` e `icon` los reemplazan.

**La forma dice qué entidad es.** `shape="square"`, el valor por defecto, para
lo que tiene marca, como una institución, un comercio o un producto; `round`
para una persona. La cápsula sigue al avatar. `image` es el logo o el retrato;
sin él, la inicial sobre `color`.

**La palabra habilita el botón en el navegador, y el servidor vuelve a
comparar.** Con `wire:model`, lo tecleado se enlaza con `$wire.entangle` sin
peticiones por tecla y viaja con el clic de confirmar. El botón nace
`disabled`, así que sin Alpine nadie confirma. La palabra por defecto es la del
idioma (`ELIMINAR`, `DELETE`); `word` la fija, y tiene que ser la misma que
compara el servidor.

`dismiss` es el método que cierra: Escape, el telón y Cancelar. `action` es la
expresión del clic de confirmar. El slot va entre las viñetas y la palabra,
para una línea de más, como un enlace a soporte.

## x-zygma-institution-request

«¿No encuentras tu banco?»: pedir una institución que no está en el catálogo.
Lleva el nombre, el sitio y el tipo, y mientras se escribe el nombre la
aplicación busca en su catálogo y ofrece la que encuentre. Solo registra la
institución, sin producto.

```blade
<x-zygma-institution-request
    :open="$solicitando"
    dismiss="cerrarSolicitud"
    wire:model="solicitud"
    wire:submit="enviarSolicitud"
    :match="$sugerida"
    match-action="elegirSugerida"
    :sent="$enviada"
/>
```

**Viaja en un arreglo, con un `wire:model` por clave**, como x-zygma-address:
`solicitud.name` con `live.debounce.300ms` y `solicitud.website` con
`live.blur` (viaja al salir del campo), para que el servidor busque por
cualquiera de los dos, y `solicitud.type` sin modificadores. `type` vacío es «No
sé», así que la propiedad nace con `'type' => ''`: con `null` no hay ninguno
marcado. Los errores salen por clave.

**`match` lo calcula la aplicación** con el nombre y el sitio en vivo: null, o `name`,
`logo` (una URL), `color` (el de su marca) y `detail`, un dato corto como el
dominio, que sale junto a «Ya está en el catálogo». Con él aparece como una fila
del catálogo, gris y con el borde de los campos: la marca va solo en el logo o,
sin él, en la inicial teñida de su color. Se enciende el índice de la rueda y «Sí,
es este» corre `match-action`.

**El envío es el del formulario**, y el pie va dentro, así que Livewire
desactiva el botón mientras viaja. Con `sent`, la confirmación ocupa el lugar
del formulario y su botón Listo corre `dismiss`, igual que Escape, el telón y
Cancelar.

`types` reemplaza la lista (valor y rótulo; `''` es «No sé»). Cada tipo es una
tarjeta de `x-zygma-choice` en tono `primary`; los cinco de fábrica traen su
icono de lucide y uno nuevo lleva el de una institución. Sin `svg()`, la
tarjeta pone la inicial. `title`,
`description` y `tone` (`info` por defecto) cambian la cabecera.

## x-zygma-institution-notices

Lo que la administración resolvió de las solicitudes de institución, en el
diálogo que la aplicación abre una vez al iniciar sesión. Tiene dos caras y
pinta una: con `requests`, la de la administración; si no, la de quien pidió.

```blade
{{-- Quien pidió --}}
<x-zygma-institution-notices
    :open="$avisando"
    dismiss="cerrarAvisos"
    :items="$avisos"
    answer-action="marcarLeido"
/>

{{-- La administración --}}
<x-zygma-institution-notices
    :open="$avisando"
    dismiss="cerrarAvisos"
    :requests="$porRevisar"
    review-action="irALaCola"
/>
```

**Cada aviso** lleva `id`, `tone` (`ready`, que ya está en el catálogo, o
`declined`, que no se agregó), `title`, `message` y `match`: null, o `name`,
`logo` (una URL) y `color`, como el de x-zygma-institution-request. La
institución sale como en su fila: el logo o la inicial teñida de su color, y
en gris sin color. Un sello en la esquina dice el tono.

**Se recorren de uno en uno.** «Sí, es este» responde a `ready` y «Entendido»
a `declined`; los dos corren `answer-action` con el id y pasan al siguiente,
y la caja toma el tono del de enfrente. El recorrido vive en Alpine y la caja
lleva `wire:ignore`: da igual si la aplicación quita el leído de `items` o lo
deja. Con el último respondido, cerrar es cosa de la aplicación (`open`).

**Cada solicitud** lleva `name`, el que escribió quien la pidió, y `match`, la
institución del catálogo a la que se parece, o null. Su única acción es
Revisar, que corre `review-action`.

La X, Escape y el telón corren `dismiss` sin marcar nada. `title` cambia el
rótulo de la cara que se pinta. Detrás va la rueda de
x-zygma-institution-request (`parts/rueda`), que gira una muesca por respuesta.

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
| `flush` | `bool` | El cuerpo a sangre: sin relleno y con un filete arriba. Deja en `--zygma-gutter` la sangría de la cabecera, 1.25rem |

```blade
<x-zygma-slide :open="$abierto" title="Nombre ante el banco" dismiss="cerrarAyuda">
    <x-slot:icon>@svg('lucide-user-round')</x-slot:icon>

    <p>La explicación larga, con el sitio que necesite.</p>
</x-zygma-slide>
```

**Sin `dismiss` no dibuja el aspa** ni escucha la tecla de escape: un panel que
no sabe cerrarse no debe prometer que sí.

**Escape es del `<dialog>` modal que esté encima.** El slide oye Escape en
`window`, y el `keydown` llega ahí antes de que un `<dialog>` nativo se cierre
con él: sin guarda, cancelar el recorte de un `x-zygma-photo` dentro de una Hoja
cerraría también la Hoja y, con un `dismiss` que reinicia el formulario, se
perdería lo escrito (DUI-93). Mientras haya un `dialog:modal` abierto (el
editor de `x-zygma-photo`, la vista de `x-zygma-file`, `x-zygma-dialogs`, la
paleta, el área grande de `x-zygma-input`), el slide no se cierra con Escape.
`x-zygma-dialog` e `x-zygma-inspector` hacen lo mismo.

**Al abrir, el foco va al `[autofocus]` del cuerpo**, o a la caja si no hay
ninguno. Lo busca dos frames después de mostrarla, porque `x-show` la enseña en
un frame y un campo oculto no recibe el foco (DUI-89). Para que la clave tome el
foco al crear y no al editar, condiciona el atributo (`:autofocus="$creando"`):
no hace falta ningún `setTimeout`.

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
| `id` | Lo que `desde` y `hasta` nombran. Entero o cadena: se comparan como cadena |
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

### La rueda y el dedo son de la página

El diagrama vive en medio de una página que se lee hacia abajo, así que no se
queda con ella (DUI-74). La rueda sola desplaza la página y saca la pista
«Ctrl + rueda para acercar» (⌘ en un Mac); con Ctrl o ⌘ acerca hacia el
puntero, y el pellizco del trackpad llega con Ctrl. En táctil el marco es
`touch-action: pan-y`: un dedo en vertical desplaza la página, y el diagrama se
mueve en horizontal o con la barra de abajo, que acerca, aleja y encuadra.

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

### Para el lector y el teclado

La raíz es un `role="group"` llamado «Diagrama de flujo»; `aria-label` le da
otro nombre. Las conexiones se dicen en una lista oculta («Alta lleva a Valida
(Sí)») y las etiquetas de las aristas no se leen sueltas. Al aprobar con el
teclado, el foco pasa a la insignia que sustituye al botón.

El lienzo se coloca al primer tamaño no nulo de su marco, así que un flujo
dentro de una pestaña oculta sale bien al mostrarse, y se reencaja al cambiar
de ancho mientras nadie haya movido la vista.

### Dagre va dentro del paquete

Es la única librería de terceros que se empaqueta: 17 KB comprimidos, inline
con el resto del JS, una vez por página y solo en las que pintan un flujo. Para
actualizarla se copia el `dist` de npm encima de `resources/js/dagre.min.js`.

### Fuera de alcance

Arrastrar nodos, conectarlos a mano, minimapa. Esto documenta un proceso;
editarlo es otro componente.

## x-zygma-toast

El aviso que confirma lo que acaba de pasar sin interrumpir. Va **una vez en
el layout**, al final del `body`: escucha `zygma-toast` en la ventana y pinta lo
que `flash()` haya dejado en la sesión. Dos componentes en la misma página
escucharían el mismo evento y cada toast saldría doble.

```blade
<x-zygma-toast mark="/img/logo.svg" style="--zygma-toast-top: 4.5rem" />
```

Se lanza desde Livewire con el trait, que tiene la forma de la API de
TallStackUI —migrar una llamada es cambiar el `use`—, o desde Alpine con el
evento:

```php
use Zygma\Ui\Concerns\Toasts;

$this->toast()->success('Contacto guardado', 'Ana Torres ya está en tu lista.')->send();
$this->toast()->error('No se pudo importar')->flash()->send();   // sobrevive a un redirect
$this->toast()->info('Listo')->timeout(8000)->send();            // milisegundos
```

```blade
<button x-on:click="$dispatch('zygma-toast', { type: 'success', title: 'Copiado' })">Copiar</button>
```

- **Los tonos son los métodos**: `success`, `error`, `warning` e `info`, con
  el título y una descripción opcional. `send()` hace
  `$this->dispatch('zygma-toast', type:, title:, description:, timeout:)`, así
  que en la prueba del componente se afirma con
  `->assertDispatched('zygma-toast', fn ($evento, $datos) => $datos['title'] === '…')`.
- **El trait no depende de Livewire**: solo usa el `dispatch()` de quien lo
  lleva y la sesión.
- **`flash()` no despacha**: guarda el toast en la sesión y lo pinta la página
  siguiente al arrancar. Acumula: dos en la misma petición son dos toasts.
  Con `wire:navigate` los toasts vivos se van con la página —la nueva trae su
  propio componente, vacío—, así que lo que deba llegar a ella va con
  `flash()`. No lleva `@persist`.
- **Dónde cuelga lo fija el layout** con `--zygma-toast-top` (1rem si no se
  dice), por `style` o por clase, que van a la raíz: lo que mida su navbar y
  un respiro. Es una variable y no un prop porque suele cambiar con el ancho.
- **La marca de agua es opcional**: el prop `mark` con la URL de la imagen, o
  `--zygma-toast-mark: url(...)` desde la hoja de la aplicación. Va al 9 %, que
  es el techo con el que la × de encima sigue en 4,8:1.
- **Es una pila**: el más nuevo al frente y hasta dos asomando. El puntero,
  el foco o un toque la despliegan en lista y detienen todos los relojes; la
  pestaña oculta también los detiene. Desplegada con más de uno aparece
  «Cerrar todos».
- **Dura lo que su tono** —éxito 4 s, información 5, aviso 7, error 10— o su
  `timeout`. El reloj se lee en dos sitios, el filo de arriba y el nivel del
  azulejo, que son la misma cuenta.
- **Se anuncia como `status`, y el error como `alert`**, con `ariaNotify()` y,
  donde no lo hay, en una región viva que ya está en la página. Escape cierra
  el toast que tiene el foco, no el más nuevo: una tecla global le quitaría el
  Escape a los diálogos.
- **Cada aviso deja un recibo en los recientes**: hasta cien por pestaña, en
  `sessionStorage`, que sobrevive a recargar y a `wire:navigate` y se va al
  cerrar la pestaña. No van a `localStorage` ni a una tabla: llevan montos y
  nombres, y un recibo de vista rápida no necesita sobrevivir a la pestaña. La
  clave lleva el id de quien entró (`zygma-toast-recientes:{id}`), así que en
  un equipo compartido quien entra no ve los de quien salió. Al arrancar, el
  motor borra las listas de otros usuarios. Para que también se borren al
  cerrar sesión, el layout de invitado tiene que montar `<x-zygma-toast />`.
- **Los recientes los abre `<x-zygma-toast-trigger />`, en la barra**, junto a
  la campana: un botón con cuántos hay en un círculo que topa en «+99». No va
  fijo al borde de la página porque tapaba lo que hubiera en él. Abre la lista
  en el sitio de la pila, con la tarjeta entera del aviso y el reloj quieto,
  una × por recibo y «Vaciar». Un aviso nuevo la cierra. Escape, con el foco
  dentro, la cierra y devuelve el foco al botón. Una utilidad que le pongas
  gana sobre su hoja. Un botón propio abre lo mismo con
  `$dispatch('zygma-toast-recientes')` y lee `$store.zygmaToast.cuenta`.
- **El tono vive en el azulejo.** El borde y el filo son neutros. No le
  añadas color al resto de la tarjeta: el icono queda en 3,3:1 con el azulejo
  lleno, y es el margen más corto de la pieza.

## x-zygma-tooltip y x-zygma-tooltips

`data-tooltip="…"` en cualquier elemento le pone una burbuja (DUI-85), y
`data-tooltip-position="left"` la lleva al costado. La pinta
`<x-zygma-tooltips />`, que va **una vez en el layout**, al final del body,
como `<x-zygma-dialogs />`: una sola burbuja para la página, en un
`popover="manual"`, así que ningún ancestro con `overflow` la recorta. Varias
piezas del paquete la emiten (el motivo de un interruptor bloqueado, una
opción del riel); sin el motor en el layout, no se ve.

```blade
{{-- Un botón de solo icono: la burbuja le da nombre si no lo tiene --}}
<button type="button" data-tooltip="Agregar variantes condicionales" wire:click="variantes">
    @svg('lucide-git-branch', 'size-3.5')
</button>

{{-- El «?» junto a un rótulo --}}
<span class="text-sm font-medium">Notas</span>
<x-zygma-tooltip text="Visible en el detalle del producto" />
```

- **Se abre con el puntero y con el foco del teclado**, Escape la cierra y el
  puntero puede pasar sobre ella sin que desaparezca (WCAG 1.4.13). El
  primer Escape es de la burbuja: no cierra también el diálogo en el que
  vive.
- **El lector no espera al gesto.** Al cargar, y con lo que Livewire pinte
  después, un elemento sin nombre toma el texto como `aria-label`, y uno con
  otro nombre, como `aria-description`. Lo que escribió el autor gana. Si el
  texto cambia o se va, la burbuja y los atributos lo siguen.
- **`x-zygma-tooltip` es el «?»**: un `type="button"` cuyo nombre es el texto,
  porque su único trabajo es decirlo. Un clic o un toque lo deja abierto
  hasta otro clic o Escape, que es como se lee en un celular. Con `label`, el
  nombre es ese y el texto queda de descripción.
- **Lo que el usuario necesita para actuar no va en una burbuja**: va en el
  `hint` del campo, a la vista.
- **En un campo, con `tooltip`**: x-zygma-input (y x-zygma-phone), x-zygma-select
  y x-zygma-photo ponen el «?» junto a su rótulo con `tooltip="…"`. Va fuera
  del `<label>`, en la misma fila: dentro, su texto entraría en el nombre del
  campo.

## x-zygma-dialogs

El gemelo de `x-zygma-toast` para lo que pide una respuesta antes de seguir. Va
**una vez en el layout**, al final del `body`: escucha `zygma-dialog` en la
ventana y abre lo que `flash()` haya dejado en la sesión. Es la caja de
`x-zygma-dialog` sobre un `<dialog>` nativo abierto con `showModal()`.

```blade
<x-zygma-dialogs />
```

Se lanza desde Livewire con el trait, que tiene la API del diálogo de
TallStackUI. Migrar una llamada es cambiar el `use`:

```php
use Zygma\Ui\Concerns\Dialogs;

$this->dialog()
    ->question('¿Eliminar contacto?', "{$contacto->nombre} se va de tu lista.")
    ->confirm('Eliminar', 'delete', $id)     // llama delete($id) en ESTE componente
    ->cancel('Cancelar')                     // sin método: solo cierra
    ->send();

$this->dialog()->success('Cuenta importada')->flash()->send();   // sobrevive a un redirect
```

- **Los tonos son los métodos**: `success`, `error`, `info`, `warning` y
  `question`, con el título y una descripción opcional. Con `error` y `warning`
  el botón de aceptar es `danger`; con los demás, `primary`.
- **Texto, nunca marcado.** El título y la descripción van en `x-text`. Lo que
  escribió la gente se pasa tal cual: un `e()` heredado de TallStackUI, que
  pinta con `x-html`, aquí se vería como `&lt;` literal. Al migrar se quita.
- **`confirm(texto, método, params)` y `cancel(…)`**, los tres opcionales. El
  método se llama en el componente que lanzó el diálogo y en ningún otro, con
  `params` como único argumento, o sin argumentos si no hay. Sin `confirm()` el
  diálogo lleva un botón «Entendido» que solo cierra. Sin `cancel()` no lleva
  botón de cancelar.
- **El método tiene que ser público** en el componente, porque lo llama el
  navegador con `$wire.call()`. Valida y autoriza dentro, como en cualquier
  acción de Livewire: que el diálogo lo haya pedido no prueba nada.
- **El foco decide qué hace Enter.** Al abrir cae en aceptar, salvo en `error`
  y `warning`, donde aceptar es el botón rojo: ahí va a cancelar, o a la equis
  si no hay cancelar y aceptar llama un método. Así Enter no ejecuta lo que
  no se deshace. TallStackUI acepta con Enter en todos los tonos.
  **Escape y un clic en el telón lo descartan**, salvo con `persistent()`. La
  equis cierra siempre. Un clic que empieza en la caja y se suelta en el
  telón no descarta. Persistente no es absoluto: Chrome deja que el primer
  Escape se prevenga solo si la página tuvo un clic o una tecla, así que un
  diálogo que llega con `flash()` se cierra al primer Escape y, con
  activación, al segundo seguido. Eso cuenta como descartar.
- **`hook(['ok' | 'close' | 'dismiss' => ['method' => …, 'params' => …]])`**:
  `ok` al aceptar un diálogo cuyo botón no llama nada, `close` al cerrar con la
  equis y `dismiss` al descartar. Un momento que no existe lanza
  `InvalidArgumentException`.
- **Eventos de ventana**: `zygma-dialog:accepted`, `zygma-dialog:rejected` y
  `zygma-dialog:dismissed`, con los datos del diálogo en `detail`.
- **`flash()` no despacha** y `flash(true)` despacha y guarda. Sin `dispatch()`,
  desde un controlador, va siempre a la sesión. En la página siguiente el
  componente que lo lanzó ya no existe, así que sus botones solo cierran.
- **En la prueba del componente** se afirma el evento:
  `->assertDispatched('zygma-dialog', fn ($e, $d) => $d['confirm']['method'] === 'delete')`.
  La respuesta se prueba llamando al método directamente.
- **Lleva `wire:ignore`**: dentro de un componente Livewire, un morph le
  quitaría el atributo `open` y lo cerraría sin pasar por el motor.

## x-zygma-palette

La búsqueda de Ctrl K. Va **una vez en el layout**, fuera de todo componente de
Livewire, y la abre su disparador, Ctrl K o Cmd K, la barra fuera de un campo,
o el evento `zygma-palette-open` en la ventana.

```blade
<x-zygma-palette
    :index="route('buscar.indice', ['v' => $huella])"
    :text="route('buscar.texto')"
    :ask="route('buscar.preguntar')"
    :badges="['manual' => ['label' => 'Manual', 'icon' => 'lucide-book-open']]"
/>

<x-zygma-palette-trigger />                       {{-- el de la barra --}}
<x-zygma-palette-trigger size="lg" label="Buscar en la documentación" />
<button x-on:click="$dispatch('zygma-palette-open', { scope: 'accesos' })">Buscar en Accesos</button>
```

La paleta no sabe qué busca. La aplicación le da tres URL, y cada una tiene su
contrato.

**`index`, el índice.** Un JSON que la paleta descarga la primera vez que se
abre y recorre en el navegador. Ponle la huella del contenido en la URL y una
caché larga: cuando cambie, cambia la URL.

```json
{
  "groups": [{ "key": "accesos", "label": "Accesos", "icon": "lucide-key-round" }],
  "entries": [
    { "id": "accesos/usuarios", "group": "accesos", "title": "Usuarios", "subtitle": "Manual de usuario",
      "icon": "lucide-book-open", "url": "/docs/accesos/usuarios", "weight": 800, "badge": "manual" },
    { "id": "accesos/usuarios#roles", "group": "accesos", "parent": "accesos/usuarios", "title": "Roles",
      "icon": "lucide-hash", "url": "/docs/accesos/usuarios#roles" },
    { "id": "regla:D11", "group": "reglas", "code": "D11", "title": "Un permiso se nombra en español",
      "icon": "lucide-scale", "url": "/docs/reglas#d11", "fuzzy": false },
    { "id": "tema", "group": "acciones", "title": "Cambiar de tema", "icon": "lucide-moon",
      "event": "cambiar-tema", "remember": false }
  ],
  "scopes": { "accesos": { "label": "Accesos", "ids": ["accesos/usuarios"] } },
  "suggestions": ["accesos/usuarios"],
  "icons": { "lucide-key-round": "<svg …>" }
}
```

- **El orden de `groups` es el de desempate**: el grupo con el mejor acierto
  va primero, y a igualdad manda ese orden.
- **`weight` ordena por qué casa el título**: 600 si no se dice. El código
  exacto gana a todo, y lo que solo casa por el subtítulo vale 200.
- **`parent` anida**: una entrada cuya madre también casó sale debajo de ella,
  hasta dos por madre. Un alcance que lleva a la madre trae a sus hijas.
- **`url` navega y `event` despacha** un evento en la ventana, para lo que
  solo la página sabe hacer.
- **`remember: false`** deja una entrada fuera de lo reciente y de lo fijado.
  **`fuzzy: false`** la deja fuera de «¿Quisiste decir…?».
- **Los iconos los pinta la aplicación**: `icons` lleva el SVG de cada nombre
  que usen los grupos y las entradas. El paquete no obliga a un set de iconos.
- **`badge` es una clave de la prop `badges`**, que pinta el distintivo del
  paquete con su `tone` e `icon`. Va a ancho fijo, para que caigan en columna.

**`text`, el texto.** `GET {text}?q=…&scope=…` responde
`{"results": [{"id", "group", "title", "document", "url", "snippet"}]}`. Lo
pide cuando la persona deja de teclear y suma lo que llega al final de su
grupo. `snippet` llega como HTML: **escápalo en el servidor** y marca lo
buscado con `<mark>`. Es lo único que la paleta pinta tal como viene.

**`ask`, la IA.** `POST {ask}` con `{"q", "scope"}`, con el token CSRF de la
etiqueta meta o de la cookie. La respuesta es un `text/event-stream` con estos
eventos, todos con JSON en `data`:

| Evento | `data` | Cuándo |
| --- | --- | --- |
| `sources` | `[{"n": 1, "id", "title", "document", "url"}]` | Primero. Sale de la búsqueda, no del modelo |
| `delta` | `{"text": "…"}` | Cada trozo de la respuesta |
| `done` | `{}` | Al terminar |
| `error` | `{"code": "no_sources"}` | `no_sources`, `limit` o `unavailable` |

Vale también un JSON de una vez, `{"text", "sources"}` o `{"error": {"code"}}`,
y un 429 se lee como `limit`. El paquete no conoce ningún SDK: la aplicación
traduce el suyo a estos eventos.

- **La fila «Preguntar» va siempre al final** y solo se elige con Enter o con
  clic: Enter abre el primer resultado. Cuando nada casa, es la única fila.
- **El texto del modelo se pinta como texto, nunca como HTML.** Una cita `[n]`
  es un enlace solo si `n` está entre las fuentes; si no, queda como texto.
- **Teclear, volver o cerrar cancela** la respuesta a medias. Se anuncia al
  terminar, no con cada trozo.

**Lo reciente y lo fijado** viven en `localStorage`, con el prefijo de
`storage`. Un enlace de la página apunta una visita con
`$store.zygmaPalette.visit(id)`. La paleta solo guarda ids: lo que ya no está en
el índice deja de salir solo.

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
  Escape. Sin ella, no hay ninguno de los tres. Escape no cierra mientras haya
  un `<dialog>` modal abierto encima, como en `x-zygma-slide`.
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
- **`label-width`** en la sección es el ancho de los nombres en `rows`, sin
  la sangría: 5rem por defecto, que alcanza para «Cuándo» o «IP». Un catálogo
  con «Código CLABE» o «En los selectores» pide `6.5rem`.
- **La sangría sale de `--zygma-gutter`** (0.75rem si nadie la pone). Dentro
  de `<x-zygma-slide flush compact>` vale la de su cabecera, así que el
  distintivo de cada sección cae debajo del azulejo y su título debajo del
  del panel. Es la vista rápida de un registro del catálogo: el nombre del
  registro de título del panel, lo que tiene en filas y lo que le falta en
  su propia sección, cada dato con lo que cuesta no tenerlo.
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
- **La hoja va en `@layer components`** (DUI-67): las utilidades del
  consumidor ganan —`hidden`, `absolute`, `shrink`, `h-6 w-6` en el icono—.
  Sin capa, una regla del paquete ganaba a cualquier utilidad.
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

**Los afijos (prefijo, sufijo, lada y botones de paso) tienen el estilo
Brasa:** un bloque con el relieve de los botones, el símbolo en el naranja de
la marca con un 9 % de negro (5.0 a 1 en claro y 5.2 a 1 en oscuro, sin que la
hoja sepa cuál es cuál) y el sufijo en versalitas. De ellos sale una luz que se
desvanece dentro del campo; al enfocar, el afijo se enciende con el degradado
del botón primario y la luz crece. Lo pone la hoja del campo: no hay prop.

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
  con todo seleccionado; mide a lo sumo el ancho de la ventana, para que ⤢
  quepa en un celular. Enter avisa con `zygma-cell-enter` un tick después, con
  los modificadores en `detail` (`enterkeyhint="done"`); Mayús o Alt+Enter,
  salto de línea; a media composición (IME), Enter y Escape son del IME. ⤢ lleva la misma área a un panel grande
  y centrado con la forma de `x-zygma-dialog` (su caja y su telón, el
  distintivo en la cabecera y `x-zygma-btn` en el pie; DUI-43), con `title-from` de título (una expresión de JS, evaluada en la
  celda), Guardar —`zygma-cell-save`: guarda y se queda— y Cancelar; ahí Enter
  es salto de línea, Ctrl o Cmd+Enter guarda y Escape vuelve; Tab recorre el
  área, Cancelar y Guardar sin salir del panel, y Escape desde un botón también
  vuelve. El panel grande es un `<dialog>` abierto con `showModal()` (DUI-66):
  lo de fuera queda `inert` y el telón es su `::backdrop`; anclado va cerrado
  y a la vista por su clase. Guardar lo cierra antes de avisar, para que la
  celda pueda tomar el foco. Tab y Escape del área anclada son de la celda, y
  como el área vive en el `body` **se cortan y se reenvían desde la raíz**,
  que sí está en la celda: un `keydown` sintético que burbujea, con
  `shiftKey` en el de Tab, así que quien oye en `window` con `dentro()` los
  sigue oyendo. Escape no llega a `window` con su evento original —un slide o
  un diálogo de fuera se cerrarían—. La salida del foco hacia algo enfocable
  de fuera del área y su panel se avisa desde la raíz con `zygma-cell-leave`
  (`detail.relatedTarget`); el `focusout` nativo sigue llegando.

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

### El id de un campo

Sale del dato —el `wire:model`, si no el `x-model`, si no el `name`— y no del
azar: uno nuevo en cada render hace que el morph de Livewire reemplace el campo
y se pierda el foco. Dentro de un componente Livewire lleva además seis
caracteres del componente (`zygma-input-search-a1b2c3`), para que dos tablas con
`wire:model="search"` no compartan id. Quien necesite un id fijo —una prueba, un
`getElementById`— lo pasa con el prop `id`, que gana siempre.

### El afijo no cambia el alto

El campo mide 36 px de fuera a fuera, con prefijo o sin él: dentro de la caja
el marco es de ella, así que al control se le descuentan sus dos píxeles de
borde. Sin ese descuento, dos campos hermanos en una rejilla quedan
desalineados por dos píxeles.

### Solo lectura: cursiva y candado, sin prop

`readonly` es el atributo nativo y llega al control como cualquier otro. Un
campo de solo lectura sigue contando, viaja en el formulario y se lee con el
color del texto; la hoja lo pone en cursiva y le cuelga un candado al final,
en `--ui-primary-500` (DUI-78). `disabled` no lleva nada de eso: el campo no
cuenta y basta con apagarlo.

```blade
<x-zygma-input label="Slug" wire:model="form.slug" :readonly="(bool) $record" />
```

La regla vive en `zygma-input.css` sobre `:is(input, textarea).zygma-campo`, así
que también la heredan el área, la caja de un afijo (ahí el candado entra en la
fila, antes del sufijo) y `x-zygma-color`. El combobox no: su campo es el
buscador. Si el campo tiene error, el aviso ocupa la esquina y el candado no
sale.

### La contraseña: ver lo escrito y Bloq Mayús, sin prop

Con `type="password"` el campo trae al final un botón para ver lo escrito y
un aviso mientras Bloq Mayús está activado, lo que traía la contraseña de
TallStackUI (DUI-80). No hay `x-zygma-password`: es el mismo campo.

```blade
<x-zygma-input label="Contraseña" type="password" wire:model="form.password" autocomplete="new-password" />
```

- El botón es `type="button"`, para no enviar el formulario, con rótulo fijo
  («Mostrar contraseña») y `aria-pressed`: el patrón de un botón de dos
  estados. Va en el orden de Tab y se apaga con `disabled`.
- El tipo del control lo cambia Alpine con `x-bind:type`, así que sobrevive a
  un render de Livewire.
- El aviso es un `<p role="status">` que ya está en la página, vacío: una
  región viva que aparece con su texto no siempre se anuncia. Bloq Mayús se
  lee con `getModifierState` en cada tecla y el aviso se va al salir.
- Con prefijo o sufijo no hay botón: el final de la caja es del sufijo.
- Con error, el aviso de inválido se corre a la izquierda del botón; de solo
  lectura, el candado también.
- Las reglas de fuerza de TallStackUI no entran. El generador sí, y se pide.

### La contraseña que se genera y se copia: `generate` y `copy`

Dos botones más, a la izquierda del de ver, para el alta de un usuario: la
contraseña la pone quien administra y se la tiene que pasar a alguien.

```blade
<x-zygma-input label="Contraseña" type="password" wire:model="form.password"
              autocomplete="new-password" generate copy />
<x-zygma-input label="Contraseña" type="password" wire:model="form.password" generate="16" />
```

- **`generate`** escribe una contraseña al azar, **la deja a la vista** —nadie
  la tecleó, así que hay que poder leerla— y la manda al dato. A secas son 12
  caracteres; `generate="16"`, los que diga, entre 8 y 64.
- Sale de `crypto.getRandomValues`, sin sesgo (lo que cae en el sobrante del
  módulo se vuelve a tirar) y **sin los caracteres que se confunden**: ni 0 ni
  O, ni 1 ni l ni I. Lleva al menos una minúscula, una mayúscula, un número y
  un símbolo (`!@#%&*?+-=`), para pasar las reglas de siempre. El servidor la
  valida igual que una escrita a mano.
- **El valor es del control**, no del motor: el `wire:model` o el `x-model`
  van en el `<input>`, así que generar escribe en él y emite `input`, `change`
  y `blur`, que son los que oyen `wire:model`, `.change` y `.blur`.
- **`copy`** copia lo escrito. El icono pasa a una palomita y una burbuja
  dice «Copiado» sobre los botones: es un `role="status"` que ya está en la
  página, vacío, y no empuja el formulario al salir. Vacío, no copia nada.
- `navigator.clipboard` solo existe en un contexto seguro. En un `http` que
  no sea `localhost` —un entorno de desarrollo con su dominio— se copia desde
  un área de texto que no se ve; del propio campo no se puede, porque el
  navegador no copia de un `type="password"`.
- De solo lectura no genera; deshabilitado, ninguno de los dos se pulsa. Como
  el botón de ver, no van con prefijo ni sufijo.
- Su lógica vive en `zygma-password.js` y solo se carga con uno de los dos
  props: la contraseña de siempre sigue cabiendo en dos booleanos.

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

## x-zygma-number

Un número ya decidido: entero, decimal o porcentaje. Por dentro es
`x-zygma-input` en modo número, con lo que cada clase pide puesto de antemano.

```blade
<x-zygma-number label="Pagos" wire:model="pagos" min="1" />
<x-zygma-number kind="decimal" decimals="4" label="Tipo de cambio" wire:model="tipoDeCambio" />
<x-zygma-number kind="percent" label="Tasa anual" wire:model="tasa" min="0" max="100" />
```

- **`kind`**: `integer` (por defecto, 0 decimales y teclado de dígitos),
  `decimal` (2 decimales) o `percent` (2 decimales y `%` al final).
  `decimals` cambia los decimales de cualquiera.
- **Lo que viaja es el número, o null** si queda vacío: `public ?int $pagos`,
  `public ?float $tasa`. El campo enseña «1,250.5» y la cadena con comas nunca
  llega al servidor. El porcentaje viaja como 12.5, no como 0.125.
- **`min` y `max` recortan al salir del campo**, no a media escritura: teclear
  «1» camino de «15» no salta al mínimo. Con `min` de 0 o más no se deja
  teclear el menos.
- **Para dinero, `x-zygma-input money`**, que guarda centavos enteros.

## x-zygma-phone

Un teléfono con su lada: la bandera y el código en un `<select>` al principio
del campo, y el número con la máscara de su país.

```blade
<x-zygma-phone label="Teléfono" wire:model="telefono" />
<x-zygma-phone label="WhatsApp" wire:model="whatsapp" :countries="['MX', 'US']" />
```

```php
use Zygma\Ui\Rules\Telefono;

$this->validate([
    'telefono' => ['required', new Telefono],
    'whatsapp' => ['nullable', new Telefono(['MX', 'US'], celular: true)],
]);
```

- **Viaja el número internacional (E.164)**: `+525512345678`, o `''` sin
  número. Un valor que llega con su `+` elige la lada solo, y pegar
  `+57 300 123 4567` también la cambia.
- **Las ladas, las máscaras y el ejemplo del `placeholder` salen de
  libphonenumber** (`giggsey/libphonenumber-for-php-lite`), para cualquier
  país. Sin `countries`, las de `Support\Paises::LADAS`: México, Estados
  Unidos, Colombia, Argentina, Chile, Perú, Ecuador, Guatemala y Brasil.
  `country` es la de por defecto, o la primera de la lista.
- **Un país puede tener varias máscaras**, la del fijo y la del celular, y el
  campo toma la primera en la que caben los dígitos: un fijo de Brasil tiene
  10 y un celular 11; un celular de Argentina lleva su 9 (`+54 9 11…`).
- **`Rules\Telefono` valida de verdad**, contra libphonenumber y no contra
  una longitud: «+52123» tiene la forma pero no es un número. Con países,
  solo esos; con `celular: true`, nada de fijos.
- **La bandera es la redonda de circle-flags**, servida por el paquete.
- **El `<select>` es nativo y transparente** sobre la bandera y el código:
  cerrado enseña lo que cabe y abierto el país entero. El teclado y el lector
  de pantalla hablan con él.

## x-zygma-curp, x-zygma-rfc y x-zygma-nss

Las claves de identidad de México. Por dentro son `x-zygma-input` con
`mx="curp"`, `mx="rfc"` o `mx="nss"`, y en el servidor las validan
`Rules\Curp`, `Rules\Rfc` y `Rules\Nss`.

```blade
<x-zygma-curp label="CURP" wire:model="datos.curp" birth-from="$wire.datos.fecha_nacimiento" />
<x-zygma-rfc label="RFC" type="fisica" wire:model="datos.rfc" curp-from="$wire.datos.curp" />
<x-zygma-nss label="Número de seguro social" wire:model="datos.numero_seguro_social" />
```

```php
use Zygma\Ui\Rules\{Curp, Nss, Rfc};

$this->validate([
    'datos.curp' => ['nullable', new Curp(nacimiento: $this->datos['fecha_nacimiento'])],
    'datos.rfc' => ['nullable', new Rfc(tipo: 'fisica', curp: $this->datos['curp'])],
    'datos.numero_seguro_social' => ['nullable', new Nss],
]);
```

- **El valor es del control**, como en la contraseña: el `wire:model` se
  queda en el `<input>`. Viaja en mayúsculas y sin espacios ni guiones; el
  NSS, como cadena de 11 dígitos (hay ceros a la izquierda). Pegar
  `gode 561231-gr8` deja `GODE561231GR8`.
- **Sin `maxlength`**: cortaría un pegado con espacios antes de limpiarlo. El
  motor recorta a 18, 13 u 11.
- **El veredicto llega al completar o al salir**, nunca a media escritura.
  Mientras se escribe la CURP, la pista descifra la fecha, el sexo y el
  estado. El error del servidor manda sobre la pista hasta que se teclea.
- **El mismo veredicto en los dos lados.** `zygma-mx.js` y `Support\Mx` siguen
  el mismo algoritmo: si se toca uno, se toca el otro.
- **Error**: forma, fecha que no existe, dígito de la CURP o del NSS, RFC del
  tipo equivocado. **Aviso** (se deja guardar): el dígito del RFC —el SAT
  tiene RFC vigentes que no cuadran; `Rfc(digito: true)` lo exige—, las
  cuatro letras que forman una palabra inconveniente y los cruces.
- **Cruces**: `birth-from` y `curp-from` son expresiones de JS, como
  `title-from`. En el servidor el cruce es error solo si la regla recibe el
  dato: `Curp(nacimiento:)`, `Rfc(curp:)`, `Nss(nacimiento:)`. El RFC cruza
  solo la fecha con la CURP: las letras difieren de forma legítima (Ñ, palabras
  inconvenientes).
- **Los genéricos del SAT** (`XAXX010101000`, `XEXX010101000`) solo pasan con
  `Rfc(genericos: true)`.
- **Evento `zygma-mx-check`** al dar el veredicto: `{ kind, value, state, reason,
  data }`. En la CURP, `data` trae `nacimiento`, `sexo` y `entidad`: sirve para
  ofrecer «usar esta fecha de nacimiento».
- **`Support\Mx::ESTADOS`**: los 32 estados por su clave de la CURP, con su
  clave de INEGI y el nombre que se guarda.
- **No se verifica en línea** (RENAPO, SAT, IMSS): se revisa la forma, la
  fecha y el dígito, que atrapan el error de dedo.

## x-zygma-address

Un domicilio de México que parte del código postal. Con el quinto dígito
pregunta a la fuente, llena el estado y el municipio —de solo lectura— y
ofrece las colonias del CP en una lista con buscador.

```php
use Zygma\Ui\Concerns\BuscaCodigoPostal;
use Zygma\Ui\Rules\Domicilio;

use BuscaCodigoPostal;

public array $domicilio = [];

public function guardar(): void
{
    $this->validate(Domicilio::reglas('domicilio'));
}

// En un proveedor de la aplicación: la fuente de CP.
$this->app->singleton(CodigosPostales::class, MiFuenteDeCp::class);
```

```blade
<x-zygma-address label="Domicilio" wire:model="domicilio" lookup-using="buscarCodigoPostal" required />

{{-- Con búsqueda de dirección y solo colonias de la lista --}}
<x-zygma-address wire:model="ubicacion" lookup-using="buscarCodigoPostal"
    suggest-using="sugerirDireccion" place-using="detalleDireccion" strict />

{{-- Con mapa de Google: el domicilio mueve el pin y el pin llena el domicilio --}}
<x-zygma-address wire:model="domicilio" lookup-using="buscarCodigoPostal"
    geocode-using="geocodificar" reverse-using="ubicacionInversa"
    :map-key="config('services.google_maps.browser_key')" :map-id="config('services.google_maps.map_id')" />
```

- **Viaja en un arreglo** con claves fijas: `codigo_postal`, `estado`,
  `municipio`, `ciudad`, `colonia`, `calle`, `numero_exterior`,
  `numero_interior`, `lat` y `lng`. Cada campo es un `x-zygma-input` con
  `wire:model` a su clave (sin modificadores: el motor escribe con `$set`, sin
  peticiones) y su error sale de `domicilio.calle`, `domicilio.colonia`…
- **La fuente la pone la aplicación**: una clase que implementa
  `Contracts\CodigosPostales::buscar(string $cp): ?Support\CodigoPostal` y
  devuelve el estado con el nombre de `Support\Mx::ESTADOS`. Lanza si falla.
  El catálogo de Correos de México no se empaqueta: su licencia prohíbe
  distribuirlo.
- **`Concerns\BuscaCodigoPostal`** trae `buscarCodigoPostal()`: devuelve el
  CP, null si no existe o `['error' => true]` si la fuente falló. Sin fuente
  enlazada, null.
- **Nunca se atora**: si el CP no existe o la fuente falla, estado, municipio
  y colonia se desbloquean y aparece «Reintentar». Cambiar el CP vacía lo que
  depende de él y conserva calle y números.
- **Un registro guardado no pregunta nada al abrir**: las colonias se piden
  al abrir la lista o al salir del CP.
- **La colonia oficial manda.** Con una sola, queda elegida. La de una
  sugerencia o del pin se cruza con la lista: sin acentos, mayúsculas ni
  puntuación, con los ordinales en número y las abreviaturas de Correos
  («Anahuac 1ra Sección» es «Anáhuac 1a Secc», «Roma Nte.» es «Roma Norte»),
  o la única que la contiene; si no está, se abre la lista. Sin `strict` hay «Mi colonia no
  aparece» y lo escrito se queda; con `strict`, lo que no casa vuelve a la
  última aceptada.
- **Buscar dirección** (`suggest-using` y `place-using`, los dos): el texto
  da hasta 5 `{ id, principal, secundario }`; el id, las claves del domicilio
  que sepa, con `lat` y `lng`. El número interior no se pisa. Cambiar de
  proveedor es cambiar esos métodos de la aplicación.
- **`geocode-using`** se llama una vez por firma, 800 ms después del último
  cambio: sin mapa, cuando hay CP, colonia, calle y número; con mapa, desde el
  CP, para centrarlo. Recibe `valor` y devuelve `['lat' => …, 'lng' => …]`.
  Un mapa propio en el slot `map` lee `valor` y corrige con `ubicar(lat, lng)`.
  Guardar la coordenada es decisión de la aplicación.
- **El mapa (`map-key`) va en los dos sentidos.** Cambiar el domicilio mueve
  el pin (`geocode-using`; con CP el mapa se acerca, con calle y número más).
  Arrastrar el pin, o tocar el mapa, cambia las coordenadas y, con
  `reverse-using` (`lat, lng` → las claves que sepa), llena calle, número, CP y
  colonia. Con el CP ya encontrado, su estado y su municipio mandan sobre los
  de Google; en otra calle, el número viejo se borra; el número interior no se
  pisa. Lo que el pin llena no vuelve a geocodificarse, para que el pin no
  brinque. A la derecha de los campos si el bloque mide 42rem o más; si no,
  abajo.
- **Lo que pide el mapa**:
  - Una llave de navegador de Google con Maps JavaScript API, restringida por
    dominio (`map-key`). La geocodificación va por los métodos de la
    aplicación con una llave de servidor y Geocoding API: la de navegador no
    geocodifica.
  - Un Map ID propio en producción (`map-id`): el pin es un
    `AdvancedMarkerElement` y lo exige. `DEMO_MAP_ID`, el de fábrica, es solo
    para desarrollo. El mapa sigue el modo oscuro de la página al cargar.
  - La CSP abierta a Google: `script-src`, `img-src` y `connect-src` con
    `https://*.googleapis.com`, `https://*.gstatic.com` y `https://*.google.com`;
    `font-src https://fonts.gstatic.com`; `style-src https://fonts.googleapis.com`;
    `frame-src https://*.google.com` y `worker-src blob:`.
  - Un padre que le dé ancho (un bloque, o `w-full` en un flex): con mapa el
    bloque es un contenedor de consulta y no aporta ancho propio.
  - Si la búsqueda usa Google Places, el mapa tiene que ser de Google: sus
    términos no dejan pintar resultados de Places en otro mapa.
  - Si Google Maps no carga, el domicilio se captura igual: el mapa es ayuda.
- **`Rules\Domicilio::reglas($base, $requeridos, verificar: false)`** da una
  regla por clave. Con `verificar`, la colonia tiene que ser del CP según la
  fuente; si la fuente falla, no bloquea.
- **Eventos**: `zygma-address-lookup` `{ cp, found, colonias }`,
  `zygma-address-complete` `{ value }` y `zygma-address-located`
  `{ lat, lng, source }` (`place`, `geocoder` o `pin`).

## x-zygma-country

Elegir un país: `x-zygma-select searchable` con los 249 de ISO 3166-1 ya
puestos, en el idioma de la aplicación y con Latinoamérica primero.

```blade
<x-zygma-country label="País" wire:model="pais" />
<x-zygma-country label="País de la cuenta" wire:model="pais" :countries="['MX', 'US', 'CO']" />
```

- **Viaja el código ISO de dos letras**: `MX`.
- **Los nombres salen de `intl`**, ordenados con su `Collator`: la Á va junto
  a la A. Sin `intl` queda el código.
- **`countries`** limita la lista a esos códigos, sin grupos. Los props de
  `x-zygma-select` valen aquí.
- **Cada país con su bandera redonda**, de circle-flags (MIT), en
  `resources/flags` y servida por la ruta `zygma-ui.flag` con caché de un año:
  sin CDN. Las imágenes del desplegable cargan diferidas, así que abrir la
  lista no baja las 249. Sin emojis de bandera: Windows enseña dos letras y un
  sistema sin la fuente, cuadros vacíos.
- **La búsqueda ignora los acentos**: «peru» encuentra Perú.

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

## x-zygma-progress

El avance hacia un tope (DUI-81): una barra, o con `circle` un anillo con la
cifra al centro.

| Prop | Tipo | Qué hace |
|---|---|---|
| `percent` | `int\|float\|string` | Ya calculado; se acota de 0 a 100 |
| `size` | `string` | Barra de 4, 6 u 8 px (`xs`, `sm`, `md`); anillo de 36, 48 o 64 px |
| `tone` | `?string` | Sin él, el acento de la marca; `success`, `warning`, `danger` o `info` |
| `circle` | `bool` | El anillo, con la cifra al centro |

```blade
<x-zygma-progress :percent="$cifra['porcentaje']" size="xs" :tone="$cifra['cerca'] ? 'danger' : null" aria-label="Correos de este mes" />
<x-zygma-progress circle :percent="$progress" size="sm" />
```

- **El umbral es de la aplicación.** El componente no sabe qué es «cerca del
  tope»: la vista calcula la condición y pasa el tono.
- **Una cifra fuera de rango no saca la barra del riel.** Los enviados pueden
  pasar la cuota; el ancho se queda en 100 y `aria-valuenow` también.
- **Es un `role="progressbar"`** con `aria-valuenow`, `aria-valuemin` y
  `aria-valuemax`. Sin `aria-label` ni `aria-labelledby` se llama «Progreso»:
  el lector anuncia la cifra pero no de qué, así que conviene darle el nombre
  de lo que la rodea.
- **El anillo mide su trazo con `pathLength="100"`**: el porcentaje es el
  largo del trazo, sin calcular la circunferencia. En cero el trazo no se
  pinta, porque su punta redonda dejaría un punto.
- No trae hoja: son utilidades de Tailwind escritas enteras en el componente
  (`bg-line` el riel, `bg-{tono}` el relleno). Con movimiento reducido no
  anima el cambio.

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
punto. **Un nombre que no existe, o vacío, también cae al punto** (DUI-67): uno
viejo en la base tumbaba la página entera.

El texto va en su propia caja, así que un `truncate` con un `max-w-*` en la
pastilla pone la elipsis. La excepcional (`strong`) lleva un borde
transparente: no se ve, salvo en `forced-colors`, donde el navegador quita los
fondos y sin él quedaba en texto pelado.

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
| `tint` | `?string` | El color de esa luz, cualquier color CSS. Sin él, `--ui-primary-500`. Pasa por `Color::css`: con CSS de más se descarta |
| `level` | `int` | El nivel del título de `title`, de 1 a 6. Por defecto 3: bajo un `<h1>` de página, pon 2 |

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

**El texto contrasta solo** (DUI-67): sobre `color` y sobre el degradado de marca
va con `contrast-color()`, con blanco de respaldo donde no llegue. Antes era
blanco fijo, y un amarillo de marca daba 1.46:1. `image=""` cuenta como sin
imagen, y el retrato carga diferido (`loading="lazy"`), porque en una lista va
uno por fila. La inicial es la primera letra que se ve: una bandera o una «é»
con el acento aparte no se parten.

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

## x-zygma-product-icon

La cara de un producto financiero, al lado de su nombre: lo que el avatar es a
una persona. Sale de la tabla de Instituciones de la app de origen, donde al desplegar
una institución cada producto era solo su nombre en texto plano (DUI-91).

### Lo que dice

Una tarjeta en miniatura, con la proporción de una de verdad:

| `type` | Dibujo | Fondo |
| --- | --- | --- |
| `debit` | La tarjeta, con chip y red | El degradado de `color` |
| `credit` | La misma tarjeta | El degradado de `color` |
| `savings` | La alcancía, sin chip ni red | El degradado de `color` |

Débito y crédito se ven igual: el tipo lo dice su columna, no la tarjeta. `type`
acepta también el enum de la app (un `BackedEnum` con esos valores); otro
valor cae a `debit`. Sin `color`, la tarjeta neutra del panel.

### La red es de la app

La red de pago va en el slot `badge`, abajo a la derecha, en una franja que el
logotipo llena a lo alto con `h-full`. El paquete no trae logotipos ajenos (lo
mismo que `<x-zygma-card>`), así que el de Visa o Mastercard lo pone quien lo
usa:

```blade
<x-zygma-product-icon type="credit" :color="$institucion->brand_color">
    <x-slot:badge><x-app.red :red="$producto->network" class="h-full" /></x-slot:badge>
</x-zygma-product-icon>
```

El slot hereda la tinta de la tarjeta: blanca sobre un color oscuro y oscura
sobre uno claro. Un logotipo de una tinta (el de Visa) en `currentColor` se lee
sobre cualquier institución; uno más ancho que alto puede quedarse en una
parte de la franja (`h-[62%]`).

**El ahorro no lleva chip ni red**, aunque se le pase: no tiene tarjeta. Va en
el color de su institución, porque es suyo, con la alcancía al centro en la
tinta de la tarjeta; la alcancía basta para distinguirlo de sus tarjetas.

### Escala y accesibilidad

`sm` de 40px de ancho (el defecto) y `md` de 56px: de alto, casi lo del avatar
en una fila y en una ficha. Es decorativo (`aria-hidden`): el nombre del
producto va siempre al lado.
