<?php
/**
 * Configuración versionada del cotizador de avisos luminosos y letras 3D.
 *
 * La configuración vive en assets/data/cotizador-avisos.json (valores iniciales) y se puede
 * editar desde LA PUBLICIDAD → Precios. Antes de guardar se valida con
 * lp_validar_cotizador_avisos(); si algo falla, no se guarda nada.
 *
 * Los productos que ya existían siguen usando lp_precios. Esta configuración solo agrega
 * el orden del desplegable, los grupos, las opciones y los textos de las modalidades nuevas.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Versión del esquema que entiende este código. */
function lp_cotizador_avisos_version() {
	return 1;
}

/** Ruta del JSON con los valores iniciales. */
function lp_cotizador_avisos_file() {
	return LP_DIR . '/assets/data/cotizador-avisos.json';
}

/** Configuración inicial, leída del JSON del tema. */
function lp_default_cotizador_avisos() {
	static $defaults = null;
	if ( null !== $defaults ) {
		return $defaults;
	}
	$defaults = array();
	$file     = lp_cotizador_avisos_file();
	if ( is_readable( $file ) ) {
		$data = json_decode( file_get_contents( $file ), true );
		if ( is_array( $data ) ) {
			$defaults = $data;
		}
	}
	return $defaults;
}

/**
 * Configuración activa. Si la guardada no es válida, devuelve la inicial.
 * Así una edición mala nunca rompe el cotizador.
 */
function lp_get_cotizador_avisos() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$saved = get_option( 'lp_cotizador_avisos' );
	if ( is_array( $saved ) && empty( lp_validar_cotizador_avisos( $saved ) ) ) {
		$cache = $saved;
		return $cache;
	}
	$cache = lp_default_cotizador_avisos();
	return $cache;
}

/** Texto editable de la configuración, con respaldo. */
function lp_cotizador_avisos_texto( $clave, $defecto = '' ) {
	$cfg = lp_get_cotizador_avisos();
	if ( isset( $cfg['textos'][ $clave ] ) && '' !== trim( (string) $cfg['textos'][ $clave ] ) ) {
		return $cfg['textos'][ $clave ];
	}
	return $defecto;
}

/** Aviso obligatorio que debe verse junto al total, en el resumen, el PDF y WhatsApp. */
function lp_cotizador_avisos_aviso() {
	return lp_cotizador_avisos_texto(
		'aviso',
		'Estos precios son de referencia: pueden variar y necesitan verificación por parte de un asesor antes de producir.'
	);
}

/* =====================================================================
 * Motor de cálculo de las modalidades nuevas (cajas de luz y letras 3D)
 * ===================================================================== */

/** Modalidad de la configuración por su id. */
function lp_aviso_modalidad( $cfg, $id ) {
	if ( empty( $cfg['modalidades'] ) || ! is_array( $cfg['modalidades'] ) ) {
		return null;
	}
	foreach ( $cfg['modalidades'] as $m ) {
		if ( is_array( $m ) && isset( $m['id'] ) && $id === $m['id'] ) {
			return $m;
		}
	}
	return null;
}

/** Grupos de una modalidad, ordenados por "orden". */
function lp_aviso_grupos_de( $cfg, $id ) {
	$salida = array();
	if ( empty( $cfg['grupos'] ) || ! is_array( $cfg['grupos'] ) ) {
		return $salida;
	}
	foreach ( $cfg['grupos'] as $g ) {
		if ( is_array( $g ) && ! empty( $g['modalidades'] ) && in_array( $id, $g['modalidades'], true ) ) {
			$salida[] = $g;
		}
	}
	usort(
		$salida,
		function ( $a, $b ) {
			return (int) $a['orden'] - (int) $b['orden'];
		}
	);
	return $salida;
}

/** Opciones de un grupo que aplican a una modalidad. */
function lp_aviso_opciones_de( $cfg, $grupo, $modalidad ) {
	$salida = array();
	if ( empty( $cfg['opciones'] ) || ! is_array( $cfg['opciones'] ) ) {
		return $salida;
	}
	foreach ( $cfg['opciones'] as $o ) {
		if ( is_array( $o ) && isset( $o['grupo'] ) && $grupo === $o['grupo'] && ! empty( $o['aplica_a'] ) && in_array( $modalidad, $o['aplica_a'], true ) ) {
			$salida[] = $o;
		}
	}
	return $salida;
}

/** Opción por id. */
function lp_aviso_opcion( $cfg, $id ) {
	if ( empty( $cfg['opciones'] ) || ! is_array( $cfg['opciones'] ) ) {
		return null;
	}
	foreach ( $cfg['opciones'] as $o ) {
		if ( is_array( $o ) && isset( $o['id'] ) && $id === $o['id'] ) {
			return $o;
		}
	}
	return null;
}

/** Opción que debe venir marcada en un grupo único. */
function lp_aviso_opcion_default( $cfg, $grupo, $modalidad ) {
	$opciones = lp_aviso_opciones_de( $cfg, $grupo, $modalidad );
	foreach ( $opciones as $o ) {
		if ( ! empty( $o['por_defecto'] ) ) {
			return $o['id'];
		}
	}
	foreach ( $opciones as $o ) {
		if ( isset( $o['modo_cobro'] ) && 'incluido' === $o['modo_cobro'] ) {
			return $o['id'];
		}
	}
	return '';
}

/** Lee una selección del cliente: puede venir en opciones[grupo] o en la raíz. */
function lp_aviso_seleccion( $in, $grupo ) {
	if ( isset( $in['opciones'] ) && is_array( $in['opciones'] ) && isset( $in['opciones'][ $grupo ] ) ) {
		return $in['opciones'][ $grupo ];
	}
	if ( isset( $in[ $grupo ] ) ) {
		return $in[ $grupo ];
	}
	return null;
}

