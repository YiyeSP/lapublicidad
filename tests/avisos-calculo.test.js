/**
 * Pruebas del motor JavaScript del cotizador de avisos.
 * Repite los casos 1 a 20 del documento y comprueba que den el mismo total que PHP.
 *
 * Ejecutar: node tests/avisos-calculo.test.js
 */
'use strict';

const path = require('path');
const fs = require('fs');

const raiz = path.resolve(__dirname, '..');
const cfg = JSON.parse(fs.readFileSync(path.join(raiz, 'assets', 'data', 'cotizador-avisos.json'), 'utf8'));
const calc = require(path.join(raiz, 'assets', 'js', 'cotizador-avisos.js'));

function modalidad(id) {
  return cfg.modalidades.find((m) => m.id === id);
}

const baseCaja = {
  estructura_caja: 'marco_tubo_cuadrado',
  caras_caja: 'panaflex_sin_laminar',
  iluminacion_caja: 'tubo_led',
  forma_caja: 'forma_rectangular',
};
const baseLetras = {
  estructura_letras: 'bastidor_letras',
  frontal_letras: 'opal_brillante',
  canto_letras: 'canto_termoformado',
};

function caja(cambios) {
  return Object.assign({ producto: 'cajaluminosa', ancho: 100, alto: 100, cantidad: 1, opciones: Object.assign({}, baseCaja, cambios || {}) });
}
function letras(cambios, campos) {
  return Object.assign({
    producto: 'letras3d',
    ancho: 100,
    alto: 100,
    cantidad: 1,
    cantidad_letras: 4,
    alto_letras_cm: 20,
    opciones: Object.assign({}, baseLetras, cambios || {}),
  }, campos || {});
}

const casos = [
  ['1. Caja 100×100 base', caja(), 390000],
  ['2. Caja 100×100 + doble cara', caja({ doble_cara: true }), 450000],
  ['3. Caja 100×100 + panaflex laminado', caja({ caras_caja: 'panaflex_laminado' }), 420000],
  ['4. Caja 100×100 + banner sin laminar', caja({ caras_caja: 'banner_sin_laminar' }), 380000],
  ['5. Letras 4 × 20 cm base', letras(), 500000],
  ['6. Letras + caja acrílica', letras({ estructura_letras: 'caja_acrilica_letras' }), 700000],
  ['7. Letras + alucobond', letras({ estructura_letras: 'alucobond_letras' }), 700000],
  ['8. Letras + doble cara', letras({ doble_cara: true }), 850000],
  ['10. Caja con caja metálica pendiente', caja({ estructura_caja: 'caja_metalica' }), null],
  ['11. Caja 50×50 (mínimo 0,5 m²)', Object.assign(caja(), { ancho: 50, alto: 50 }), 195000],
  ['11b. Caja 50×50 + laminado', Object.assign(caja({ caras_caja: 'panaflex_laminado' }), { ancho: 50, alto: 50 }), 210000],
  ['12. Caja 200×100 base', Object.assign(caja(), { ancho: 200, alto: 100 }), 780000],
  ['13. Caja 100×100 + banner laminado', caja({ caras_caja: 'banner_laminado' }), 410000],
  ['14. Caja + panaflex laminado + doble cara', caja({ caras_caja: 'panaflex_laminado', doble_cara: true }), 510000],
  ['15. Letras + caja acrílica + doble cara', letras({ estructura_letras: 'caja_acrilica_letras', doble_cara: true }), 1190000],
  ['16. Letras 4 × 30 cm (pendiente)', letras({}, { alto_letras_cm: 30 }), null],
  ['17. Caja + diseño gráfico', Object.assign(caja(), { diseno: true }), 390000],
  ['18. Caja + instalación', caja(), 390000],
  ['19. Caja 100×100 ×2', Object.assign(caja(), { cantidad: 2 }), 780000],
  ['20. Letras + sin base (pendiente)', letras({ estructura_letras: 'sin_base_letras' }), null],
];

let ok = 0;
let fail = 0;

function revisar(nombre, condicion, detalle) {
  if (condicion) {
    ok++;
    console.log('OK   ' + nombre);
  } else {
    fail++;
    console.log('FAIL ' + nombre + (detalle ? ' -> ' + detalle : ''));
  }
}

for (const [nombre, entrada, esperado] of casos) {
  const mod = modalidad(entrada.producto);
  const r = calc.calcular(entrada, cfg, mod);
  if (esperado === null) {
    revisar(nombre + ' = pendiente', r.ok && r.requiere_cotizacion && r.total === null, JSON.stringify({ total: r.total, pendiente: r.requiere_cotizacion }));
  } else {
    revisar(nombre + ' = $' + esperado, r.ok && !r.requiere_cotizacion && r.total === esperado, JSON.stringify({ total: r.total, pendiente: r.requiere_cotizacion }));
  }
}

/* Avisos informativos de diseño e instalación. */
const rConDiseno = calc.calcular(Object.assign(caja(), { diseno: true }), cfg, modalidad('cajaluminosa'));
revisar('Aviso de diseño presente', rConDiseno.avisos.some((a) => a.indexOf('Diseño gráfico') !== -1), JSON.stringify(rConDiseno.avisos));
const rSinDiseno = calc.calcular(caja(), cfg, modalidad('cajaluminosa'));
revisar('Sin diseño no aparece el aviso', !rSinDiseno.avisos.some((a) => a.indexOf('Diseño gráfico') !== -1), JSON.stringify(rSinDiseno.avisos));
revisar('Aviso de instalación siempre presente', rSinDiseno.avisos.some((a) => a.toLowerCase().indexOf('instalación') !== -1), JSON.stringify(rSinDiseno.avisos));

/* Desglose coherente. */
revisar('Caso 1 con una línea de base', rSinDiseno.lineas.length === 1 && rSinDiseno.lineas[0].concepto === 'Base caja de luz');
revisar('Subtotal coincide con la suma de líneas', rSinDiseno.subtotal === rSinDiseno.lineas.reduce((s, l) => s + l.valor, 0));
const rPend = calc.calcular(letras({ estructura_letras: 'sin_base_letras' }), cfg, modalidad('letras3d'));
revisar('Pendiente informa motivo', rPend.motivos_pendiente.length > 0, JSON.stringify(rPend.motivos_pendiente));

/* Mínimo facturable aplicado solo a cajas de menos de 0,5 m². */
revisar('Caso 11 aplica mínimo 0,5 m²', rSinDiseno.requiere_cotizacion === false);
const r50 = calc.calcular(Object.assign(caja(), { ancho: 50, alto: 50 }), cfg, modalidad('cajaluminosa'));
revisar('Caso 11 marca mínimo aplicado', r50.minimo_aplicado === true && r50.area_facturable === 0.5);

/* Letras 3D no exigen ancho/alto del aviso: se cobran por letra. */
const rLetrasSinMedidas = calc.calcular({ producto: 'letras3d', cantidad: 1, cantidad_letras: 4, alto_letras_cm: 20, opciones: Object.assign({}, baseLetras) }, cfg, modalidad('letras3d'));
revisar('Letras 3D sin ancho/alto del aviso', rLetrasSinMedidas.ok && rLetrasSinMedidas.total === 500000 && rLetrasSinMedidas.medidas === '' && rLetrasSinMedidas.area === 0, JSON.stringify({ ok: rLetrasSinMedidas.ok, total: rLetrasSinMedidas.total, medidas: rLetrasSinMedidas.medidas, area: rLetrasSinMedidas.area }));

console.log('\nResultado: ' + ok + ' OK, ' + fail + ' FAIL');
process.exit(fail ? 1 : 0);
