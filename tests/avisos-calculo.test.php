<?php
/**
 * Pruebas de cálculo de cajas de luz y letras 3D (casos 1 a 20 del documento).
 * También revisa que los productos existentes sigan dando el mismo total.
 *
 * Ejecutar: php tests/avisos-calculo.test.php
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}
if (!defined('LP_DIR')) {
    define('LP_DIR', dirname(__DIR__));
}
if (!function_exists('add_action')) { function add_action($hook, $cb, $prio = 10, $args = 1) {} }
if (!function_exists('add_filter')) { function add_filter($hook, $cb, $prio = 10, $args = 1) {} }
if (!function_exists('register_activation_hook')) { function register_activation_hook($file, $cb) {} }
if (!function_exists('get_option')) { function get_option($name, $default = false) { return $default; } }
if (!function_exists('sanitize_key')) { function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); } }
if (!function_exists('sanitize_text_field')) { function sanitize_text_field($str) { return trim(strip_tags((string) $str)); } }
if (!function_exists('wp_unslash')) { function wp_unslash($value) { return $value; } }

require_once LP_DIR . '/inc/quote.php';
require_once LP_DIR . '/inc/avisos.php';

$base_caja = array(
    'estructura_caja' => 'marco_tubo_cuadrado',
    'caras_caja'      => 'panaflex_sin_laminar',
    'iluminacion_caja' => 'tubo_led',
    'forma_caja'      => 'forma_rectangular',
);
$base_letras = array(
    'estructura_letras' => 'bastidor_letras',
    'frontal_letras'    => 'opal_brillante',
    'canto_letras'      => 'canto_termoformado',
);

function lp_test_aviso_op($cambios = array()) {
    global $base_caja;
    return array_merge($base_caja, $cambios);
}

function lp_test_letras_op($cambios = array()) {
    global $base_letras;
    return array_merge($base_letras, $cambios);
}

$casos = array(
    array(
        'n' => '1. Caja 100×100 base',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op()),
        'total' => 390000,
    ),
    array(
        'n' => '2. Caja 100×100 + doble cara',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('doble_cara' => true))),
        'total' => 450000,
    ),
    array(
        'n' => '3. Caja 100×100 + panaflex laminado',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('caras_caja' => 'panaflex_laminado'))),
        'total' => 420000,
    ),
    array(
        'n' => '4. Caja 100×100 + banner sin laminar',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('caras_caja' => 'banner_sin_laminar'))),
        'total' => 380000,
    ),
    array(
        'n' => '5. Letras 4 × 20 cm base',
        'entrada' => array('producto' => 'letras3d', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 20, 'opciones' => lp_test_letras_op()),
        'total' => 500000,
    ),
    array(
        'n' => '6. Letras + caja acrílica',
        'entrada' => array('producto' => 'letras3d', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 20, 'opciones' => lp_test_letras_op(array('estructura_letras' => 'caja_acrilica_letras'))),
        'total' => 700000,
    ),
    array(
        'n' => '7. Letras + alucobond',
        'entrada' => array('producto' => 'letras3d', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 20, 'opciones' => lp_test_letras_op(array('estructura_letras' => 'alucobond_letras'))),
        'total' => 700000,
    ),
    array(
        'n' => '8. Letras + doble cara',
        'entrada' => array('producto' => 'letras3d', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 20, 'opciones' => lp_test_letras_op(array('doble_cara' => true))),
        'total' => 850000,
    ),
    array(
        'n' => '9a. Pendón 80×200',
        'entrada' => array('producto' => 'pendon', 'ancho' => 80, 'alto' => 200, 'cantidad' => 1, 'material' => 'frontlit13', 'acabados' => array()),
        'total' => 56000,
    ),
    array(
        'n' => '9b. Vinilo 100×100 ×4 con laminado',
        'entrada' => array('producto' => 'vinilo', 'ancho' => 100, 'alto' => 100, 'cantidad' => 4, 'material' => 'mate', 'acabados' => array('laminado')),
        'total' => 244000,
    ),
    array(
        'n' => '9c. Pasacalle 500×100 con refuerzo',
        'entrada' => array('producto' => 'pasacalle', 'ancho' => 500, 'alto' => 100, 'cantidad' => 1, 'material' => 'frontlit13', 'acabados' => array('refuerzo')),
        'total' => 187000,
    ),
    array(
        'n' => '10. Caja 100×100 con caja metálica pendiente',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('estructura_caja' => 'caja_metalica'))),
        'total' => null,
    ),
    array(
        'n' => '11. Caja 50×50 (mínimo 0,5 m²)',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 50, 'alto' => 50, 'cantidad' => 1, 'opciones' => lp_test_aviso_op()),
        'total' => 195000,
    ),
    array(
        'n' => '11b. Caja 50×50 + laminado (mínimo 0,5 m²)',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 50, 'alto' => 50, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('caras_caja' => 'panaflex_laminado'))),
        'total' => 210000,
    ),
    array(
        'n' => '12. Caja 200×100 base',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 200, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op()),
        'total' => 780000,
    ),
    array(
        'n' => '13. Caja 100×100 + banner laminado',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('caras_caja' => 'banner_laminado'))),
        'total' => 410000,
    ),
    array(
        'n' => '14. Caja + panaflex laminado + doble cara',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('caras_caja' => 'panaflex_laminado', 'doble_cara' => true))),
        'total' => 510000,
    ),
    array(
        'n' => '15. Letras + caja acrílica + doble cara',
        'entrada' => array('producto' => 'letras3d', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 20, 'opciones' => lp_test_letras_op(array('estructura_letras' => 'caja_acrilica_letras', 'doble_cara' => true))),
        'total' => 1190000,
    ),
    array(
        'n' => '16. Letras 4 × 30 cm (pendiente)',
        'entrada' => array('producto' => 'letras3d', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 30, 'opciones' => lp_test_letras_op()),
        'total' => null,
    ),
    array(
        'n' => '17. Caja + diseño gráfico',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'diseno' => true, 'opciones' => lp_test_aviso_op()),
        'total' => 440000,
    ),
    array(
        'n' => '18. Caja + instalación',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op()),
        'total' => 390000,
    ),
    array(
        'n' => '19. Caja 100×100 ×2',
        'entrada' => array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 2, 'opciones' => lp_test_aviso_op()),
        'total' => 780000,
    ),
    array(
        'n' => '20. Letras + sin base (pendiente)',
        'entrada' => array('producto' => 'letras3d', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 20, 'opciones' => lp_test_letras_op(array('estructura_letras' => 'sin_base_letras'))),
        'total' => null,
    ),
);

$ok = 0;
$fail = 0;
foreach ($casos as $caso) {
    $r = lp_calcular($caso['entrada']);
    $total = isset($r['total']) ? $r['total'] : null;
    $pendiente = !empty($r['requiere_cotizacion']);
    if (null === $caso['total']) {
        $paso = !empty($r['ok']) && $pendiente && null === $total;
    } else {
        $paso = !empty($r['ok']) && !$pendiente && $total === $caso['total'];
    }
    if ($paso) {
        $ok++;
        echo "OK   {$caso['n']} = " . (null === $total ? 'pendiente' : '$' . number_format($total, 0, ',', '.')) . "\n";
    } else {
        $fail++;
        echo "FAIL {$caso['n']}\n";
        echo '     esperado: ' . (null === $caso['total'] ? 'pendiente' : $caso['total']) . "\n";
        echo '     obtenido: ' . (null === $total ? 'pendiente' : $total) . "\n";
        if (!empty($r['error'])) echo '     error: ' . $r['error'] . "\n";
        if (!empty($r['motivos_pendiente'])) echo '     motivos: ' . implode(', ', $r['motivos_pendiente']) . "\n";
    }
}

/* El diseño gráfico de avisos en acrílico tiene valor fijo de $50.000. */
$r = lp_calcular(array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'diseno' => true, 'opciones' => lp_test_aviso_op()));
$tiene_linea = false;
foreach (($r['lineas'] ?? array()) as $l) { if ('diseno' === ($l['id'] ?? '')) { $tiene_linea = 50000 === (int) $l['valor']; } }
$sin_aviso_diseno = empty($r['avisos']) || false === strpos(implode(' ', $r['avisos']), 'se cotiza según la complejidad');
echo ($tiene_linea && $sin_aviso_diseno) ? "OK   17b. Diseño gráfico suma $50.000\n" : "FAIL 17b. Diseño gráfico no suma $50.000\n";
($tiene_linea && $sin_aviso_diseno) ? $ok++ : $fail++;