/** ¿El cliente marcó doble cara? Acepta booleano o el id de una opción. */
function lp_aviso_doble_cara( $in ) {
	$valor = lp_aviso_seleccion( $in, 'doble_cara' );
	if ( is_bool( $valor ) ) {
		return $valor;
	}
	if ( is_string( $valor ) && '' !== $valor && '0' !== $valor && 'false' !== $valor ) {
		return true;
	}
	if ( is_numeric( $valor ) ) {
		return (bool) $valor;
	}
	return ! empty( $in['doble_cara'] );
}

/** ¿La opción queda pendiente por su modo o por una condición pendiente_si? */
function lp_aviso_opcion_pendiente( $opcion, $selecciones, $doble, $cfg ) {
	if ( empty( $opcion ) ) {
		return false;
	}
	if ( isset( $opcion['modo_cobro'] ) && 'pendiente' === $opcion['modo_cobro'] ) {
		return true;
	}
	if ( empty( $opcion['pendiente_si'] ) || ! is_array( $opcion['pendiente_si'] ) ) {
		return false;
	}
	$cond  = $opcion['pendiente_si'];
	$campo = isset( $cond['campo'] ) ? $cond['campo'] : '';
	$en    = isset( $cond['en'] ) && is_array( $cond['en'] ) ? $cond['en'] : array();
	if ( '' === $campo || empty( $en ) ) {
		return false;
	}
	if ( 'doble_cara' === $campo ) {
		$valor = $doble ? '1' : '0';
	} elseif ( isset( $selecciones[ $campo ] ) ) {
		$valor = $selecciones[ $campo ];
	} else {
		$valor = null;
	}
	if ( is_bool( $valor ) ) {
		$valor = $valor ? '1' : '0';
	}
	return in_array( (string) $valor, array_map( 'strval', $en ), true );
}

/** Línea de cobro redondeada al peso. */
function lp_aviso_linea( $concepto, $modo, $cantidad, $unitario ) {
	return array(
		'concepto'       => $concepto,
		'modo_cobro'     => $modo,
		'cantidad'       => $cantidad,
		'valor_unitario' => $unitario,
		'valor'          => (int) round( $unitario * $cantidad ),
	);
}

/** Valor de una opción aditiva (sin multiplicadores ni pendientes). */
function lp_aviso_valor_opcion( $opcion, $area_facturable, $doble, $cantidad_letras, $base ) {
	$modo  = isset( $opcion['modo_cobro'] ) ? $opcion['modo_cobro'] : 'incluido';
	$valor = isset( $opcion['valor'] ) ? (float) $opcion['valor'] : 0;
	if ( 'por_m2' === $modo ) {
		$caras = ( ! empty( $opcion['por_cara'] ) && $doble ) ? 2 : 1;
		return $valor * $area_facturable * $caras;
	}
	if ( 'fijo' === $modo ) {
		return $valor;
	}
	if ( 'por_letra' === $modo ) {
		return $valor * max( 1, (int) $cantidad_letras );
	}
	if ( 'porcentaje' === $modo ) {
		return $base * $valor / 100;
	}
	return 0;
}

/**
 * Cálculo de cajas de luz y letras 3D.
 *
 * @param array $in       Entrada saneada (producto, ancho, alto, cantidad, opciones…).
 * @param array $cfg      Configuración activa.
 * @param array $modalidad Modalidad de la configuración.
 * @return array Resultado compatible con lp_calcular() y con el desglose nuevo.
 */
