/**
 * Pruebas de la configuración del cotizador de avisos y letras 3D.
 * Revisa que el JSON inicial sea coherente y que conserve las decisiones aprobadas.
 *
 * Ejecutar: node tests/avisos.test.js
 */
'use strict';

const fs = require('fs');
const path = require('path');

const raiz = path.resolve(__dirname, '..');
const archivo = path.join(raiz, 'assets', 'data', 'cotizador-avisos.json');
const cfg = JSON.parse(fs.readFileSync(archivo, 'utf8'));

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

/* ---------- Cabecera ---------- */
revisar('version = 1', cfg.version === 1, String(cfg.version));
revisar('esquema correcto', cfg.esquema === 'lp-cotizador-avisos', cfg.esquema);
revisar('moneda COP', cfg.moneda === 'COP', cfg.moneda);
revisar('aviso obligatorio exacto', cfg.textos && cfg.textos.aviso === 'Estos precios son de referencia: pueden variar y necesitan verificación por parte de un asesor antes de producir.');
revisar('mínimo facturable = 0,5 m²', Number(cfg.modalidades[0].base.minimo_facturable_m2) === 0.5);

/* ---------- Modalidades ---------- */
const mods = new Map((cfg.modalidades || []).map((m) => [m.id, m]));
const modos = new Set(['incluido', 'por_m2', 'fijo', 'porcentaje', 'por_letra', 'multiplicador', 'pendiente']);
const motores = new Set(['existente', 'cajas_luz', 'letras_3d']);
const selecciones = new Set(['unica', 'interruptor', 'campos']);
const productos = ['cajaluminosa', 'pendon', 'pasacalle', 'letras3d', 'vinilo', 'neon', 'stickers', 'marco_metalico', 'valla_lona', 'valla_lamina'];

revisar('10 modalidades', (cfg.modalidades || []).length === 10, String((cfg.modalidades || []).length));
revisar('ids de modalidad únicos', mods.size === (cfg.modalidades || []).length);
revisar('todos los productos existen', productos.every((id) => mods.has(id)), productos.filter((id) => !mods.has(id)).join(', '));

const ordenes = (cfg.modalidades || []).map((m) => m.orden).sort((a, b) => a - b);
revisar('orden consecutivo 1..10', ordenes.every((n, i) => n === i + 1), ordenes.join(','));
revisar('primer producto = cajas de luz', cfg.modalidades[0].id === 'cajaluminosa');
revisar('letras en cuarto lugar', cfg.modalidades[3].id === 'letras3d');
revisar('vinilo en quinto lugar', cfg.modalidades[4].id === 'vinilo');

for (const m of cfg.modalidades) {
  revisar('modalidad ' + m.id + ' con etiqueta', typeof m.etiqueta === 'string' && m.etiqueta.length > 0);
  revisar('modalidad ' + m.id + ' con motor válido', motores.has(m.motor), m.motor);
  if (m.motor === 'cajas_luz' || m.motor === 'letras_3d') {
    revisar('modalidad ' + m.id + ' con límites válidos', Array.isArray(m.limites_cm) && m.limites_cm.length === 2 && m.limites_cm[0] > 0 && m.limites_cm[1] > m.limites_cm[0]);
  }
}

/* ---------- Grupos ---------- */
const grupos = new Map((cfg.grupos || []).map((g) => [g.id, g]));
revisar('ids de grupo únicos', grupos.size === (cfg.grupos || []).length);
for (const g of cfg.grupos) {
  revisar('grupo ' + g.id + ' con modalidades existentes', g.modalidades.every((id) => mods.has(id)));
  revisar('grupo ' + g.id + ' con selección válida', selecciones.has(g.seleccion), g.seleccion);
  revisar('grupo ' + g.id + ' con etiqueta', typeof g.etiqueta === 'string' && g.etiqueta.length > 0);
}