$r = lp_calcular(array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op()));
$tiene_linea = false;
foreach (($r['lineas'] ?? array()) as $l) { if ('diseno' === ($l['id'] ?? '')) { $tiene_linea = true; } }
echo !$tiene_linea ? "OK   17c. Sin diseño no se cobra\n" : "FAIL 17c. Se cobró diseño sin marcarlo\n";
!$tiene_linea ? $ok++ : $fail++;

$r = lp_calcular(array('producto' => 'letras3d', 'cantidad' => 1, 'cantidad_letras' => 4, 'alto_letras_cm' => 20, 'opciones' => lp_test_letras_op()));
$letras_sin_medidas = !empty($r['ok']) && 500000 === (isset($r['total']) ? $r['total'] : null) && '' === $r['medidas'] && 0 === $r['area'];
echo $letras_sin_medidas ? "OK   Letras 3D sin ancho/alto del aviso\n" : "FAIL Letras 3D exige medidas que no usa\n";
$letras_sin_medidas ? $ok++ : $fail++;

/* El resumen y el detalle guardado describen el desglose y los pendientes. */
$r = lp_calcular(array('producto' => 'cajaluminosa', 'ancho' => 100, 'alto' => 100, 'cantidad' => 1, 'opciones' => lp_test_aviso_op(array('estructura_caja' => 'caja_metalica'))));
$resumen = lp_resumen_texto($r);
$resumen_ok = false !== strpos($resumen, 'Requiere cotización con un asesor') && false !== strpos($resumen, 'Pendiente:');
$detalle = lp_detalle_texto(json_encode($r, JSON_UNESCAPED_UNICODE));
$detalle_ok = false !== strpos($detalle, 'Caja metálica') && false !== strpos($detalle, 'Requiere cotización con un asesor');
echo $resumen_ok ? "OK   El resumen avisa cuando falta cotizar\n" : "FAIL El resumen no avisa el pendiente\n";
$resumen_ok ? $ok++ : $fail++;
echo $detalle_ok ? "OK   El detalle guardado se puede leer\n" : "FAIL El detalle guardado no se puede leer\n";
$detalle_ok ? $ok++ : $fail++;

