<?php
/**
 * Pruebas de la configuración del cotizador de avisos y letras 3D.
 * Verifica que la configuración inicial sea válida y que el validador rechace los errores comunes.
 *
 * Ejecutar: php tests/avisos.test.php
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

$base = json_decode(file_get_contents(LP_DIR . '/assets/data/cotizador-avisos.json'), true);
if (!is_array($base)) {
    echo "FAIL No se pudo leer assets/data/cotizador-avisos.json\n";
    exit(1);
}

$ok = 0;
$fail = 0;

function lp_test_avisos_clonar($valor) {
    return json_decode(json_encode($valor), true);
}

function lp_test_avisos_caso($nombre, $cfg, $debe_ser_valido) {
    global $ok, $fail;
    $errores = lp_validar_cotizador_avisos($cfg);
    $es_valido = empty($errores);
    $paso = $debe_ser_valido ? $es_valido : !$es_valido;
    if ($paso) {
        $ok++;
        echo "OK   {$nombre}\n";
    } else {
        $fail++;
        echo "FAIL {$nombre}\n";
        if ($debe_ser_valido) {
            echo "     esperado válido, errores:\n";
            foreach ($errores as $e) echo "       - {$e}\n";
        } else {
            echo "     esperado inválido, pero pasó la validación.\n";
        }
    }
}

/* ---------- Configuración inicial ---------- */
lp_test_avisos_caso('Configuración inicial válida', $base, true);

$cfg = lp_test_avisos_clonar($base);
echo empty($cfg['modalidades'][0]['base']['minimo_facturable_m2']) || 0.5 !== (float) $cfg['modalidades'][0]['base']['minimo_facturable_m2']
    ? "FAIL El mínimo facturable inicial no es 0,5 m²\n" : "OK   Mínimo facturable inicial = 0,5 m²\n";
if (0.5 !== (float) $cfg['modalidades'][0]['base']['minimo_facturable_m2']) $fail++; else $ok++;

$aviso = isset($cfg['textos']['aviso']) ? $cfg['textos']['aviso'] : '';
$aviso_esperado = 'Estos precios son de referencia: pueden variar y necesitan verificación por parte de un asesor antes de producir.';
echo $aviso === $aviso_esperado ? "OK   Aviso obligatorio presente\n" : "FAIL Falta el aviso obligatorio exacto\n";
if ($aviso === $aviso_esperado) $ok++; else $fail++;

/* ---------- Errores que debe rechazar ---------- */
$cfg = lp_test_avisos_clonar($base);
$cfg['version'] = 2;
lp_test_avisos_caso('Rechaza versión distinta', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
$cfg['esquema'] = 'otro-esquema';
lp_test_avisos_caso('Rechaza esquema distinto', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
$cfg['opciones'][] = $cfg['opciones'][0];
lp_test_avisos_caso('Rechaza opción repetida', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
foreach ($cfg['opciones'] as &$o) {
    if ('caja_metalica' === $o['id']) {
        $o['valor'] = 100000;
    }
}
unset($o);
lp_test_avisos_caso('Rechaza opción pendiente con valor', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
unset($cfg['textos']['aviso']);
lp_test_avisos_caso('Rechaza aviso obligatorio faltante', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
$cfg['opciones'][0]['grupo'] = 'grupo_que_no_existe';
lp_test_avisos_caso('Rechaza grupo inexistente', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
$cfg['modalidades'][0]['base']['minimo_facturable_m2'] = 0;
lp_test_avisos_caso('Rechaza mínimo facturable en cero', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
$cfg['modalidades'][1]['orden'] = $cfg['modalidades'][0]['orden'];
lp_test_avisos_caso('Rechaza orden de modalidad repetido', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
foreach ($cfg['modalidades'] as &$m) {
    if ('letras3d' === $m['id']) {
        $m['base']['escalones'][0]['hasta_cm'] = 999;
    }
}
unset($m);
lp_test_avisos_caso('Rechaza escalones desordenados', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
$cfg['opciones'][] = array(
    'id'          => 'segundo_multiplicador',
    'etiqueta'    => 'Segundo multiplicador',
    'grupo'       => 'doble_cara',
    'modo_cobro'  => 'multiplicador',
    'valor'       => 1.2,
    'aplica_a'    => array('letras3d'),
);
lp_test_avisos_caso('Rechaza dos multiplicadores en letras', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
foreach ($cfg['opciones'] as &$o) {
    if ('panaflex_sin_laminar' === $o['id']) {
        unset($o['por_defecto']);
        $o['modo_cobro'] = 'fijo';
        $o['valor'] = 1000;
    }
}
unset($o);
lp_test_avisos_caso('Rechaza grupo único sin opción por defecto', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
foreach ($cfg['opciones'] as &$o) {
    if ('panaflex_laminado' === $o['id']) {
        $o['modo_cobro'] = 'porcentaje';
        $o['valor'] = 150;
    }
}
unset($o);
lp_test_avisos_caso('Rechaza porcentaje mayor que 100', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
$cfg['opciones'][0]['visible_si'] = array('campo' => 'campo_que_no_existe', 'en' => array('x'));
lp_test_avisos_caso('Rechaza condición con referencia inexistente', $cfg, false);

$cfg = lp_test_avisos_clonar($base);
foreach ($cfg['opciones'] as &$o) {
    if ('tubo_led' === $o['id']) {
        $o['aplica_a'] = array('letras3d');
    }
}
unset($o);
lp_test_avisos_caso('Rechaza opción aplicada a modalidad fuera del grupo', $cfg, false);

echo "\nResultado: {$ok} OK, {$fail} FAIL\n";
exit($fail ? 1 : 0);