/* ---------- Opciones ---------- */
const opciones = new Map((cfg.opciones || []).map((o) => [o.id, o]));
revisar('ids de opción únicos', opciones.size === (cfg.opciones || []).length);
revisar('28 opciones', (cfg.opciones || []).length === 28, String((cfg.opciones || []).length));

for (const o of cfg.opciones) {
  revisar('opción ' + o.id + ' con grupo existente', grupos.has(o.grupo), o.grupo);
  revisar('opción ' + o.id + ' con modo válido', modos.has(o.modo_cobro), o.modo_cobro);
  revisar('opción ' + o.id + ' con aplica_a', Array.isArray(o.aplica_a) && o.aplica_a.length > 0);
  revisar('opción ' + o.id + ' coherente con el grupo', o.aplica_a.every((id) => mods.has(id) && grupos.get(o.grupo).modalidades.includes(id)));
  if (o.modo_cobro === 'pendiente') {
    revisar('opción pendiente ' + o.id + ' tiene valor null', o.valor === null, String(o.valor));
  } else {
    revisar('opción ' + o.id + ' tiene valor numérico', typeof o.valor === 'number' && Number.isFinite(o.valor), String(o.valor));
  }
  if (o.visible_si) {
    const c = o.visible_si;
    const existe = c.campo === 'modalidad' ? c.en.every((id) => mods.has(id)) : grupos.has(c.campo) || opciones.has(c.campo);
    revisar('condición visible_si de ' + o.id + ' coherente', existe);
  }
  if (o.pendiente_si) {
    const c = o.pendiente_si;
    const existe = c.campo === 'modalidad' ? c.en.every((id) => mods.has(id)) : grupos.has(c.campo) || opciones.has(c.campo);
    revisar('condición pendiente_si de ' + o.id + ' coherente', existe);
  }
}

/* ---------- Defaults y multiplicadores ---------- */
for (const g of cfg.grupos.filter((g) => g.seleccion === 'unica')) {
  for (const mid of g.modalidades) {
    const delGrupo = cfg.opciones.filter((o) => o.grupo === g.id && o.aplica_a.includes(mid));
    const defectos = delGrupo.filter((o) => o.por_defecto === true);
    const incluido = delGrupo.some((o) => o.modo_cobro === 'incluido');
    revisar('grupo ' + g.id + '/' + mid + ' con opciones', delGrupo.length > 0);
    revisar('grupo ' + g.id + '/' + mid + ' con un solo por_defecto', defectos.length <= 1, String(defectos.length));
    revisar('grupo ' + g.id + '/' + mid + ' con default o incluido', defectos.length === 1 || incluido);
  }
}
for (const m of cfg.modalidades) {
  const mult = cfg.opciones.filter((o) => o.modo_cobro === 'multiplicador' && o.aplica_a.includes(m.id));
  revisar('modalidad ' + m.id + ' con máximo un multiplicador', mult.length <= 1, String(mult.length));
}

/* ---------- Letras 3D ---------- */
const letras = mods.get('letras3d');
const escalones = letras.base.escalones;
revisar('letras con escalones', Array.isArray(escalones) && escalones.length > 0);
revisar('escalones ascendentes', escalones.every((e, i) => i === 0 || e.hasta_cm > escalones[i - 1].hasta_cm));
const de20 = escalones.find((e) => e.hasta_cm === 20);
revisar('escalón de 20 cm definido en $125.000', de20 && de20.valor === 125000 && de20.estado === 'definido');
revisar('los demás escalones pendientes', escalones.filter((e) => e.hasta_cm !== 20).every((e) => e.valor === null && e.estado === 'pendiente'));
revisar('letras con campo cantidad', letras.campos.some((c) => c.id === 'cantidad_letras'));
revisar('letras con campo alto', letras.campos.some((c) => c.id === 'alto_letras_cm'));

console.log('\nResultado: ' + ok + ' OK, ' + fail + ' FAIL');
process.exit(fail ? 1 : 0);
