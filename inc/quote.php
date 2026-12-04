<?php
/**
 * Precios, cálculo de cotizaciones, base de datos y AJAX.
 *
 * El cálculo se hace en JavaScript (para mostrar el precio en vivo) y se REPITE en el servidor
 * al guardar: el total que queda en la base de datos es siempre el del servidor, así nunca hay
 * diferencias entre el precio mostrado y la tabla de precios.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =====================================================================
 * 1. TABLA DE PRECIOS (valores iniciales; se editan en LA PUBLICIDAD → Precios)
 * ===================================================================== */
function lp_default_precios() {
	return array(
		'pendon'       => array(
			'nombre'     => 'Pendón',
			'tipo'       => 'm2',
			'minimo'     => 35000,
			'limites'    => array( 30, 300 ),
			'medidas'    => array( array( 80, 200 ), array( 100, 200 ), array( 120, 240 ) ),
			'materiales' => array(
				array( 'id' => 'frontlit13', 'nombre' => 'Lona frontlit 13 oz', 'tarifa' => 35000, 'tarifa_diseno' => 50000 ),
			),
			'diseno'     => true,
			'acabados'   => array(
				array( 'id' => 'ojales', 'nombre' => 'Ojales', 'valor' => 5000, 'tipo' => 'unidad' ),
				array( 'id' => 'bolsillo', 'nombre' => 'Bolsillos para tubo', 'valor' => 8000, 'tipo' => 'unidad' ),
			),
		),
		'vinilo'       => array(
			'nombre'     => 'Vinilo impreso',
			'tipo'       => 'm2',
			'minimo'     => 30000,
			'limites'    => array( 30, 300 ),
			'medidas'    => array( array( 50, 50 ), array( 100, 100 ), array( 100, 150 ) ),
			'materiales' => array(
				array( 'id' => 'mate', 'nombre' => 'Vinilo mate', 'tarifa' => 45000, 'tarifa_diseno' => 90000 ),
				array( 'id' => 'brillante', 'nombre' => 'Vinilo brillante', 'tarifa' => 45000, 'tarifa_diseno' => 90000 ),
				array( 'id' => 'transparente', 'nombre' => 'Vinilo transparente (sin tinta blanca)', 'tarifa' => 45000, 'tarifa_diseno' => 90000 ),
			),
			'diseno'     => true,
			'acabados'   => array(
				array( 'id' => 'laminado', 'nombre' => 'Laminado mate', 'valor' => 25000, 'tipo' => 'm2' ),
				array( 'id' => 'laminado_brillante', 'nombre' => 'Laminado brillante', 'valor' => 25000, 'tipo' => 'm2' ),
				array( 'id' => 'contorno', 'nombre' => 'Corte de contorno', 'valor' => 20000, 'tipo' => 'm2' ),
				array( 'id' => 'instalacion', 'nombre' => 'Instalación', 'valor' => 16000, 'tipo' => 'm2' ),
			),
			'descuentos' => array( array( 1, 0 ), array( 2, 5 ), array( 3, 12.5 ), array( 4, 20 ), array( 5, 25 ), array( 6, 30 ), array( 7, 32.5 ), array( 8, 35 ), array( 10, 40 ) ),
		),
		'stickers'     => array(
			'nombre'      => 'Stickers troquelados (para emprendedores)',
			'tipo'        => 'paquete',
			'precio'      => 45000,
			'descripcion' => 'Stickers troquelados en vinilo adhesivo. El precio del metro cuadrado no cambia; solo cambian las unidades que caben por m² según el tamaño (separación de 7 mm).',
			'tamanos'     => array(
				array( 'id' => '3', 'nombre' => '3 cm (500 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 500 ),
				array( 'id' => '4', 'nombre' => '4 cm (300 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 300 ),
				array( 'id' => '5', 'nombre' => '5 cm (205 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 205 ),
				array( 'id' => '6', 'nombre' => '6 cm (150 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 150 ),
				array( 'id' => '7', 'nombre' => '7 cm (115 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 115 ),
				array( 'id' => '8', 'nombre' => '8 cm (90 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 90 ),
				array( 'id' => '9', 'nombre' => '9 cm (73 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 73 ),
				array( 'id' => '10', 'nombre' => '10 cm (60 unidades aprox. por m²)', 'precio' => 45000, 'unidades' => 60 ),
			),
		),
		'pasacalle'    => array(
			'nombre'          => 'Pasacalle',
			'tipo'            => 'm2',
			'minimo'          => 90000,
			'limites'         => array( 100, 600 ),
			'medidas'         => array( array( 300, 100 ), array( 400, 100 ), array( 500, 100 ) ),
			'materiales'      => array(
				array( 'id' => 'frontlit13', 'nombre' => 'Lona frontlit 13 oz', 'tarifa' => 35000 ),
			),
			'diseno'          => false,
			'diseno_incluido' => true,
			'acabados'        => array(
				array( 'id' => 'refuerzo', 'nombre' => 'Ojales y refuerzo perimetral', 'valor' => 12000, 'tipo' => 'fijo' ),
			),
		),
		'cajaluminosa' => array(
			'nombre'     => 'Caja luminosa',
			'tipo'       => 'm2',
			'minimo'     => 200000,
			'limites'    => array( 40, 300 ),
			'medidas'    => array( array( 60, 40 ), array( 100, 50 ), array( 120, 60 ) ),
			'materiales' => array(
				array( 'id' => 'estandar', 'nombre' => 'Caja luminosa con impresión en lona', 'tarifa' => 300000 ),
			),
			'diseno'     => false,
			'acabados'   => array(
				array( 'id' => 'instalacion', 'nombre' => 'Instalación', 'valor' => 60000, 'tipo' => 'fijo' ),
			),
		),
		'neon'         => array(
			'nombre'     => 'Aviso LED neón',
			'tipo'       => 'm2',
			'minimo'     => 150000,
			'limites'    => array( 20, 150 ),
			'medidas'    => array( array( 40, 20 ), array( 60, 30 ), array( 100, 40 ) ),
			'materiales' => array(
				array( 'id' => 'neonflex', 'nombre' => 'Neón flex LED', 'tarifa' => 1200000 ),
			),
			'diseno'     => false,
			'acabados'   => array(
				array( 'id' => 'instalacion', 'nombre' => 'Instalación', 'valor' => 40000, 'tipo' => 'fijo' ),
			),
		),
		'letras3d'       => array(
			'nombre'          => 'Letras 3D',
			'tipo'            => 'm2',
			'minimo'          => 150000,
			'limites'         => array( 20, 300 ),
			'medidas'         => array(),
			'materiales'      => array(
				array( 'id' => 'acrilico3d', 'nombre' => 'Acrílico 3D', 'tarifa' => 1200000 ),
			),
			'diseno'          => false,
			'acabados'        => array(),
		),
		'marco_metalico' => array(
			'nombre'          => 'Aviso con marco metálico',
			'tipo'            => 'm2',
			'minimo'          => 110000,
			'limites'         => array( 50, 300 ),
			'medidas'         => array( array( 100, 100 ), array( 150, 100 ), array( 200, 100 ) ),
			'materiales'      => array(
				array( 'id' => 'tubo34', 'nombre' => 'Tubo lámina de 3/4"', 'tarifa' => 110000 ),
			),
			'diseno'          => false,
			'diseno_incluido' => true,
			'acabados'        => array(),
		),
		'valla_lona'     => array(
			'nombre'          => 'Valla publicitaria en lona',
			'tipo'            => 'm2',
			'minimo'          => 125000,
			'limites'         => array( 100, 600 ),
			'medidas'         => array( array( 200, 100 ), array( 300, 100 ), array( 400, 100 ) ),
			'materiales'      => array(
				array( 'id' => 'tubo1', 'nombre' => 'Tubo lámina de 1"', 'tarifa' => 125000 ),
			),
			'diseno'          => false,
			'diseno_incluido' => true,
			'acabados'        => array(
				array( 'id' => 'cercha', 'nombre' => 'Cercha', 'valor' => 90000, 'tipo' => 'lineal' ),
			),
		),
		'valla_lamina'   => array(
			'nombre'          => 'Valla publicitaria en lámina',
			'tipo'            => 'm2',
			'minimo'          => 225000,
			'limites'         => array( 100, 600 ),
			'medidas'         => array( array( 200, 100 ), array( 300, 100 ), array( 400, 100 ) ),
			'materiales'      => array(
				array( 'id' => 'lamina', 'nombre' => 'Lámina publicitaria', 'tarifa' => 225000 ),
			),
			'diseno'          => false,
			'diseno_incluido' => true,
			'acabados'        => array(
				array( 'id' => 'cercha', 'nombre' => 'Cercha', 'valor' => 90000, 'tipo' => 'lineal' ),
			),
		),
	);
}

/**
 * Adapta tablas de precios guardadas antes de existir el laminado brillante.
 *
 * Conserva los valores editados por el administrador: solo cambia la etiqueta
 * del laminado mate y agrega el brillante con el mismo valor si todavía no está.
 *
 * @param array $precios Tabla guardada.
 * @return array Tabla normalizada.
 */
function lp_normalizar_precios( $precios ) {
	if ( ! is_array( $precios ) || empty( $precios['vinilo'] ) || ! is_array( $precios['vinilo'] ) ) {
		return $precios;
	}
	if ( empty( $precios['vinilo']['acabados'] ) || ! is_array( $precios['vinilo']['acabados'] ) ) {
		return $precios;
	}

	$acabados        = array();
	$valor_mate      = 25000;
	$tiene_mate      = false;
	$tiene_brillante = false;

	foreach ( $precios['vinilo']['acabados'] as $a ) {
		if ( ! is_array( $a ) || empty( $a['id'] ) ) {
			$acabados[] = $a;
			continue;
		}
		if ( 'laminado' === $a['id'] ) {
			$a['nombre'] = 'Laminado mate';
			$valor_mate  = isset( $a['valor'] ) && is_numeric( $a['valor'] ) ? $a['valor'] : $valor_mate;
			$tiene_mate  = true;
		}
		if ( 'laminado_brillante' === $a['id'] ) {
			if ( empty( $a['nombre'] ) ) {
				$a['nombre'] = 'Laminado brillante';
			}
			$tiene_brillante = true;
		}
		$acabados[] = $a;
	}

	if ( $tiene_mate && ! $tiene_brillante ) {
		// El brillante va justo después del mate para mantener el mismo orden en la interfaz.
		$con_brillante = array();
		foreach ( $acabados as $a ) {
			$con_brillante[] = $a;
			if ( is_array( $a ) && isset( $a['id'] ) && 'laminado' === $a['id'] ) {
				$con_brillante[] = array(
					'id'     => 'laminado_brillante',
					'nombre' => 'Laminado brillante',
					'valor'  => $valor_mate,
					'tipo'   => 'm2',
				);
			}
		}
		$acabados = $con_brillante;
	}

	$precios['vinilo']['acabados'] = $acabados;
	return $precios;
}

function lp_get_precios() {
	$saved = get_option( 'lp_precios' );
	if ( is_array( $saved ) && ! empty( $saved ) ) {
		return lp_normalizar_precios( $saved );
	}
	return lp_default_precios();
}

/**
 * Valida la tabla de precios que se guarda desde el panel. Devuelve true o un mensaje de error.
 */
function lp_validate_precios( $arr ) {
	if ( ! is_array( $arr ) || empty( $arr ) ) {
		return 'La tabla está vacía o no es válida.';
	}
	foreach ( $arr as $key => $p ) {
		if ( ! is_string( $key ) || ! preg_match( '/^[a-z0-9]+$/', $key ) ) {
			return 'La clave "' . $key . '" solo puede tener letras minúsculas sin tildes y números.';
		}
		if ( ! is_array( $p ) || empty( $p['nombre'] ) ) {
			return 'El producto "' . $key . '" necesita un "nombre".';
		}
		if ( isset( $p['tipo'] ) && 'paquete' === $p['tipo'] ) {
			if ( ! isset( $p['precio'] ) || ! is_numeric( $p['precio'] ) ) {
				return 'El producto "' . $key . '" (paquete) necesita un "precio" numérico.';
			}
			continue;
		}
		if ( ! empty( $p['revision'] ) || ( isset( $p['modo'] ) && 'revision' === $p['modo'] ) ) {
			continue;
		}
		if ( ! isset( $p['minimo'] ) || ! is_numeric( $p['minimo'] ) ) {
			return 'El producto "' . $key . '" necesita un "minimo" numérico.';
		}
		if ( empty( $p['limites'] ) || ! is_array( $p['limites'] ) || count( $p['limites'] ) !== 2 ) {
			return 'El producto "' . $key . '" necesita "limites": [mínimo, máximo] en cm.';
		}
		if ( empty( $p['materiales'] ) || ! is_array( $p['materiales'] ) ) {
			return 'El producto "' . $key . '" necesita al menos un material.';
		}
		foreach ( $p['materiales'] as $m ) {
			if ( empty( $m['id'] ) || empty( $m['nombre'] ) || ! isset( $m['tarifa'] ) || ! is_numeric( $m['tarifa'] ) ) {
				return 'Cada material de "' . $key . '" necesita id, nombre y tarifa numérica.';
			}
		}
		if ( ! empty( $p['acabados'] ) ) {
			foreach ( $p['acabados'] as $a ) {
				if ( empty( $a['id'] ) || empty( $a['nombre'] ) || ! isset( $a['valor'] ) || ! is_numeric( $a['valor'] ) ) {
					return 'Cada acabado de "' . $key . '" necesita id, nombre y valor numérico.';
				}
				if ( empty( $a['tipo'] ) || ! in_array( $a['tipo'], array( 'unidad', 'm2', 'fijo' ), true ) ) {
					return 'El "tipo" de cada acabado de "' . $key . '" debe ser unidad, m2 o fijo.';
				}
			}
		}
	}
	return true;
}

/* =====================================================================
 * 2. MOTOR DE CÁLCULO (el mismo orden de operaciones que assets/js/main.js)
 * ===================================================================== */
function lp_calcular( $in ) {
	$precios = lp_get_precios();
	$key     = isset( $in['producto'] ) ? sanitize_key( $in['producto'] ) : '';
	$cfg     = function_exists( 'lp_get_cotizador_avisos' ) ? lp_get_cotizador_avisos() : array();
	if ( function_exists( 'lp_aviso_modalidad' ) && function_exists( 'lp_calcular_avanzado' ) ) {
		$modalidad = lp_aviso_modalidad( $cfg, $key );
		if ( $modalidad && isset( $modalidad['motor'] ) && in_array( $modalidad['motor'], array( 'cajas_luz', 'letras_3d' ), true ) ) {
			return lp_calcular_avanzado( $in, $cfg, $modalidad );
		}
	}
	if ( ! isset( $precios[ $key ] ) ) {
		return array( 'ok' => false, 'error' => 'Producto no válido.' );
	}
	$p    = $precios[ $key ];
	$cant = isset( $in['cantidad'] ) ? intval( $in['cantidad'] ) : 1;
	$cant = max( 1, min( 1000, $cant ) );

	if ( ! empty( $p['revision'] ) || ( isset( $p['modo'] ) && 'revision' === $p['modo'] ) ) {
		return array(
			'ok'              => true,
			'revision'        => true,
			'producto'        => $p['nombre'],
			'medidas'         => '',
			'material'        => '',
			'diseno'          => false,
			'area'            => 0,
			'cantidad'        => $cant,
			'impresion'       => 0,
			'minimo_aplicado' => false,
			'pct_vol'         => 0,
			'desc_vol'        => 0,
			'acabados'        => 0,
			'acabados_det'    => array(),
			'total'           => 0,
			'mensaje'         => 'Este producto requiere revisión técnica. Solicita una cotización personalizada.',
		);
	}

	if ( isset( $p['tipo'] ) && 'paquete' === $p['tipo'] ) {
		$tam_id = isset( $in['tamano'] ) ? sanitize_text_field( $in['tamano'] ) : '';
		$tam    = null;
		if ( ! empty( $p['tamanos'] ) ) {
			foreach ( $p['tamanos'] as $x ) {
				if ( isset( $x['id'] ) && (string) $x['id'] === (string) $tam_id ) {
					$tam = $x;
				}
			}
			if ( ! $tam ) {
				$tam = $p['tamanos'][0];
			}
			if ( ! empty( $tam['requiere_cotizacion'] ) ) {
				return array(
					'ok'                  => true,
					'requiere_cotizacion' => true,
					'pendiente'           => true,
					'producto'            => $p['nombre'],
					'medidas'             => isset( $tam['nombre'] ) ? $tam['nombre'] : '',
					'material'            => '',
					'diseno'              => false,
					'area'                => 0,
					'cantidad'            => $cant,
					'impresion'           => 0,
					'minimo_aplicado'     => false,
					'pct_vol'             => 0,
					'desc_vol'            => 0,
					'acabados'            => 0,
					'acabados_det'        => array(),
					'lineas'              => array(),
					'total'               => null,
					'avisos'              => array( 'Este tamaño de sticker requiere cotización con un asesor.' ),
					'motivos_pendientes'  => array( 'Precio por definir para ' . ( isset( $tam['nombre'] ) ? $tam['nombre'] : 'este tamaño' ) . '.' ),
				);
			}
		}
		$precio_unit = ( $tam && isset( $tam['precio'] ) ) ? $tam['precio'] : $p['precio'];
		$medidas     = isset( $p['descripcion'] ) ? $p['descripcion'] : '';
		if ( $tam ) {
			$medidas = isset( $tam['nombre'] ) ? $tam['nombre'] : '';
		}
		$t = (int) round( $precio_unit * $cant );
		return array(
			'ok'              => true,
			'producto'        => $p['nombre'],
			'medidas'         => $medidas,
			'material'        => '',
			'diseno'          => false,
			'area'            => 0,
			'cantidad'        => $cant,
			'impresion'       => $t,
			'minimo_aplicado' => false,
			'pct_vol'         => 0,
			'desc_vol'        => 0,
			'acabados'        => 0,
			'acabados_det'    => array(),
			'total'           => $t,
		);
	}

	$ancho = isset( $in['ancho'] ) ? floatval( $in['ancho'] ) : 0;
	$alto  = isset( $in['alto'] ) ? floatval( $in['alto'] ) : 0;
	if ( $ancho <= 0 || $alto <= 0 ) {
		return array( 'ok' => false, 'error' => 'Ingresa el ancho y el alto.' );
	}
	$lmin = $p['limites'][0];
	$lmax = $p['limites'][1];
	if ( $ancho < $lmin || $ancho > $lmax || $alto < $lmin || $alto > $lmax ) {
		return array( 'ok' => false, 'error' => 'Cada lado debe medir entre ' . $lmin . ' y ' . $lmax . ' cm.' );
	}
	$area = ( $ancho * $alto ) / 10000;

	$mid = isset( $in['material'] ) ? sanitize_text_field( $in['material'] ) : '';
	$mat = $p['materiales'][0];
	foreach ( $p['materiales'] as $m ) {
		if ( $m['id'] === $mid ) {
			$mat = $m;
		}
	}
	$diseno = ! empty( $in['diseno'] ) && ! empty( $p['diseno'] );
	$tarifa = ( $diseno && ! empty( $mat['tarifa_diseno'] ) ) ? $mat['tarifa_diseno'] : $mat['tarifa'];

	$impresion = $area * $tarifa;
	$min_ap    = $impresion < $p['minimo'];
	$base      = max( $impresion, $p['minimo'] );
	$sub       = $base * $cant;

	$pct = 0;
	if ( ! empty( $p['descuentos'] ) ) {
		$m2 = $area * $cant;
		foreach ( $p['descuentos'] as $d ) {
			if ( $m2 >= $d[0] ) {
				$pct = $d[1];
			}
		}
	}
	$desc_vol = $sub * $pct / 100;

	$ids = array();
	if ( isset( $in['acabados'] ) && is_array( $in['acabados'] ) ) {
		$ids = array_map( 'sanitize_text_field', $in['acabados'] );
		$ids = array_values( array_unique( $ids ) );
		/* Mate y brillante son excluyentes: si llegan los dos, se cobra solo el mate. */
		if ( in_array( 'laminado', $ids, true ) && in_array( 'laminado_brillante', $ids, true ) ) {
			$ids = array_values( array_diff( $ids, array( 'laminado_brillante' ) ) );
		}
	}
	$ac_total = 0;
	$ac_det   = array();
	if ( ! empty( $p['acabados'] ) ) {
		foreach ( $p['acabados'] as $a ) {
			if ( ! in_array( $a['id'], $ids, true ) ) {
				continue;
			}
			if ( 'unidad' === $a['tipo'] ) {
				$v = $a['valor'] * $cant;
			} elseif ( 'm2' === $a['tipo'] ) {
				$v = $a['valor'] * $area * $cant;
			} elseif ( 'lineal' === $a['tipo'] ) {
				$metros = 0;
				if ( isset( $in['acabados_metros'][ $a['id'] ] ) ) {
					$metros = max( 0, floatval( $in['acabados_metros'][ $a['id'] ] ) );
				}
				$v = $a['valor'] * $metros;
			} else {
				$v = $a['valor'];
			}
			$ac_total += $v;
			$ac_det[]  = array( 'nombre' => $a['nombre'], 'valor' => (int) round( $v ) );
		}
	}

	$total = (int) round( $sub - $desc_vol + $ac_total );

	return array(
		'ok'              => true,
		'producto'        => $p['nombre'],
		'medidas'         => $ancho . ' × ' . $alto . ' cm',
		'material'        => $mat['nombre'],
		'diseno'          => $diseno,
		'area'            => $area,
		'cantidad'        => $cant,
		'impresion'       => (int) round( $impresion ),
		'minimo_aplicado' => $min_ap,
		'pct_vol'         => $pct,
		'desc_vol'        => (int) round( $desc_vol ),
		'acabados'        => (int) round( $ac_total ),
		'acabados_det'    => $ac_det,
		'total'           => $total,
	);
}

function lp_cotizacion_money( $n ) {
	if ( function_exists( 'lp_money' ) ) {
		return lp_money( $n );
	}
	return '$' . number_format( (float) $n, 0, ',', '.' );
}

function lp_resumen_texto( $c ) {
	$l   = array();
	$l[] = 'Producto: ' . $c['producto'];
	if ( ! empty( $c['revision'] ) ) {
		$l[] = 'Estado: Requiere revisión técnica (cotización personalizada)';
	}
	if ( ! empty( $c['medidas'] ) ) {
		$l[] = 'Medidas: ' . $c['medidas'];
	}
	if ( ! empty( $c['material'] ) ) {
		$l[] = 'Material: ' . $c['material'];
	}
	$l[] = 'Cantidad: ' . $c['cantidad'];
	if ( ! empty( $c['avanzado'] ) && ! empty( $c['lineas'] ) ) {
		foreach ( $c['lineas'] as $linea ) {
			$l[] = 'Concepto: ' . $linea['concepto'] . ' = ' . lp_cotizacion_money( $linea['valor'] ) . ' COP';
		}
	}
	if ( ! empty( $c['avanzado'] ) && ! empty( $c['multiplicador'] ) && abs( (float) $c['multiplicador'] - 1 ) > 0.000001 ) {
		$l[] = 'Multiplicador: ×' . str_replace( '.', ',', (string) $c['multiplicador'] );
	}
	if ( ! empty( $c['requiere_cotizacion'] ) ) {
		$l[] = 'Estado: Requiere cotización con un asesor';
		if ( ! empty( $c['motivos_pendiente'] ) ) {
			$l[] = 'Pendiente: ' . implode( ', ', $c['motivos_pendiente'] );
		}
	}
	if ( ! empty( $c['diseno'] ) ) {
		$l[] = 'Incluye diseño gráfico';
	}
	foreach ( $c['acabados_det'] as $a ) {
		$l[] = 'Acabado: ' . $a['nombre'];
	}
	if ( ! empty( $c['pct_vol'] ) ) {
		$l[] = 'Descuento por volumen: ' . $c['pct_vol'] . ' %';
	}
	if ( ! empty( $c['avisos'] ) ) {
		foreach ( $c['avisos'] as $aviso ) {
			$l[] = 'Aviso: ' . $aviso;
		}
	}
	return implode( "\n", $l );
}

/**
 * Convierte el detalle guardado (JSON) en texto legible para el panel y el CSV.
 *
 * @param string|array $detalle JSON o arreglo del cálculo.
 * @return string
 */
function lp_detalle_texto( $detalle ) {
	if ( is_string( $detalle ) ) {
		$detalle = json_decode( $detalle, true );
	}
	if ( ! is_array( $detalle ) ) {
		return '';
	}
	$l = array();
	if ( ! empty( $detalle['lineas'] ) && is_array( $detalle['lineas'] ) ) {
		foreach ( $detalle['lineas'] as $linea ) {
			$l[] = $linea['concepto'] . ': ' . lp_cotizacion_money( $linea['valor'] ) . ' COP';
		}
	}
	if ( ! empty( $detalle['requiere_cotizacion'] ) ) {
		$l[] = 'Requiere cotización con un asesor';
		if ( ! empty( $detalle['motivos_pendiente'] ) ) {
			$l[] = 'Pendiente: ' . implode( ', ', $detalle['motivos_pendiente'] );
		}
	}
	if ( ! empty( $detalle['avisos'] ) && is_array( $detalle['avisos'] ) ) {
		foreach ( $detalle['avisos'] as $aviso ) {
			$l[] = 'Aviso: ' . $aviso;
		}
	}
	return implode( "\n", $l );
}

/**
 * Intenta mapear un nombre de producto/ítem a una clave del cotizador.
 *
 * @param string $name Nombre visible.
 * @return string Clave de lp_get_precios() o '' si no hay coincidencia.
 */
function lp_cotizador_key_for_name( $name ) {
	$name = strtolower( remove_accents( (string) $name ) );
	if ( '' === $name ) {
		return '';
	}
	$map = array(
		'valla_lona'     => array( 'valla publicitaria en lona', 'valla en lona', 'lona publicitaria' ),
		'valla_lamina'   => array( 'valla publicitaria en lamina', 'valla en lamina', 'lamina publicitaria' ),
		'marco_metalico' => array( 'marco metalico', 'aviso con marco' ),
		'pendon'         => array( 'pendon', 'porta pendon', 'roll up', 'roller', 'araña', 'arana' ),
		'vinilo'         => array( 'vinilo', 'microperforado', 'adhesivo impreso' ),
		'stickers'       => array( 'sticker', 'calcomania', 'etiqueta troquelada' ),
		'pasacalle'      => array( 'pasacalle' ),
		'cajaluminosa'   => array( 'caja luminosa' ),
		'neon'           => array( 'neon', 'neón', 'led neon', 'aviso led' ),
		'letras3d'       => array( 'letra 3d', 'letras 3d', 'aviso 3d', 'corporeo', 'corpóreo' ),
	);
	foreach ( $map as $key => $aliases ) {
		foreach ( $aliases as $alias ) {
			$a = strtolower( remove_accents( $alias ) );
			if ( false !== strpos( $name, $a ) ) {
				return $key;
			}
		}
	}
	return '';
}

/* =====================================================================
 * 3. BASE DE DATOS (tablas propias: cotizaciones y descuentos)
 * ===================================================================== */
function lp_install_db() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$t_cot   = $wpdb->prefix . 'lp_cotizaciones';
	$t_desc  = $wpdb->prefix . 'lp_descuentos';

	dbDelta(
		"CREATE TABLE $t_cot (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  creado datetime NOT NULL,
  tipo varchar(10) NOT NULL DEFAULT 'rapida',
  nombre varchar(120) NOT NULL,
  whatsapp varchar(15) NOT NULL,
  correo varchar(120) NOT NULL DEFAULT '',
  documento varchar(40) NOT NULL DEFAULT '',
  ciudad varchar(80) NOT NULL DEFAULT '',
  producto varchar(120) NOT NULL,
  resumen text NOT NULL,
  detalle longtext NULL,
  cantidad int(11) NOT NULL DEFAULT 1,
  total bigint(20) NOT NULL DEFAULT 0,
  codigo varchar(20) NOT NULL DEFAULT '',
  estado varchar(20) NOT NULL DEFAULT 'nueva',
  PRIMARY KEY  (id),
  KEY whatsapp (whatsapp)
) $charset;"
	);

	dbDelta(
		"CREATE TABLE $t_desc (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  codigo varchar(20) NOT NULL,
  nombre varchar(120) NOT NULL DEFAULT '',
  whatsapp varchar(15) NOT NULL,
  creado datetime NOT NULL,
  expira datetime NOT NULL,
  usado tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY codigo (codigo),
  KEY whatsapp (whatsapp)
) $charset;"
	);

	update_option( 'lp_db_version', LP_VERSION );
}

function lp_maybe_install_db() {
	if ( get_option( 'lp_db_version' ) !== LP_VERSION ) {
		lp_install_db();
	}
}
add_action( 'init', 'lp_maybe_install_db' );

/* =====================================================================
 * 4. AJAX
 * ===================================================================== */
function lp_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
}

function lp_rate_limit( $bucket, $max, $window ) {
	$k = 'lp_rl_' . $bucket . '_' . md5( lp_client_ip() );
	$n = (int) get_transient( $k );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $k, $n + 1, $window );
	return true;
}

/** Número colombiano de 10 dígitos que empieza por 3 (acepta +57). Devuelve '' si no es válido. */
function lp_clean_wa( $raw ) {
	$d = preg_replace( '/\D/', '', (string) $raw );
	if ( strlen( $d ) === 12 && '57' === substr( $d, 0, 2 ) ) {
		$d = substr( $d, 2 );
	}
	return preg_match( '/^3\d{9}$/', $d ) ? $d : '';
}

function lp_ajax_guardar() {
	check_ajax_referer( 'lp_nonce', 'nonce' );
	if ( ! empty( $_POST['web'] ) ) {
		wp_send_json_error( array( 'message' => 'Solicitud no válida.' ) );
	}
	if ( ! lp_rate_limit( 'cot', 12, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'Demasiados intentos. Intenta de nuevo más tarde.' ) );
	}
	global $wpdb;
	$post   = wp_unslash( $_POST );
	$tipo   = ( isset( $post['tipo'] ) && 'formal' === $post['tipo'] ) ? 'formal' : 'rapida';
	$nombre = isset( $post['nombre'] ) ? sanitize_text_field( $post['nombre'] ) : '';
	$wa     = lp_clean_wa( isset( $post['whatsapp'] ) ? $post['whatsapp'] : '' );
	$errors = array();

	if ( strlen( $nombre ) < 3 ) {
		$errors['nombre'] = 'Escribe tu nombre completo.';
	}
	if ( '' === $wa ) {
		$errors['whatsapp'] = 'Ingresa un WhatsApp colombiano de 10 dígitos (empieza por 3).';
	}
	if ( empty( $post['consent'] ) ) {
		$errors['consent'] = 'Debes autorizar el tratamiento de tus datos personales.';
	}

	$correo    = '';
	$documento = '';
	$ciudad    = '';
	if ( 'formal' === $tipo ) {
		$correo    = isset( $post['correo'] ) ? sanitize_email( $post['correo'] ) : '';
		$documento = isset( $post['documento'] ) ? preg_replace( '/[^A-Za-z0-9\-\.]/', '', $post['documento'] ) : '';
		$ciudad    = isset( $post['ciudad'] ) ? sanitize_text_field( $post['ciudad'] ) : '';
		if ( ! is_email( $correo ) ) {
			$errors['correo'] = 'Escribe un correo válido.';
		}
		if ( strlen( $documento ) < 6 ) {
			$errors['documento'] = 'Escribe tu cédula o NIT.';
		}
		if ( strlen( $ciudad ) < 2 ) {
			$errors['ciudad'] = 'Escribe tu ciudad.';
		}
	}

	$calc = lp_calcular( $post );
	if ( empty( $calc['ok'] ) ) {
		$errors['cotizacion'] = $calc['error'];
	}
	if ( $errors ) {
		wp_send_json_error( array( 'message' => 'Revisa los campos marcados.', 'errors' => $errors ) );
	}

	$pendiente      = ! empty( $calc['requiere_cotizacion'] ) || ( array_key_exists( 'total', $calc ) && null === $calc['total'] );
	$total          = ( ! $pendiente && isset( $calc['total'] ) ) ? (int) $calc['total'] : 0;
	$total_original = $total;
	$descuento_web  = 0;
	$aviso_codigo   = '';
	$codigo         = isset( $post['codigo'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', $post['codigo'] ) ) : '';
	$t_desc         = $wpdb->prefix . 'lp_descuentos';
	$row            = null;
	if ( '' !== $codigo && $pendiente ) {
		$aviso_codigo = 'Tu cotización requiere un asesor, así que el código de descuento no se aplicó todavía.';
	} elseif ( '' !== $codigo ) {
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM $t_desc WHERE codigo = %s AND whatsapp = %s AND usado = 0 AND expira >= %s",
				$codigo,
				$wa,
				current_time( 'mysql' )
			)
		);
		if ( ! $row ) {
			wp_send_json_error(
				array(
					'message' => 'Revisa los campos marcados.',
					'errors'  => array( 'codigo' => 'El código no es válido, ya se usó o está vencido (debe ser el del mismo WhatsApp).' ),
				)
			);
		}
		$descuento_web = (int) round( $total * 0.10 );
		$total         = $total - $descuento_web;
	}

	$resumen = lp_resumen_texto( $calc );
	$tabla_cot = $wpdb->prefix . 'lp_cotizaciones';
	$datos_cot = array(
		'creado'    => current_time( 'mysql' ),
		'tipo'      => $tipo,
		'nombre'    => $nombre,
		'whatsapp'  => $wa,
		'correo'    => $correo,
		'documento' => $documento,
		'ciudad'    => $ciudad,
		'producto'  => $calc['producto'],
		'resumen'   => $resumen,
		'detalle'   => wp_json_encode( $calc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
		'cantidad'  => $calc['cantidad'],
		'total'     => $total,
		'codigo'    => $row ? $codigo : '',
		'estado'    => 'nueva',
	);
	$formatos_cot = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' );
	$ok = $wpdb->insert( $tabla_cot, $datos_cot, $formatos_cot );
	if ( false === $ok && false !== strpos( (string) $wpdb->last_error, 'detalle' ) ) {
		/* La columna nueva aún no existe en una instalación vieja: se crea y se reintenta una vez. */
		lp_install_db();
		$ok = $wpdb->insert( $tabla_cot, $datos_cot, $formatos_cot );
	}
	if ( false === $ok ) {
		wp_send_json_error( array( 'message' => 'No pudimos guardar tu cotización. Intenta de nuevo.' ) );
	}
	$id = (int) $wpdb->insert_id;
	if ( $row ) {
		$wpdb->update( $t_desc, array( 'usado' => 1 ), array( 'id' => $row->id ), array( '%d' ), array( '%d' ) );
	}

	$msg  = 'Hola, soy ' . $nombre . '. Solicito cotización ' . ( 'formal' === $tipo ? 'formal ' : '' ) . '#' . $id . " de LA PUBLICIDAD:\n" . $resumen . "\n";
	if ( $pendiente ) {
		$msg .= 'Valor: requiere cotización con un asesor.';
	} elseif ( ! empty( $calc['revision'] ) ) {
		$msg .= 'Valor: pendiente de revisión técnica por un asesor.';
	} else {
		$msg .= 'Total estimado: ' . lp_money( $total ) . ' COP (precio sujeto a verificación).';
	}
	if ( $row ) {
		$msg .= "\nCódigo de descuento web aplicado: " . $codigo . ' (10 %).';
	}
	if ( function_exists( 'lp_cotizador_avisos_aviso' ) ) {
		$msg .= "\n\n" . lp_cotizador_avisos_aviso();
	}

	wp_send_json_success(
		array(
			'id'                  => $id,
			'total'               => $total,
			'total_original'      => $total_original,
			'descuento_web'       => $descuento_web,
			'requiere_cotizacion' => $pendiente,
			'aviso'               => $aviso_codigo,
			'resumen'             => $resumen,
			'whatsapp_url'        => lp_wa_link( $msg ),
		)
	);
}
add_action( 'wp_ajax_nopriv_lp_guardar_cotizacion', 'lp_ajax_guardar' );
add_action( 'wp_ajax_lp_guardar_cotizacion', 'lp_ajax_guardar' );

/**
 * Configuración de WhatsApp Cloud API (futuro). Definir en wp-config.php:
 * define('LP_WA_CLOUD_TOKEN', '...');        // Token de acceso
 * define('LP_WA_CLOUD_PHONE_ID', '...');     // ID del número de teléfono
 * define('LP_WA_CLOUD_TEMPLATE', '...');     // Nombre de plantilla aprobada
 * define('LP_WA_CLOUD_LANG', 'es');          // Opcional, idioma de plantilla
 */
function lp_wa_cloud_enabled() {
	$keys = array( 'LP_WA_CLOUD_TOKEN', 'LP_WA_CLOUD_PHONE_ID', 'LP_WA_CLOUD_TEMPLATE' );
	foreach ( $keys as $k ) {
		if ( ! defined( $k ) || '' === trim( (string) constant( $k ) ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Envía el código de descuento por WhatsApp Cloud API.
 *
 * @param string $wa10   WhatsApp del cliente (10 dígitos, inicia en 3).
 * @param string $nombre Nombre del cliente.
 * @param string $codigo Código de descuento.
 * @param string $vence  Fecha de vencimiento legible.
 * @return array{ok:bool,message:string}
 */
function lp_wa_cloud_send_discount( $wa10, $nombre, $codigo, $vence ) {
	if ( ! lp_wa_cloud_enabled() ) {
		return array( 'ok' => false, 'message' => 'WhatsApp Cloud API no configurada.' );
	}

	$token    = trim( (string) LP_WA_CLOUD_TOKEN );
	$phone_id = trim( (string) LP_WA_CLOUD_PHONE_ID );
	$template = trim( (string) LP_WA_CLOUD_TEMPLATE );
	$lang     = defined( 'LP_WA_CLOUD_LANG' ) && '' !== trim( (string) LP_WA_CLOUD_LANG ) ? trim( (string) LP_WA_CLOUD_LANG ) : 'es';
	$to       = '57' . preg_replace( '/\D/', '', (string) $wa10 );

	$body = array(
		'messaging_product' => 'whatsapp',
		'to'                => $to,
		'type'              => 'template',
		'template'          => array(
			'name'       => $template,
			'language'   => array( 'code' => $lang ),
			'components' => array(
				array(
					'type'       => 'body',
					'parameters' => array(
						array( 'type' => 'text', 'text' => $nombre ),
						array( 'type' => 'text', 'text' => $codigo ),
						array( 'type' => 'text', 'text' => $vence ),
					),
				),
			),
		),
	);

	$body = apply_filters( 'lp_wa_cloud_discount_payload', $body, $wa10, $nombre, $codigo, $vence );

	$url      = 'https://graph.facebook.com/v20.0/' . rawurlencode( $phone_id ) . '/messages';
	$response = wp_remote_post(
		$url,
		array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return array( 'ok' => false, 'message' => 'No se pudo conectar con WhatsApp Cloud API.' );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code >= 200 && $code < 300 ) {
		return array( 'ok' => true, 'message' => 'Código enviado por WhatsApp.' );
	}

	return array( 'ok' => false, 'message' => 'WhatsApp Cloud API rechazó el envío.' );
}

function lp_ajax_descuento() {
	check_ajax_referer( 'lp_nonce', 'nonce' );
	if ( ! empty( $_POST['web'] ) ) {
		wp_send_json_error( array( 'message' => 'Solicitud no válida.' ) );
	}
	if ( ! lp_rate_limit( 'desc', 6, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'Demasiados intentos. Intenta de nuevo más tarde.' ) );
	}
	global $wpdb;
	$post   = wp_unslash( $_POST );
	$nombre = isset( $post['nombre'] ) ? sanitize_text_field( $post['nombre'] ) : '';
	$wa     = lp_clean_wa( isset( $post['whatsapp'] ) ? $post['whatsapp'] : '' );
	if ( strlen( $nombre ) < 3 ) {
		wp_send_json_error( array( 'message' => 'Escribe tu nombre completo.' ) );
	}
	if ( '' === $wa ) {
		wp_send_json_error( array( 'message' => 'Ingresa un WhatsApp colombiano de 10 dígitos (empieza por 3).' ) );
	}
	if ( empty( $post['consent'] ) ) {
		wp_send_json_error( array( 'message' => 'Debes autorizar el tratamiento de tus datos personales.' ) );
	}

	$t    = $wpdb->prefix . 'lp_descuentos';
	$mes  = gmdate( 'Y-m', current_time( 'timestamp' ) );
	$ya   = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT codigo, expira FROM $t WHERE whatsapp = %s AND DATE_FORMAT(creado, '%%Y-%%m') = %s ORDER BY id DESC LIMIT 1",
			$wa,
			$mes
		)
	);
	if ( $ya ) {
		$vence = date_i18n( 'j \d\e F \d\e Y', strtotime( $ya->expira ) );
		wp_send_json_error(
			array( 'message' => 'Este número ya generó su descuento de este mes (código ' . $ya->codigo . ', vence el ' . $vence . '). Se permite uno por mes.' )
		);
	}

	$codigo = '';
	for ( $i = 0; $i < 5; $i++ ) {
		$try = 'LP-' . strtoupper( wp_generate_password( 5, false, false ) );
		if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE codigo = %s", $try ) ) ) {
			$codigo = $try;
			break;
		}
	}
	if ( '' === $codigo ) {
		wp_send_json_error( array( 'message' => 'No pudimos generar el código. Intenta de nuevo.' ) );
	}

	$ahora  = current_time( 'timestamp' );
	$expira = $ahora + 5 * DAY_IN_SECONDS;
	$ok     = $wpdb->insert(
		$t,
		array(
			'codigo'   => $codigo,
			'nombre'   => $nombre,
			'whatsapp' => $wa,
			'creado'   => gmdate( 'Y-m-d H:i:s', $ahora ),
			'expira'   => gmdate( 'Y-m-d H:i:s', $expira ),
			'usado'    => 0,
		),
		array( '%s', '%s', '%s', '%s', '%s', '%d' )
	);
	if ( false === $ok ) {
		wp_send_json_error( array( 'message' => 'No pudimos generar el código. Intenta de nuevo.' ) );
	}

	$vence         = date_i18n( 'j \d\e F \d\e Y', $expira );
	$msg           = 'Hola, soy ' . $nombre . '. Quiero usar mi código de descuento web ' . $codigo . ' (10 %, vence el ' . $vence . ').';
	$wa_send       = lp_wa_cloud_send_discount( $wa, $nombre, $codigo, $vence );
	$sent_by_api   = ! empty( $wa_send['ok'] );
	$api_configured = lp_wa_cloud_enabled();

	wp_send_json_success(
		array(
			'codigo'        => $codigo,
			'vence'         => $vence,
			'whatsapp_url'  => lp_wa_link( $msg ),
			'sent_by_api'   => $sent_by_api,
			'api_configured' => $api_configured,
			'send_message'  => isset( $wa_send['message'] ) ? $wa_send['message'] : '',
		)
	);
}
add_action( 'wp_ajax_nopriv_lp_generar_descuento', 'lp_ajax_descuento' );
add_action( 'wp_ajax_lp_generar_descuento', 'lp_ajax_descuento' );