function lp_calcular_avanzado( $in, $cfg, $modalidad ) {
	$key    = $modalidad['id'];
	$motor  = $modalidad['motor'];
	$cant   = isset( $in['cantidad'] ) ? intval( $in['cantidad'] ) : 1;
	$cant   = max( 1, min( 1000, $cant ) );
	$ancho  = isset( $in['ancho'] ) ? floatval( $in['ancho'] ) : 0;
	$alto   = isset( $in['alto'] ) ? floatval( $in['alto'] ) : 0;
	$lim    = isset( $modalidad['limites_cm'] ) ? array_values( $modalidad['limites_cm'] ) : array( 1, 10000 );
	$lmin   = (float) $lim[0];
	$lmax   = (float) $lim[1];
	$es_letras = ( 'letras_3d' === $motor );

	/* Las letras 3D se cobran por letra: no usan ancho ni alto del aviso. */
	if ( ! $es_letras ) {
		if ( $ancho <= 0 || $alto <= 0 ) {
			return array( 'ok' => false, 'error' => 'Ingresa el ancho y el alto.' );
		}
		if ( $ancho < $lmin || $ancho > $lmax || $alto < $lmin || $alto > $lmax ) {
			return array( 'ok' => false, 'error' => 'Cada lado debe medir entre ' . $lmin . ' y ' . $lmax . ' cm.' );
		}
	}

	$area  = $es_letras ? 0 : ( $ancho * $alto ) / 10000;
	$doble = lp_aviso_doble_cara( $in );
	$grupos = lp_aviso_grupos_de( $cfg, $key );

	$selecciones = array();
	$pendiente   = false;
	$motivos     = array();
	$lineas      = array();
	$base_linea  = 0;
	$factor      = 1.0;
	$nletras     = 4;
	$alto_letra  = 20;
	$area_fact   = $area;

	if ( 'cajas_luz' === $motor ) {
		$min_m2   = isset( $modalidad['base']['minimo_facturable_m2'] ) ? (float) $modalidad['base']['minimo_facturable_m2'] : 0.5;
		$area_fact = max( $area, $min_m2 );
		$tarifa    = (float) $modalidad['base']['valor'];
		$base_linea = $tarifa * $area_fact;
		$lineas[]  = lp_aviso_linea( 'Base caja de luz', 'por_m2', $area_fact, $tarifa );
	}

	if ( 'letras_3d' === $motor ) {
		$campos = array();
		if ( ! empty( $modalidad['campos'] ) && is_array( $modalidad['campos'] ) ) {
			foreach ( $modalidad['campos'] as $c ) {
				if ( isset( $c['id'] ) ) {
					$campos[ $c['id'] ] = $c;
				}
			}
		}
		$nletras = isset( $in['cantidad_letras'] ) ? intval( $in['cantidad_letras'] ) : 4;
		if ( isset( $campos['cantidad_letras'] ) ) {
			$nletras = max( (int) $campos['cantidad_letras']['min'], min( (int) $campos['cantidad_letras']['max'], $nletras ) );
		}
		$alto_letra = isset( $in['alto_letras_cm'] ) ? floatval( $in['alto_letras_cm'] ) : 20;
		if ( isset( $campos['alto_letras_cm'] ) ) {
			$alto_letra = max( (float) $campos['alto_letras_cm']['min'], min( (float) $campos['alto_letras_cm']['max'], $alto_letra ) );
		}

		$escalon = null;
		if ( ! empty( $modalidad['base']['escalones'] ) && is_array( $modalidad['base']['escalones'] ) ) {
			foreach ( $modalidad['base']['escalones'] as $esc ) {
				if ( $alto_letra <= (float) $esc['hasta_cm'] ) {
					$escalon = $esc;
					break;
				}
			}
		}
		if ( empty( $escalon ) || ! isset( $escalon['estado'] ) || 'definido' !== $escalon['estado'] || ! isset( $escalon['valor'] ) ) {
			$pendiente = true;
			$motivos[] = 'Alto de letra de ' . $alto_letra . ' cm (precio por definir)';
		} else {
			$base_linea = (float) $escalon['valor'] * $nletras;
			$lineas[]   = lp_aviso_linea(
				'Base letras 3D (' . $nletras . ' letras de ' . (float) $escalon['hasta_cm'] . ' cm)',
				'por_letra',
				$nletras,
				(float) $escalon['valor']
			);
		}
	}

	/* Opciones aditivas y multiplicadores. */
	$aditivas = array();
	foreach ( $grupos as $g ) {
		$gid      = $g['id'];
		$seleccion = $g['seleccion'];
		if ( 'campos' === $seleccion ) {
			continue;
		}
		if ( 'interruptor' === $seleccion ) {
			if ( 'doble_cara' !== $gid || ! $doble ) {
				continue;
			}
			$opciones = lp_aviso_opciones_de( $cfg, $gid, $key );
			$opcion   = ! empty( $opciones ) ? $opciones[0] : null;
			if ( empty( $opcion ) ) {
				continue;
			}
			$selecciones[ $gid ] = $opcion['id'];
			if ( lp_aviso_opcion_pendiente( $opcion, $selecciones, $doble, $cfg ) ) {
				$pendiente = true;
				$motivos[] = $opcion['etiqueta'];
				continue;
			}
			$modo = isset( $opcion['modo_cobro'] ) ? $opcion['modo_cobro'] : '';
			if ( 'multiplicador' === $modo ) {
				$factor *= (float) $opcion['valor'];
				continue;
			}
			if ( 'incluido' === $modo ) {
				continue;
			}
			$valor = lp_aviso_valor_opcion( $opcion, $area_fact, $doble, $nletras, $base_linea );
			if ( 'por_m2' === $modo ) {
				$caras      = ( ! empty( $opcion['por_cara'] ) && $doble ) ? 2 : 1;
				$aditivas[] = array( 'opcion' => $opcion, 'cantidad' => $area_fact * $caras, 'unitario' => (float) $opcion['valor'] );
			} elseif ( 'por_letra' === $modo ) {
				$aditivas[] = array( 'opcion' => $opcion, 'cantidad' => $nletras, 'unitario' => (float) $opcion['valor'] );
			} else {
				$aditivas[] = array( 'opcion' => $opcion, 'cantidad' => 1, 'unitario' => $valor );
			}
			continue;
		}

		$elegida = lp_aviso_seleccion( $in, $gid );
		if ( ! is_string( $elegida ) || '' === $elegida ) {
			$elegida = lp_aviso_opcion_default( $cfg, $gid, $key );
		}
		$opcion = lp_aviso_opcion( $cfg, $elegida );
		if ( empty( $opcion ) || $gid !== $opcion['grupo'] || ! in_array( $key, $opcion['aplica_a'], true ) ) {
			$elegida = lp_aviso_opcion_default( $cfg, $gid, $key );
			$opcion  = lp_aviso_opcion( $cfg, $elegida );
		}
		if ( empty( $opcion ) ) {
			continue;
		}
		$selecciones[ $gid ] = $opcion['id'];

		if ( lp_aviso_opcion_pendiente( $opcion, $selecciones, $doble, $cfg ) ) {
			$pendiente = true;
			$motivos[] = $opcion['etiqueta'];
			continue;
		}
		$modo = isset( $opcion['modo_cobro'] ) ? $opcion['modo_cobro'] : 'incluido';
		if ( 'multiplicador' === $modo ) {
			$factor *= (float) $opcion['valor'];
			continue;
		}
		if ( 'incluido' === $modo ) {
			continue;
		}
		$valor = lp_aviso_valor_opcion( $opcion, $area_fact, $doble, $nletras, $base_linea );
		if ( 'por_m2' === $modo ) {
			$caras = ( ! empty( $opcion['por_cara'] ) && $doble ) ? 2 : 1;
			$aditivas[] = array( 'opcion' => $opcion, 'cantidad' => $area_fact * $caras, 'unitario' => (float) $opcion['valor'] );
		} elseif ( 'por_letra' === $modo ) {
			$aditivas[] = array( 'opcion' => $opcion, 'cantidad' => $nletras, 'unitario' => (float) $opcion['valor'] );
		} else {
			$aditivas[] = array( 'opcion' => $opcion, 'cantidad' => 1, 'unitario' => $valor );
		}
	}

	$prioridad = array( 'fijo' => 1, 'por_m2' => 2, 'por_letra' => 3, 'porcentaje' => 4 );
	usort(
		$aditivas,
		function ( $a, $b ) use ( $prioridad ) {
			$pa = isset( $prioridad[ $a['opcion']['modo_cobro'] ] ) ? $prioridad[ $a['opcion']['modo_cobro'] ] : 9;
			$pb = isset( $prioridad[ $b['opcion']['modo_cobro'] ] ) ? $prioridad[ $b['opcion']['modo_cobro'] ] : 9;
			return $pa - $pb;
		}
	);
	foreach ( $aditivas as $a ) {
		$lineas[] = lp_aviso_linea( $a['opcion']['etiqueta'], $a['opcion']['modo_cobro'], $a['cantidad'], $a['unitario'] );
	}

	$avisos = array();
	if ( ! empty( $in['diseno'] ) ) {
		$lineas[] = array(
			'id'       => 'diseno',
			'concepto' => 'Diseño gráfico',
			'cantidad' => 1,
			'unitario' => 50000,
			'valor'    => 50000,
		);
	}
	$avisos[] = lp_cotizador_avisos_texto( 'instalacion', 'La instalación se cotiza aparte.' );

	$subtotal = 0;
	foreach ( $lineas as $l ) {
		$subtotal += (int) $l['valor'];
	}

	$total = null;
	if ( ! $pendiente ) {
		$total = (int) round( $subtotal * $factor * $cant );
	}

	return array(
		'ok'                  => true,
		'avanzado'            => true,
		'motor'               => $motor,
		'producto'            => $modalidad['etiqueta'],
		'medidas'             => $es_letras ? '' : $ancho . ' × ' . $alto . ' cm',
		'material'            => '',
		'diseno'              => ! empty( $in['diseno'] ),
		'area'                => $area,
		'area_facturable'     => $area_fact,
		'cantidad'            => $cant,
		'impresion'           => (int) round( $base_linea ),
		'minimo_aplicado'     => 'cajas_luz' === $motor && $area < $area_fact,
		'pct_vol'             => 0,
		'desc_vol'            => 0,
		'acabados'            => (int) round( $subtotal - $base_linea ),
		'acabados_det'        => array(),
		'lineas'              => $lineas,
		'subtotal'            => (int) round( $subtotal ),
		'multiplicador'       => $factor,
		'opciones'            => $selecciones,
		'doble_cara'          => $doble,
		'cantidad_letras'     => $nletras,
		'alto_letras_cm'      => $alto_letra,
		'total'               => $total,
		'requiere_cotizacion' => $pendiente,
		'motivos_pendiente'   => array_values( array_unique( $motivos ) ),
		'avisos'              => $avisos,
	);
}

