/*
 * La conversión de dinero, comprobada fuera del navegador.
 *
 * El paquete no tiene corredor de pruebas de JavaScript y no lo va a tener por
 * esto: `node tests/js/money.check.mjs` basta, y va en el CI al lado de
 * PHPUnit. Lo que vigila es lo único que no se puede perder aquí — que ni una
 * conversión pase por un flotante.
 */
import { readFileSync } from 'node:fs';
import { strict as assert } from 'node:assert';

// El archivo es un IIFE de navegador: se le presta un `window` y se queda con
// las dos funciones que expone.
const ventana = { addEventListener() {} };
new Function('window', 'document', readFileSync(new URL('../../resources/js/zygma-input.js', import.meta.url), 'utf8'))(
    ventana,
    { addEventListener() {} },
);
const { aCentavos, aTexto } = ventana.zygmaMoney;

let hechas = 0;
const es = (real, esperado, nota) => { assert.deepEqual(real, esperado, `${nota}: ${real} ≠ ${esperado}`); hechas++; };

// ── Texto → centavos ────────────────────────────────────────────────────────
es(aCentavos('1250.50'), 125050, 'decimales completos');
es(aCentavos('1,250.50'), 125050, 'con separadores');
es(aCentavos('1250.5'), 125050, 'un decimal se rellena por la derecha');
es(aCentavos('1250'), 125000, 'sin decimales');
es(aCentavos('.5'), 50, 'sin parte entera');
es(aCentavos('0.01'), 1, 'un centavo');
es(aCentavos('-42.75'), -4275, 'negativo');
es(aCentavos(''), 0, 'vacío');
es(aCentavos('-'), 0, 'solo el signo');
es(aCentavos('1250.999'), 125099, 'los decimales de más se recortan, no se redondean');
es(aCentavos('$ 1,250.50 MXN'), 125050, 'con adornos alrededor');
// Con cero decimales la moneda no tiene subunidad: el `.50` sobra.
es(aCentavos('1250.50', 0), 1250, 'una moneda sin decimales descarta la fracción');

// ── Centavos → texto ────────────────────────────────────────────────────────
es(aTexto(125050), '1,250.50', 'da la vuelta');
es(aTexto(1), '0.01', 'un centavo se rellena por la izquierda');
es(aTexto(0), '0.00', 'cero');
es(aTexto(-4275), '-42.75', 'negativo');
es(aTexto(100000000), '1,000,000.00', 'un millón');
es(aTexto(125050, 0), '125,050', 'sin decimales');

// ── La trampa: nada de flotantes ────────────────────────────────────────────
// `parseFloat('1250.50') * 100` da 125049.99999999999. Estas cifras son las
// que delatan esa implementación, y por eso están aquí.
for (const [texto, esperado] of [
    ['1250.50', 125050],
    ['16.08', 1608],
    ['70.17', 7017],
    ['1.13', 113],
    ['865.23', 86523],
    ['4000.51', 400051],
]) {
    es(aCentavos(texto), esperado, `sin flotante: ${texto}`);
    es(Number.isSafeInteger(aCentavos(texto)), true, `entero seguro: ${texto}`);
}

// Ida y vuelta sobre un barrido: lo que entra tiene que salir igual.
for (let c = 0; c <= 200000; c += 7) {
    es(aCentavos(aTexto(c)), c, `ida y vuelta de ${c}`);
}

console.log(`✓ ${hechas} comprobaciones de la conversión de dinero`);
