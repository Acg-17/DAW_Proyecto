<?php
/**
 * Funciones auxiliares y de seguridad - HabitaQ
 */

/**
 * Función de escape contra ataques XSS (Cross-Site Scripting)
 *
 * @param mixed $value
 * @return string
 */
function e($value)
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Cálculo de tarifas de folletos publicitarios
 *
 * Tarifas base:
 * - Coste procesamiento y envío base: 10.00 €
 * - Menos de 5 páginas (< 5): 2.00 € / pág
 * - Entre 5 y 10 páginas (5 a 10): 1.80 € / pág
 * - Más de 10 páginas (> 10): 1.60 € / pág
 * - Fotos por página: 3 fotos
 * - Blanco y negro: 0.00 € / foto
 * - Color: 0.50 € / foto
 * - Resolución <= 300 dpi: 0.00 € / foto
 * - Resolución > 300 dpi (450-900 dpi): 0.20 € / foto
 *
 * @param int $paginas Número de páginas (1 a 15)
 * @param bool $color Si es a color (true) o blanco y negro (false)
 * @param int $resolucion Resolución en DPI (ej. 150, 300, 450, 600, 900)
 * @param int $copias Número de copias impresas (mínimo 1)
 * @return array Desglose detallado y total
 */
function calcularTarifaFolleto($paginas = 3, $color = false, $resolucion = 300, $copias = 1)
{
    $paginas = max(1, min(15, (int)$paginas));
    $copias = max(1, min(99, (int)$copias));
    $fotos = $paginas * 3;

    $precioBase = 10.0;
    $costePaginas = 0.0;

    for ($i = 1; $i <= $paginas; $i++) {
        if ($i < 5) {
            $costePaginas += 2.0;
        } elseif ($i <= 10) {
            $costePaginas += 1.8;
        } else {
            $costePaginas += 1.6;
        }
    }

    $extraColorPorFoto = $color ? 0.5 : 0.0;
    $extraDpiPorFoto = ($resolucion > 300) ? 0.2 : 0.0;
    $costeFotos = ($extraColorPorFoto + $extraDpiPorFoto) * $fotos;

    $costeUnitario = $precioBase + $costePaginas + $costeFotos;
    $costeTotal = $costeUnitario * $copias;

    return [
        'paginas'        => $paginas,
        'fotos'          => $fotos,
        'color'          => $color,
        'resolucion'     => $resolucion,
        'copias'         => $copias,
        'precioBase'     => $precioBase,
        'costePaginas'   => $costePaginas,
        'costeFotos'     => $costeFotos,
        'costeUnitario'  => $costeUnitario,
        'costeTotal'     => $costeTotal
    ];
}

/**
 * Inicia la sesión PHP si aún no se ha iniciado.
 */
function iniciarSesionSegura()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Busca los datos de un usuario por su nombre de usuario en datos_usuarios.php.
 *
 * @param string $login
 * @return array|null
 */
function buscarUsuarioPorLogin($login)
{
    if (empty($login)) {
        return null;
    }
    $usuarios = require(__DIR__ . '/datos_usuarios.php');
    foreach ($usuarios as $u) {
        if (strcasecmp($u['usuario'], $login) === 0) {
            return $u;
        }
    }
    return null;
}

/**
 * Genera el saludo dinámico según la franja horaria del servidor.
 * Franjas horarias estrictas:
 * - De 06:00 a 11:59: "Buenos días, Pepito."
 * - De 12:00 a 15:59: "Hola, Pepito."
 * - De 16:00 a 19:59: "Buenas tardes, Pepito."
 * - De 20:00 a 05:59: "Buenas noches, Pepito."
 *
 * @param string $nombre
 * @return string
 */
function obtenerSaludoHorario($nombre = 'Usuario')
{
    $hora = (int)date('G');    // 0 a 23
    $minuto = (int)date('i');  // 0 a 59
    $minutosTotales = $hora * 60 + $minuto;

    // 06:00 (360) a 11:59 (719)
    if ($minutosTotales >= 360 && $minutosTotales <= 719) {
        return 'Buenos días, ' . e($nombre) . '.';
    }
    // 12:00 (720) a 15:59 (959)
    if ($minutosTotales >= 720 && $minutosTotales <= 959) {
        return 'Hola, ' . e($nombre) . '.';
    }
    // 16:00 (960) a 19:59 (1199)
    if ($minutosTotales >= 960 && $minutosTotales <= 1199) {
        return 'Buenas tardes, ' . e($nombre) . '.';
    }
    // 20:00 a 05:59
    return 'Buenas noches, ' . e($nombre) . '.';
}



function guardarFlashdata($clave, $valor)
{
    iniciarSesionSegura();
    $_SESSION['_flashdata'][$clave] = $valor;
}

function consumirFlashdata($clave, $predeterminado = null)
{
    iniciarSesionSegura();
    if (!isset($_SESSION['_flashdata']) || !array_key_exists($clave, $_SESSION['_flashdata'])) {
        return $predeterminado;
    }
    $valor = $_SESSION['_flashdata'][$clave];
    unset($_SESSION['_flashdata'][$clave]);
    if (empty($_SESSION['_flashdata'])) {
        unset($_SESSION['_flashdata']);
    }
    return $valor;
}