/* =====================================================================
 * Validación
 * ===================================================================== */

function lp_cotizador_avisos_modos() {
	return array( 'incluido', 'por_m2', 'fijo', 'porcentaje', 'por_letra', 'multiplicador', 'pendiente' );
}

function lp_cotizador_avisos_motores() {
	return array( 'existente', 'cajas_luz', 'letras_3d' );
}

function lp_cotizador_avisos_selecciones() {
	return array( 'unica', 'interruptor', 'campos' );
}

function lp_cotizador_avisos_redondeos() {
	return array( 'peso_por_linea', 'peso_al_final', 'ninguno' );
}

function lp_cotizador_avisos_es_numero( $valor ) {
	return is_int( $valor ) || is_float( $valor ) || ( is_string( $valor ) && is_numeric( $valor ) );
}

function lp_cotizador_avisos_es_entero( $valor ) {
	return is_int( $valor ) || ( is_string( $valor ) && ctype_digit( $valor ) );
}

/** Campos numéricos declarados por modalidad: id de campo => id de modalidad. */
function lp_cotizador_avisos_campos_por_modalidad( $modalidades ) {
	$salida = array();
	foreach ( $modalidades as $m ) {
		if ( ! is_array( $m ) || empty( $m['id'] ) || empty( $m['campos'] ) || ! is_array( $m['campos'] ) ) {
			continue;
		}
		foreach ( $m['campos'] as $campo ) {
			if ( is_array( $campo ) && ! empty( $campo['id'] ) ) {
				$salida[ $campo['id'] ] = $m['id'];
			}
		}
	}
	return $salida;
}

/**
 * Revisa una condición visible_si / pendiente_si.
 *
 * @param mixed  $cond     Condición a revisar.
 * @param string $donde    Texto para el mensaje ("la opción X").
 * @param array  $mods     ids de modalidades.
 * @param array  $grupos   id de grupo => grupo.
 * @param array  $opciones id de opción => true.
 * @param array  $campos   id de campo => id de modalidad.
 * @param array  $errores  Lista de errores (por referencia).
 */
