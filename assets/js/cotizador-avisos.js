/* =====================================================================
   LA PUBLICIDAD — Motor de cálculo del cotizador de avisos.
   Repite en JavaScript, paso por paso, el mismo cálculo de
   lp_calcular_avanzado() en inc/avisos.php. El servidor sigue siendo
   la fuente de verdad: este archivo solo muestra el precio en vivo.
   ===================================================================== */
(function (root, factory) {
  'use strict';
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.LPAvisosCalc = factory();
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  function esAvanzado(motor) {
    return motor === 'cajas_luz' || motor === 'letras_3d';
  }

  function modalidad(cfg, id) {
    var lista = (cfg && cfg.modalidades) || [];
    for (var i = 0; i < lista.length; i++) {
      if (lista[i] && lista[i].id === id) { return lista[i]; }
    }
    return null;
  }

  function gruposDe(cfg, id) {
    var salida = [];
    var lista = (cfg && cfg.grupos) || [];
    for (var i = 0; i < lista.length; i++) {
      var g = lista[i];
      if (g && Array.isArray(g.modalidades) && g.modalidades.indexOf(id) !== -1) {
        salida.push(g);
      }
    }
    salida.sort(function (a, b) { return Number(a.orden) - Number(b.orden); });
    return salida;
  }

  function opcionesDe(cfg, grupo, modalidadId) {
    var salida = [];
    var lista = (cfg && cfg.opciones) || [];
    for (var i = 0; i < lista.length; i++) {
      var o = lista[i];
      if (o && o.grupo === grupo && Array.isArray(o.aplica_a) && o.aplica_a.indexOf(modalidadId) !== -1) {
        salida.push(o);
      }
    }
    return salida;
  }

  function opcion(cfg, id) {
    var lista = (cfg && cfg.opciones) || [];
    for (var i = 0; i < lista.length; i++) {
      if (lista[i] && lista[i].id === id) { return lista[i]; }
    }
    return null;
  }

  function opcionDefault(cfg, grupo, modalidadId) {
    var opciones = opcionesDe(cfg, grupo, modalidadId);
    var i;
    for (i = 0; i < opciones.length; i++) {
      if (opciones[i].por_defecto) { return opciones[i].id; }
    }
    for (i = 0; i < opciones.length; i++) {
      if (opciones[i].modo_cobro === 'incluido') { return opciones[i].id; }
    }
    return '';
  }

  function seleccion(inp, grupo) {
    if (inp && inp.opciones && typeof inp.opciones === 'object' && Object.prototype.hasOwnProperty.call(inp.opciones, grupo)) {
      return inp.opciones[grupo];
    }
    if (inp && Object.prototype.hasOwnProperty.call(inp, grupo)) {
      return inp[grupo];
    }
    return null;
  }

  function dobleCara(inp) {
    var valor = seleccion(inp, 'doble_cara');
    if (typeof valor === 'boolean') { return valor; }
    if (typeof valor === 'string' && valor !== '' && valor !== '0' && valor !== 'false') { return true; }
    if (typeof valor === 'number') { return !!valor; }
    return !!(inp && inp.doble_cara);
  }

  function opcionPendiente(op, selecciones, doble) {
    if (!op) { return false; }
    if (op.modo_cobro === 'pendiente') { return true; }
    var cond = op.pendiente_si;
    if (!cond || typeof cond !== 'object' || !cond.campo || !Array.isArray(cond.en) || !cond.en.length) {
      return false;
    }
    var valor;
    if (cond.campo === 'doble_cara') {
      valor = doble ? '1' : '0';
    } else if (Object.prototype.hasOwnProperty.call(selecciones, cond.campo)) {
      valor = selecciones[cond.campo];
    } else {
      valor = null;
    }
    if (typeof valor === 'boolean') { valor = valor ? '1' : '0'; }
    for (var i = 0; i < cond.en.length; i++) {
      if (String(cond.en[i]) === String(valor)) { return true; }
    }
    return false;
  }

  function linea(concepto, modo, cantidad, unitario) {
    return {
      concepto: concepto,
      modo_cobro: modo,
      cantidad: cantidad,
      valor_unitario: unitario,
      valor: Math.round(unitario * cantidad),
    };
  }

  function valorOpcion(op, areaFacturable, doble, cantidadLetras, base) {
    var modo = op.modo_cobro || 'incluido';
    var valor = Number(op.valor) || 0;
    if (modo === 'por_m2') {
      var caras = (op.por_cara && doble) ? 2 : 1;
      return valor * areaFacturable * caras;
    }
    if (modo === 'fijo') { return valor; }
    if (modo === 'por_letra') { return valor * Math.max(1, parseInt(cantidadLetras, 10) || 0); }
    if (modo === 'porcentaje') { return base * valor / 100; }
    return 0;
  }

  function texto(cfg, clave, defecto) {
    var t = (cfg && cfg.textos) || {};
    if (typeof t[clave] === 'string' && t[clave].trim() !== '') { return t[clave]; }
    return defecto;
  }

  /**
   * Cálculo de cajas de luz y letras 3D.
   * @param {object} inp Entrada: producto, ancho, alto, cantidad, diseno, opciones, doble_cara, cantidad_letras, alto_letras_cm.
   * @param {object} cfg Configuración completa (assets/data/cotizador-avisos.json).
   * @param {object} mod Modalidad de la configuración.
   * @returns {object}
   */
  function calcular(inp, cfg, mod) {
    inp = inp || {};
    if (!mod) { return { ok: false, error: 'Producto no válido.' }; }

    var key = mod.id;
    var motor = mod.motor;
    var cant = parseInt(inp.cantidad, 10);
    if (!isFinite(cant)) { cant = 1; }
    cant = Math.max(1, Math.min(1000, cant));
    var ancho = parseFloat(inp.ancho);
    var alto = parseFloat(inp.alto);
    var lim = mod.limites_cm || [1, 10000];
    var lmin = Number(lim[0]);
    var lmax = Number(lim[1]);
    var esLetras = motor === 'letras_3d';

    /* Las letras 3D se cobran por letra: no usan ancho ni alto del aviso. */
    if (!esLetras) {
      if (!(ancho > 0) || !(alto > 0)) {
        return { ok: false, error: 'Ingresa el ancho y el alto.' };
      }
      if (ancho < lmin || ancho > lmax || alto < lmin || alto > lmax) {
        return { ok: false, error: 'Cada lado debe medir entre ' + lmin + ' y ' + lmax + ' cm.' };
      }
    }

    var area = esLetras ? 0 : (ancho * alto) / 10000;
    var doble = dobleCara(inp);
    var grupos = gruposDe(cfg, key);
    var selecciones = {};
    var pendiente = false;
    var motivos = [];
    var lineas = [];
    var baseLinea = 0;
    var factor = 1;
    var nletras = 4;
    var altoLetra = 20;
    var areaFact = area;
    var i;
    var j;

    if (motor === 'cajas_luz') {
      var minimo = (mod.base && mod.base.minimo_facturable_m2 != null) ? Number(mod.base.minimo_facturable_m2) : 0.5;
      areaFact = Math.max(area, minimo);
      var tarifa = Number(mod.base && mod.base.valor) || 0;
      baseLinea = tarifa * areaFact;
      lineas.push(linea('Base caja de luz', 'por_m2', areaFact, tarifa));
    }

    if (motor === 'letras_3d') {
      var campos = {};
      if (Array.isArray(mod.campos)) {
        for (i = 0; i < mod.campos.length; i++) {
          if (mod.campos[i] && mod.campos[i].id) { campos[mod.campos[i].id] = mod.campos[i]; }
        }
      }
      nletras = parseInt(inp.cantidad_letras, 10);
      if (!isFinite(nletras)) { nletras = 4; }
      if (campos.cantidad_letras) {
        nletras = Math.max(parseInt(campos.cantidad_letras.min, 10), Math.min(parseInt(campos.cantidad_letras.max, 10), nletras));
      }
      altoLetra = parseFloat(inp.alto_letras_cm);
      if (!isFinite(altoLetra)) { altoLetra = 20; }
      if (campos.alto_letras_cm) {
        altoLetra = Math.max(Number(campos.alto_letras_cm.min), Math.min(Number(campos.alto_letras_cm.max), altoLetra));
      }

      var escalon = null;
      var escalones = (mod.base && mod.base.escalones) || [];
      for (i = 0; i < escalones.length; i++) {
        if (altoLetra <= Number(escalones[i].hasta_cm)) { escalon = escalones[i]; break; }
      }
      if (!escalon || escalon.estado !== 'definido' || escalon.valor == null) {
        pendiente = true;
        motivos.push('Alto de letra de ' + altoLetra + ' cm (precio por definir)');
      } else {
        baseLinea = Number(escalon.valor) * nletras;
        lineas.push(linea(
          'Base letras 3D (' + nletras + ' letras de ' + Number(escalon.hasta_cm) + ' cm)',
          'por_letra',
          nletras,
          Number(escalon.valor)
        ));
      }
    }

    /* Opciones aditivas y multiplicadores. */
    var aditivas = [];
    for (i = 0; i < grupos.length; i++) {
      var g = grupos[i];
      var gid = g.id;
      var sel = g.seleccion;

      if (sel === 'campos') { continue; }

      if (sel === 'interruptor') {
        if (gid !== 'doble_cara' || !doble) { continue; }
        var opcionesInt = opcionesDe(cfg, gid, key);
        var opInt = opcionesInt.length ? opcionesInt[0] : null;
        if (!opInt) { continue; }
        selecciones[gid] = opInt.id;
        if (opcionPendiente(opInt, selecciones, doble)) {
          pendiente = true;
          motivos.push(opInt.etiqueta);
          continue;
        }
        var modoInt = opInt.modo_cobro || '';
        if (modoInt === 'multiplicador') { factor *= Number(opInt.valor); continue; }
        if (modoInt === 'incluido') { continue; }
        var valorInt = valorOpcion(opInt, areaFact, doble, nletras, baseLinea);
        if (modoInt === 'por_m2') {
          var carasInt = (opInt.por_cara && doble) ? 2 : 1;
          aditivas.push({ opcion: opInt, cantidad: areaFact * carasInt, unitario: Number(opInt.valor) });
        } else if (modoInt === 'por_letra') {
          aditivas.push({ opcion: opInt, cantidad: nletras, unitario: Number(opInt.valor) });
        } else {
          aditivas.push({ opcion: opInt, cantidad: 1, unitario: valorInt });
        }
        continue;
      }

      var elegida = seleccion(inp, gid);
      if (typeof elegida !== 'string' || elegida === '') {
        elegida = opcionDefault(cfg, gid, key);
      }
      var op = opcion(cfg, elegida);
      if (!op || gid !== op.grupo || !Array.isArray(op.aplica_a) || op.aplica_a.indexOf(key) === -1) {
        elegida = opcionDefault(cfg, gid, key);
        op = opcion(cfg, elegida);
      }
      if (!op) { continue; }
      selecciones[gid] = op.id;

      if (opcionPendiente(op, selecciones, doble)) {
        pendiente = true;
        motivos.push(op.etiqueta);
        continue;
      }
      var modo = op.modo_cobro || 'incluido';
      if (modo === 'multiplicador') { factor *= Number(op.valor); continue; }
      if (modo === 'incluido') { continue; }
      var valor = valorOpcion(op, areaFact, doble, nletras, baseLinea);
      if (modo === 'por_m2') {
        var caras = (op.por_cara && doble) ? 2 : 1;
        aditivas.push({ opcion: op, cantidad: areaFact * caras, unitario: Number(op.valor) });
      } else if (modo === 'por_letra') {
        aditivas.push({ opcion: op, cantidad: nletras, unitario: Number(op.valor) });
      } else {
        aditivas.push({ opcion: op, cantidad: 1, unitario: valor });
      }
    }

    var prioridad = { fijo: 1, por_m2: 2, por_letra: 3, porcentaje: 4 };
    aditivas.sort(function (a, b) {
      var pa = prioridad[a.opcion.modo_cobro] || 9;
      var pb = prioridad[b.opcion.modo_cobro] || 9;
      return pa - pb;
    });
    for (i = 0; i < aditivas.length; i++) {
      var a = aditivas[i];
      lineas.push(linea(a.opcion.etiqueta, a.opcion.modo_cobro, a.cantidad, a.unitario));
    }

    var avisos = [];
    var diseno = inp.diseno === true || inp.diseno === 1 || inp.diseno === '1';
    if (diseno) {
      lineas.push({
        id: 'diseno',
        concepto: 'Diseño gráfico',
        cantidad: 1,
        unitario: 50000,
        valor: 50000
      });
    }
    avisos.push(texto(cfg, 'instalacion', 'La instalación se cotiza aparte.'));

    var subtotal = 0;
    for (i = 0; i < lineas.length; i++) { subtotal += Number(lineas[i].valor); }

    var total = null;
    if (!pendiente) {
      total = Math.round(subtotal * factor * cant);
    }

    var unicos = [];
    for (i = 0; i < motivos.length; i++) {
      if (unicos.indexOf(motivos[i]) === -1) { unicos.push(motivos[i]); }
    }

    return {
      ok: true,
      avanzado: true,
      motor: motor,
      producto: mod.etiqueta,
      medidas: esLetras ? '' : ancho + ' × ' + alto + ' cm',
      material: '',
      diseno: diseno,
      area: area,
      area_facturable: areaFact,
      cantidad: cant,
      impresion: Math.round(baseLinea),
      minimo_aplicado: motor === 'cajas_luz' && area < areaFact,
      pct_vol: 0,
      desc_vol: 0,
      acabados: Math.round(subtotal - baseLinea),
      acabados_det: [],
      lineas: lineas,
      subtotal: Math.round(subtotal),
      multiplicador: factor,
      opciones: selecciones,
      doble_cara: doble,
      cantidad_letras: nletras,
      alto_letras_cm: altoLetra,
      total: total,
      requiere_cotizacion: pendiente,
      motivos_pendiente: unicos,
      avisos: avisos,
    };
  }

  return {
    esAvanzado: esAvanzado,
    modalidad: modalidad,
    gruposDe: gruposDe,
    opcionesDe: opcionesDe,
    opcion: opcion,
    opcionDefault: opcionDefault,
    calcular: calcular,
  };
});