function obtenerConfigBD()
{
    $ruta = __DIR__ . '/config.ini';
    if (!is_readable($ruta)) {
        return null;
    }
    $config = parse_ini_file($ruta, true);
    return (is_array($config) && isset($config['DB'])) ? $config['DB'] : null;
}

function rutaAlmacenTokensRecordar()
{
    $dirLocal = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dirLocal)) {
        @mkdir($dirLocal, 0750, true);
    }
    if (is_dir($dirLocal) && is_writable($dirLocal)) {
        return $dirLocal . DIRECTORY_SEPARATOR . 'habitaq_recordar.json';
    }
    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR .
        'habitaq_recordar_' . hash('sha256', __DIR__) . '.json';
}

function modificarAlmacenTokensRecordar($callback)
{
    $ruta = rutaAlmacenTokensRecordar();
    $archivo = fopen($ruta, 'c+');
    if ($archivo === false) {
        return null;
    }
    @chmod($ruta, 0600);

    flock($archivo, LOCK_EX);
    rewind($archivo);
    $contenido = stream_get_contents($archivo);
    $tokens = json_decode($contenido ?: '{}', true);
    if (!is_array($tokens)) {
        $tokens = [];
    }

    $resultado = $callback($tokens);

    rewind($archivo);
    ftruncate($archivo, 0);
    fwrite($archivo, json_encode($tokens, JSON_UNESCAPED_UNICODE));
    fflush($archivo);
    flock($archivo, LOCK_UN);
    fclose($archivo);

    return $resultado;
}

function crearTokenRecordar($usuario)
{
    $token = bin2hex(random_bytes(32));
    $expira = time() + 90 * 24 * 60 * 60;

    modificarAlmacenTokensRecordar(function (&$tokens) use ($token, $usuario, $expira) {
        foreach ($tokens as $hash => $datos) {
            if (!is_array($datos) || ($datos['expira'] ?? 0) <= time()) {
                unset($tokens[$hash]);
            }
        }
        $tokens[hash('sha256', $token)] = [
            'usuario' => $usuario,
            'expira' => $expira,
            'ultima_visita' => date('d/m/Y \a \l\a\s H:i')
        ];
    });

    return ['token' => $token, 'expira' => $expira];
}

function revocarTokenRecordar($token)
{
    if (!is_string($token) || $token === '') {
        return;
    }

    modificarAlmacenTokensRecordar(function (&$tokens) use ($token) {
        unset($tokens[hash('sha256', $token)]);
    });
}

function restaurarUsuarioRecordado()
{
    iniciarSesionSegura();

    if (!empty($_SESSION['usuario'])) {
        return true;
    }

    $token = $_COOKIE['habitaq_recordar'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return false;
    }

    $datosToken = modificarAlmacenTokensRecordar(function (&$tokens) use ($token) {
        $ahora = time();
        foreach ($tokens as $hash => $datos) {
            if (!is_array($datos) || ($datos['expira'] ?? 0) <= $ahora) {
                unset($tokens[$hash]);
            }
        }

        $hash = hash('sha256', $token);
        if (!isset($tokens[$hash])) {
            return null;
        }

        $datos = $tokens[$hash];
        $tokens[$hash]['ultima_visita'] = date('d/m/Y \a \l\a\s H:i');
        return $datos;
    });

    if (!is_array($datosToken)) {
        return false;
    }

    $usuario = buscarUsuarioPorLogin($datosToken['usuario'] ?? '');
    if ($usuario === null) {
        revocarTokenRecordar($token);
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['usuario'] = $usuario['usuario'];
    $_SESSION['nombre'] = $usuario['nombre'];
    $_SESSION['estilo'] = $usuario['estilo'] ?? 'variables.css';
    $_SESSION['ultima_visita_recordada'] = $datosToken['ultima_visita'] ?? '';

    return true;
}

function opcionesCookieRecordar($expira)
{
    return [
        'expires' => $expira,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ];
}

function obtenerUltimosAnuncios()
{
    if (empty($_COOKIE['habitaq_ultimos_anuncios'])) {
        return [];
    }

    $ids = json_decode($_COOKIE['habitaq_ultimos_anuncios'], true);
    if (!is_array($ids)) {
        return [];
    }

    $ids = array_values(array_unique(array_filter($ids, function ($id) {
        return filter_var($id, FILTER_VALIDATE_INT) !== false && (int)$id > 0;
    })));

    return array_slice(array_map('intval', $ids), 0, 4);
}

function registrarAnuncioVisitado($id)
{
    $id = (int)$id;
    if ($id < 1) {
        return;
    }

    $ids = obtenerUltimosAnuncios();
    $ids = array_values(array_diff($ids, [$id]));
    array_unshift($ids, $id);
    $ids = array_slice($ids, 0, 4);

    $opciones = [
        'expires' => time() + 7 * 24 * 60 * 60,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ];
    setcookie('habitaq_ultimos_anuncios', json_encode($ids), $opciones);
    $_COOKIE['habitaq_ultimos_anuncios'] = json_encode($ids);
}

function obtenerDatosAnuncio($id)
{
    static $anuncios = null;
    if ($anuncios === null) {
        $anuncios = require(__DIR__ . '/datos_anuncios.php');
    }
    return ((int)$id % 2 === 0) ? $anuncios['par'] : $anuncios['impar'];
}