function lp_cotizador_avisos_validar_condicion( $cond, $donde, $mods, $grupos, $opciones, $campos, &$errores ) {
	if ( ! is_array( $cond ) ) {
		$errores[] = 'La condición de ' . $donde . ' debe ser un objeto.';
		return;
	}
	if ( empty( $cond['campo'] ) || ! is_string( $cond['campo'] ) ) {
		$errores[] = 'La condición de ' . $donde . ' necesita un "campo".';
		return;
	}
	if ( empty( $cond['en'] ) || ! is_array( $cond['en'] ) ) {
		$errores[] = 'La condición de ' . $donde . ' necesita "en" con al menos un valor.';
		return;
	}
	foreach ( $cond['en'] as $valor ) {
		if ( ! is_string( $valor ) || '' === $valor ) {
			$errores[] = 'Los valores de "en" en ' . $donde . ' deben ser textos no vacíos.';
			break;
		}
	}
	$campo = $cond['campo'];
	if ( 'modalidad' === $campo ) {
		foreach ( $cond['en'] as $valor ) {
			if ( ! is_string( $valor ) || ! isset( $mods[ $valor ] ) ) {
				$errores[] = 'La condición de ' . $donde . ' apunta a una modalidad que no existe: ' . $valor . '.';
			}
		}
		return;
	}
	if ( ! isset( $grupos[ $campo ] ) && ! isset( $opciones[ $campo ] ) && ! isset( $campos[ $campo ] ) ) {
		$errores[] = 'La condición de ' . $donde . ' apunta a un grupo, opción o campo que no existe: ' . $campo . '.';
	}
}

/**
 * Valida la configuración completa. Devuelve una lista de errores (vacía si todo está bien).
 *
 * @param mixed $cfg Configuración decodificada de JSON.
 * @return string[]
 */