/* Vinilo: el laminado mate y el brillante son excluyentes; nunca se cobran dos veces. */
$r = lp_calcular(array('producto' => 'vinilo', 'ancho' => 100, 'alto' => 100, 'cantidad' => 4, 'material' => 'mate', 'acabados' => array('laminado', 'laminado_brillante')));
$vinilo_doble = !empty($r['ok']) && 244000 === (isset($r['total']) ? $r['total'] : null) && 1 === count($r['acabados_det']);
echo $vinilo_doble ? "OK   Vinilo no cobra mate y brillante al mismo tiempo\n" : "FAIL Vinilo cobró los dos laminados\n";
$vinilo_doble ? $ok++ : $fail++;

/* Una instalación vieja recibe el laminado brillante sin perder el valor editado del mate. */
$guardados = array(
    'vinilo' => array(
        'acabados' => array(
            array('id' => 'laminado', 'nombre' => 'Laminado', 'valor' => 28000, 'tipo' => 'm2'),
            array('id' => 'contorno', 'nombre' => 'Corte de contorno', 'valor' => 20000, 'tipo' => 'm2'),
        ),
    ),
);
$norm = lp_normalizar_precios($guardados);
$mate = null;
$brillante = null;
foreach ($norm['vinilo']['acabados'] as $a) {
    if ('laminado' === $a['id']) { $mate = $a; }
    if ('laminado_brillante' === $a['id']) { $brillante = $a; }
}
$norm_ok = is_array($mate) && is_array($brillante)
    && 'Laminado mate' === $mate['nombre']
    && 28000.0 === (float) $mate['valor']
    && 'Laminado brillante' === $brillante['nombre']
    && 28000.0 === (float) $brillante['valor']
    && 'm2' === $brillante['tipo'];
echo $norm_ok ? "OK   El precio viejo recibe el laminado brillante sin perder valores\n" : "FAIL La normalización del vinilo perdió valores\n";
$norm_ok ? $ok++ : $fail++;

echo "\nResultado: {$ok} OK, {$fail} FAIL\n";
exit($fail ? 1 : 0);
