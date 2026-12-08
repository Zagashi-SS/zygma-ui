/*
 * La lógica de las listas (select y pliegue), comprobada fuera del navegador.
 *
 * Como `money.check.mjs`: `node tests/js/listas.check.mjs`, sin corredor. Cada
 * archivo es un IIFE que registra su componente en Alpine; se le presta un
 * Alpine que solo guarda las fábricas y se llaman los métodos sobre el objeto
 * que devuelven. Lo que se vigila aquí es comportamiento que el marcado no
 * delata: qué vacío escribe limpiar, cuándo se corta Escape y cómo se casa un
 * valor con su opción.
 */
import { readFileSync } from 'node:fs';
import { strict as assert } from 'node:assert';

const fabricas = {};
const documento = { activeElement: null, addEventListener() {} };
const ventana = { Alpine: { data: (nombre, fabrica) => { fabricas[nombre] = fabrica; } } };

for (const archivo of ['zygma-select.js', 'zygma-fold.js']) {
    new Function('window', 'document', readFileSync(new URL(`../../resources/js/${archivo}`, import.meta.url), 'utf8'))(
        ventana,
        documento,
    );
}

/** Una instancia como la que arma Alpine, sin DOM: `$refs` vacío. */
const crear = (nombre, opciones = {}) => Object.assign(fabricas[nombre](opciones), { $refs: {} });

let hechas = 0;
const es = (real, esperado, nota) => { assert.deepEqual(real, esperado, nota); hechas++; };

// ── Limpiar devuelve el mismo vacío con el que llegó ────────────────────────
// Un filtro nace en `''`, y a `public string $estado` Livewire no le puede
// asignar `null`: la petición muere.
{
    const select = crear('zygmaSelect');
    select.model = 'activo';
    select.clear();
    es(select.model, '', 'select: limpiar una cadena deja cadena vacía');

    const deEntero = crear('zygmaSelect');
    deEntero.model = 5;
    deEntero.clear();
    es(deEntero.model, null, 'select: limpiar lo que no es cadena deja null');

    const varios = crear('zygmaSelect', { multiple: true });
    varios.model = ['a', 'b'];
    varios.clear();
    es(varios.model, [], 'select: limpiar uno múltiple deja la lista vacía');
}

// ── Escape: el pliegue solo se lo queda abierto ─────────────────────────────
// Cerrado lo deja pasar, para que lo oiga quien lo contiene: un diálogo, un
// slide o el inspector se cierran con Escape desde `window`.
{
    const evento = () => ({ cortado: false, stopPropagation() { this.cortado = true; } });

    const cerrado = crear('zygmaFold', { options: [] });
    const deCerrado = evento();
    cerrado.escape(deCerrado);
    es(deCerrado.cortado, false, 'fold: cerrado no corta Escape');

    const abierto = crear('zygmaFold', { options: [] });
    abierto.open = true;
    const deAbierto = evento();
    abierto.escape(deAbierto);
    es([deAbierto.cortado, abierto.open], [true, false], 'fold: abierto corta Escape y se cierra');
}

// ── Un valor entero casa con su opción ──────────────────────────────────────
// El PHP normaliza el catálogo a cadenas, y users y roles siguen en enteros:
// `public ?int $userId = 5` tiene que marcar la fila «5» y nombrarla.
{
    const options = [{ value: '5', label: 'Ana' }, { value: '7', label: 'Luis' }];

    const uno = crear('zygmaFold', { options, placeholder: 'Todas' });
    uno.model = 5;
    es([uno.isChosen('5'), uno.summary], [true, 'Ana'], 'fold: el entero 5 es la opción «5»');

    const varios = crear('zygmaFold', { options, multiple: true });
    varios.model = [5];
    varios.choose(0);
    es(varios.model, [], 'fold: elegir otra vez la «5» quita el entero 5');
}

console.log(`✓ ${hechas} comprobaciones de las listas`);