function lp_validar_cotizador_avisos( $cfg ) {
	$errores = array();
	if ( ! is_array( $cfg ) ) {
		return array( 'La configuración debe ser un objeto JSON.' );
	}

	if ( ! isset( $cfg['version'] ) || ! is_int( $cfg['version'] ) || lp_cotizador_avisos_version() !== $cfg['version'] ) {
		$errores[] = 'La "version" debe ser el número entero ' . lp_cotizador_avisos_version() . '.';
	}
	if ( ! isset( $cfg['esquema'] ) || 'lp-cotizador-avisos' !== $cfg['esquema'] ) {
		$errores[] = 'El "esquema" debe ser "lp-cotizador-avisos".';
	}
	if ( empty( $cfg['moneda'] ) || ! is_string( $cfg['moneda'] ) ) {
		$errores[] = 'Falta "moneda".';
	}
	if ( empty( $cfg['vigencia'] ) || ! ( is_string( $cfg['vigencia'] ) || is_int( $cfg['vigencia'] ) ) ) {
		$errores[] = 'Falta "vigencia".';
	}
	if ( empty( $cfg['redondeo'] ) || ! in_array( $cfg['redondeo'], lp_cotizador_avisos_redondeos(), true ) ) {
		$errores[] = 'El "redondeo" debe ser peso_por_linea, peso_al_final o ninguno.';
	}

	/* ---------- Modalidades ---------- */
	$modalidades = isset( $cfg['modalidades'] ) && is_array( $cfg['modalidades'] ) ? $cfg['modalidades'] : array();
	if ( empty( $modalidades ) ) {
		$errores[] = 'Debe haber al menos una modalidad.';
	}
	$mods = array();
	$ordenes = array();
	$precios = function_exists( 'lp_get_precios' ) ? lp_get_precios() : array();
	foreach ( $modalidades as $i => $m ) {
		$n = $i + 1;
		if ( ! is_array( $m ) ) {
			$errores[] = 'La modalidad #' . $n . ' no es un objeto.';
			continue;
		}
		$id = isset( $m['id'] ) ? $m['id'] : '';
		if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9_]+$/', $id ) ) {
			$errores[] = 'La modalidad #' . $n . ' necesita un "id" con minúsculas, números y guion bajo.';
			continue;
		}
		if ( isset( $mods[ $id ] ) ) {
			$errores[] = 'La modalidad "' . $id . '" está repetida.';
			continue;
		}
		$mods[ $id ] = true;

		if ( empty( $m['etiqueta'] ) || ! is_string( $m['etiqueta'] ) ) {
			$errores[] = 'La modalidad "' . $id . '" necesita "etiqueta".';
		}
		if ( empty( $m['motor'] ) || ! in_array( $m['motor'], lp_cotizador_avisos_motores(), true ) ) {
			$errores[] = 'La modalidad "' . $id . '" necesita un "motor" válido.';
		}
		if ( ! isset( $m['orden'] ) || ! lp_cotizador_avisos_es_entero( $m['orden'] ) || (int) $m['orden'] < 1 ) {
			$errores[] = 'La modalidad "' . $id . '" necesita un "orden" entero mayor que cero.';
		} elseif ( isset( $ordenes[ (int) $m['orden'] ] ) ) {
			$errores[] = 'El orden ' . (int) $m['orden'] . ' está repetido entre modalidades.';
		} else {
			$ordenes[ (int) $m['orden'] ] = $id;
		}

		if ( ! isset( $precios[ $id ] ) ) {
			$errores[] = 'La modalidad "' . $id . '" no existe en la tabla de precios (lp_precios).';
		}

		if ( isset( $m['motor'] ) && in_array( $m['motor'], array( 'cajas_luz', 'letras_3d' ), true ) ) {
			if ( empty( $m['limites_cm'] ) || ! is_array( $m['limites_cm'] ) || 2 !== count( $m['limites_cm'] ) ) {
				$errores[] = 'La modalidad "' . $id . '" necesita "limites_cm": [mínimo, máximo].';
			} else {
				$lim = array_values( $m['limites_cm'] );
				if ( ! lp_cotizador_avisos_es_numero( $lim[0] ) || ! lp_cotizador_avisos_es_numero( $lim[1] ) || (float) $lim[0] <= 0 || (float) $lim[1] <= (float) $lim[0] ) {
					$errores[] = 'Los "limites_cm" de "' . $id . '" deben ser números con mínimo mayor que cero y máximo mayor que el mínimo.';
				}
			}
		}

		if ( isset( $m['motor'] ) && 'cajas_luz' === $m['motor'] ) {
			if ( empty( $m['base'] ) || ! is_array( $m['base'] ) ) {
				$errores[] = 'La modalidad "' . $id . '" necesita "base".';
			} else {
				$base = $m['base'];
				if ( ! isset( $base['modo_cobro'] ) || 'por_m2' !== $base['modo_cobro'] ) {
					$errores[] = 'La base de "' . $id . '" debe usar "modo_cobro": "por_m2".';
				}
				if ( ! isset( $base['valor'] ) || ! lp_cotizador_avisos_es_numero( $base['valor'] ) || (float) $base['valor'] < 0 ) {
					$errores[] = 'La base de "' . $id . '" necesita un "valor" numérico mayor o igual a cero.';
				}
				if ( ! isset( $base['minimo_facturable_m2'] ) || ! lp_cotizador_avisos_es_numero( $base['minimo_facturable_m2'] ) || (float) $base['minimo_facturable_m2'] <= 0 ) {
					$errores[] = 'La base de "' . $id . '" necesita "minimo_facturable_m2" mayor que cero.';
				}
			}
		}

		if ( isset( $m['motor'] ) && 'letras_3d' === $m['motor'] ) {
			if ( empty( $m['base'] ) || ! is_array( $m['base'] ) ) {
				$errores[] = 'La modalidad "' . $id . '" necesita "base".';
			} else {
				$base = $m['base'];
				if ( ! isset( $base['modo_cobro'] ) || 'por_letra' !== $base['modo_cobro'] ) {
					$errores[] = 'La base de "' . $id . '" debe usar "modo_cobro": "por_letra".';
				}
				if ( empty( $base['escalones'] ) || ! is_array( $base['escalones'] ) ) {
					$errores[] = 'La base de "' . $id . '" necesita "escalones".';
				} else {
					$anterior = 0;
					foreach ( $base['escalones'] as $k => $esc ) {
						$num = $k + 1;
						if ( ! is_array( $esc ) ) {
							$errores[] = 'El escalón #' . $num . ' de "' . $id . '" no es un objeto.';
							continue;
						}
						if ( ! isset( $esc['hasta_cm'] ) || ! lp_cotizador_avisos_es_numero( $esc['hasta_cm'] ) || (float) $esc['hasta_cm'] <= 0 ) {
							$errores[] = 'El escalón #' . $num . ' de "' . $id . '" necesita "hasta_cm" mayor que cero.';
							continue;
						}
						$hasta = (float) $esc['hasta_cm'];
						if ( $hasta <= $anterior ) {
							$errores[] = 'Los "hasta_cm" de "' . $id . '" deben ir de menor a mayor, sin repetirse.';
						}
						$anterior = $hasta;
						$estado   = isset( $esc['estado'] ) ? $esc['estado'] : '';
						if ( ! in_array( $estado, array( 'definido', 'pendiente' ), true ) ) {
							$errores[] = 'El escalón ' . $hasta . ' cm de "' . $id . '" necesita "estado": definido o pendiente.';
						} elseif ( 'pendiente' === $estado ) {
							if ( ! array_key_exists( 'valor', $esc ) || null !== $esc['valor'] ) {
								$errores[] = 'El escalón ' . $hasta . ' cm de "' . $id . '" está pendiente y su "valor" debe ser null.';
							}
						} elseif ( ! isset( $esc['valor'] ) || ! lp_cotizador_avisos_es_numero( $esc['valor'] ) || (float) $esc['valor'] < 0 ) {
							$errores[] = 'El escalón ' . $hasta . ' cm de "' . $id . '" necesita un "valor" numérico.';
						}
					}
				}
			}
			if ( empty( $m['campos'] ) || ! is_array( $m['campos'] ) ) {
				$errores[] = 'La modalidad "' . $id . '" necesita "campos" numéricos.';
			} else {
				$campos_vistos = array();
				foreach ( $m['campos'] as $k => $campo ) {
					$num = $k + 1;
					if ( ! is_array( $campo ) ) {
						$errores[] = 'El campo #' . $num . ' de "' . $id . '" no es un objeto.';
						continue;
					}
					$cid = isset( $campo['id'] ) ? $campo['id'] : '';
					if ( ! is_string( $cid ) || ! preg_match( '/^[a-z0-9_]+$/', $cid ) ) {
						$errores[] = 'El campo #' . $num . ' de "' . $id . '" necesita un "id" válido.';
						continue;
					}
					if ( isset( $campos_vistos[ $cid ] ) ) {
						$errores[] = 'El campo "' . $cid . '" está repetido en "' . $id . '".';
					}
					$campos_vistos[ $cid ] = true;
					if ( empty( $campo['etiqueta'] ) || ! is_string( $campo['etiqueta'] ) ) {
						$errores[] = 'El campo "' . $cid . '" necesita "etiqueta".';
					}
					if ( ! isset( $campo['tipo'] ) || 'numero' !== $campo['tipo'] ) {
						$errores[] = 'El campo "' . $cid . '" debe ser de tipo "numero".';
					}
					foreach ( array( 'min', 'max', 'paso', 'valor_inicial' ) as $llave ) {
						if ( ! isset( $campo[ $llave ] ) || ! lp_cotizador_avisos_es_numero( $campo[ $llave ] ) ) {
							$errores[] = 'El campo "' . $cid . '" necesita "' . $llave . '" numérico.';
						}
					}
					if ( isset( $campo['min'], $campo['max'] ) && lp_cotizador_avisos_es_numero( $campo['min'] ) && lp_cotizador_avisos_es_numero( $campo['max'] ) && (float) $campo['max'] <= (float) $campo['min'] ) {
						$errores[] = 'El campo "' . $cid . '" necesita "max" mayor que "min".';
					}
					if ( isset( $campo['valor_inicial'], $campo['min'], $campo['max'] ) && lp_cotizador_avisos_es_numero( $campo['valor_inicial'] ) && lp_cotizador_avisos_es_numero( $campo['min'] ) && lp_cotizador_avisos_es_numero( $campo['max'] ) ) {
						if ( (float) $campo['valor_inicial'] < (float) $campo['min'] || (float) $campo['valor_inicial'] > (float) $campo['max'] ) {
							$errores[] = 'El "valor_inicial" del campo "' . $cid . '" debe estar entre "min" y "max".';
						}
					}
				}
			}
		}
	}

	/* ---------- Grupos ---------- */
	$grupos = array();
	$lista_grupos = isset( $cfg['grupos'] ) && is_array( $cfg['grupos'] ) ? $cfg['grupos'] : array();
	if ( empty( $lista_grupos ) ) {
		$errores[] = 'Debe haber al menos un grupo.';
	}
	$campos_por_mod = lp_cotizador_avisos_campos_por_modalidad( $modalidades );
	foreach ( $lista_grupos as $i => $g ) {
		$n = $i + 1;
		if ( ! is_array( $g ) ) {
			$errores[] = 'El grupo #' . $n . ' no es un objeto.';
			continue;
		}
		$gid = isset( $g['id'] ) ? $g['id'] : '';
		if ( ! is_string( $gid ) || ! preg_match( '/^[a-z0-9_]+$/', $gid ) ) {
			$errores[] = 'El grupo #' . $n . ' necesita un "id" válido.';
			continue;
		}
		if ( isset( $grupos[ $gid ] ) ) {
			$errores[] = 'El grupo "' . $gid . '" está repetido.';
			continue;
		}
		if ( empty( $g['etiqueta'] ) || ! is_string( $g['etiqueta'] ) ) {
			$errores[] = 'El grupo "' . $gid . '" necesita "etiqueta".';
		}
		if ( empty( $g['modalidades'] ) || ! is_array( $g['modalidades'] ) ) {
			$errores[] = 'El grupo "' . $gid . '" necesita "modalidades".';
			$g['modalidades'] = array();
		}
		foreach ( $g['modalidades'] as $mid ) {
			if ( ! is_string( $mid ) || ! isset( $mods[ $mid ] ) ) {
				$errores[] = 'El grupo "' . $gid . '" apunta a una modalidad que no existe: ' . $mid . '.';
			}
		}
		if ( empty( $g['seleccion'] ) || ! in_array( $g['seleccion'], lp_cotizador_avisos_selecciones(), true ) ) {
			$errores[] = 'El grupo "' . $gid . '" necesita "seleccion": unica, interruptor o campos.';
		}
		if ( ! isset( $g['orden'] ) || ! lp_cotizador_avisos_es_entero( $g['orden'] ) || (int) $g['orden'] < 1 ) {
			$errores[] = 'El grupo "' . $gid . '" necesita un "orden" entero mayor que cero.';
		}
		if ( isset( $g['seleccion'] ) && 'campos' === $g['seleccion'] ) {
			if ( empty( $g['campos'] ) || ! is_array( $g['campos'] ) ) {
				$errores[] = 'El grupo "' . $gid . '" necesita "campos".';
			} else {
				foreach ( $g['campos'] as $cid ) {
					if ( ! is_string( $cid ) || ! isset( $campos_por_mod[ $cid ] ) ) {
						$errores[] = 'El grupo "' . $gid . '" apunta a un campo que no existe: ' . $cid . '.';
					} elseif ( ! in_array( $campos_por_mod[ $cid ], $g['modalidades'], true ) ) {
						$errores[] = 'El campo "' . $cid . '" no pertenece a ninguna modalidad del grupo "' . $gid . '".';
					}
				}
			}
		}
		$grupos[ $gid ] = $g;
	}

	/* ---------- Opciones ---------- */
	$lista_opciones = isset( $cfg['opciones'] ) && is_array( $cfg['opciones'] ) ? $cfg['opciones'] : array();
	if ( empty( $lista_opciones ) ) {
		$errores[] = 'Debe haber al menos una opción.';
	}
	$opciones_ids = array();
	foreach ( $lista_opciones as $o ) {
		if ( is_array( $o ) && isset( $o['id'] ) && is_string( $o['id'] ) ) {
			$opciones_ids[ $o['id'] ] = true;
		}
	}
	$opciones_validas = array();
	foreach ( $lista_opciones as $i => $o ) {
		$n = $i + 1;
		if ( ! is_array( $o ) ) {
			$errores[] = 'La opción #' . $n . ' no es un objeto.';
			continue;
		}
		$oid = isset( $o['id'] ) ? $o['id'] : '';
		if ( ! is_string( $oid ) || ! preg_match( '/^[a-z0-9_]+$/', $oid ) ) {
			$errores[] = 'La opción #' . $n . ' necesita un "id" válido.';
			continue;
		}
		if ( isset( $opciones_validas[ $oid ] ) ) {
			$errores[] = 'La opción "' . $oid . '" está repetida.';
			continue;
		}
		$opciones_validas[ $oid ] = $o;

		if ( empty( $o['etiqueta'] ) || ! is_string( $o['etiqueta'] ) ) {
			$errores[] = 'La opción "' . $oid . '" necesita "etiqueta".';
		}
		$gid = isset( $o['grupo'] ) ? $o['grupo'] : '';
		if ( ! is_string( $gid ) || ! isset( $grupos[ $gid ] ) ) {
			$errores[] = 'La opción "' . $oid . '" apunta a un grupo que no existe: ' . $gid . '.';
		}
		$modo = isset( $o['modo_cobro'] ) ? $o['modo_cobro'] : '';
		if ( ! in_array( $modo, lp_cotizador_avisos_modos(), true ) ) {
			$errores[] = 'La opción "' . $oid . '" tiene un "modo_cobro" inválido.';
		}
		if ( empty( $o['aplica_a'] ) || ! is_array( $o['aplica_a'] ) ) {
			$errores[] = 'La opción "' . $oid . '" necesita "aplica_a".';
		} else {
			foreach ( $o['aplica_a'] as $mid ) {
				if ( ! is_string( $mid ) || ! isset( $mods[ $mid ] ) ) {
					$errores[] = 'La opción "' . $oid . '" aplica a una modalidad que no existe: ' . $mid . '.';
				} elseif ( isset( $grupos[ $gid ] ) && ! in_array( $mid, $grupos[ $gid ]['modalidades'], true ) ) {
					$errores[] = 'La opción "' . $oid . '" aplica a "' . $mid . '", pero ese grupo no incluye esa modalidad.';
				}
			}
		}
		if ( 'pendiente' === $modo ) {
			if ( ! array_key_exists( 'valor', $o ) || null !== $o['valor'] ) {
				$errores[] = 'La opción pendiente "' . $oid . '" debe tener "valor": null.';
			}
		} elseif ( ! isset( $o['valor'] ) || ! lp_cotizador_avisos_es_numero( $o['valor'] ) ) {
			$errores[] = 'La opción "' . $oid . '" necesita un "valor" numérico.';
		} elseif ( 'porcentaje' === $modo && ( (float) $o['valor'] < 0 || (float) $o['valor'] > 100 ) ) {
			$errores[] = 'El porcentaje de "' . $oid . '" debe estar entre 0 y 100.';
		} elseif ( 'multiplicador' === $modo && (float) $o['valor'] <= 0 ) {
			$errores[] = 'El multiplicador de "' . $oid . '" debe ser mayor que cero.';
		}
		if ( isset( $o['por_defecto'] ) && ! is_bool( $o['por_defecto'] ) ) {
			$errores[] = 'El "por_defecto" de "' . $oid . '" debe ser true o false.';
		}
		if ( isset( $o['por_cara'] ) && ! is_bool( $o['por_cara'] ) ) {
			$errores[] = 'El "por_cara" de "' . $oid . '" debe ser true o false.';
		}
		if ( isset( $o['visible_si'] ) ) {
			lp_cotizador_avisos_validar_condicion( $o['visible_si'], 'la opción "' . $oid . '"', $mods, $grupos, $opciones_ids, $campos_por_mod, $errores );
		}
		if ( isset( $o['pendiente_si'] ) ) {
			lp_cotizador_avisos_validar_condicion( $o['pendiente_si'], 'la opción "' . $oid . '"', $mods, $grupos, $opciones_ids, $campos_por_mod, $errores );
		}
	}

	/* ---------- Un default por grupo único y un multiplicador por modalidad ---------- */
	foreach ( $grupos as $gid => $g ) {
		if ( ! isset( $g['seleccion'] ) || 'unica' !== $g['seleccion'] ) {
			continue;
		}
		foreach ( $g['modalidades'] as $mid ) {
			$del_grupo = array();
			foreach ( $opciones_validas as $o ) {
				if ( isset( $o['grupo'], $o['aplica_a'] ) && $gid === $o['grupo'] && is_array( $o['aplica_a'] ) && in_array( $mid, $o['aplica_a'], true ) ) {
					$del_grupo[] = $o;
				}
			}
			if ( empty( $del_grupo ) ) {
				$errores[] = 'El grupo "' . $gid . '" no tiene opciones para "' . $mid . '".';
				continue;
			}
			$defectos = 0;
			$incluido = false;
			foreach ( $del_grupo as $o ) {
				if ( ! empty( $o['por_defecto'] ) ) {
					$defectos++;
				}
				if ( isset( $o['modo_cobro'] ) && 'incluido' === $o['modo_cobro'] ) {
					$incluido = true;
				}
			}
			if ( $defectos > 1 ) {
				$errores[] = 'El grupo "' . $gid . '" tiene más de un "por_defecto" para "' . $mid . '".';
			}
			if ( 0 === $defectos && ! $incluido ) {
				$errores[] = 'El grupo "' . $gid . '" necesita un "por_defecto" o una opción incluida para "' . $mid . '".';
			}
		}
	}
	foreach ( $mods as $mid => $unused ) {
		$multiplicadores = 0;
		foreach ( $opciones_validas as $o ) {
			if ( isset( $o['modo_cobro'], $o['aplica_a'] ) && 'multiplicador' === $o['modo_cobro'] && is_array( $o['aplica_a'] ) && in_array( $mid, $o['aplica_a'], true ) ) {
				$multiplicadores++;
			}
		}
		if ( $multiplicadores > 1 ) {
			$errores[] = 'La modalidad "' . $mid . '" tiene más de un multiplicador.';
		}
	}

	/* ---------- Textos ---------- */
	$textos = isset( $cfg['textos'] ) && is_array( $cfg['textos'] ) ? $cfg['textos'] : array();
	foreach ( array( 'aviso', 'diseno', 'instalacion', 'pendiente' ) as $clave ) {
		if ( empty( $textos[ $clave ] ) || ! is_string( $textos[ $clave ] ) ) {
			$errores[] = 'Falta el texto obligatorio "textos.' . $clave . '".';
		}
	}
	foreach ( $textos as $clave => $valor ) {
		if ( ! is_string( $valor ) || '' === trim( $valor ) ) {
			$errores[] = 'El texto "textos.' . $clave . '" no puede estar vacío.';
		}
	}

	return $errores;
}
