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
 * Busca los datos de un usuario por su nombre de usuario.
 * Consulta primero la tabla Usuarios en MySQL/MariaDB y usa datos_usuarios.php como respaldo.
 *
 * @param string $login
 * @return array|null
 */
function buscarUsuarioPorLogin($login)
{
    if (empty($login)) {
        return null;
    }

    $db = obtenerConexionBD();
    if ($db) {
        try {
            $stmt = $db->prepare("
                SELECT u.IdUsuario, u.NomUsuario, u.Clave, u.Email, u.Sexo, u.FNacimiento,
                       u.Ciudad, u.Pais AS PaisId, u.Foto, u.FRegistro, u.Estilo AS EstiloId,
                       p.NomPais, e.Fichero AS EstiloFichero, e.Nombre AS EstiloNombre
                FROM Usuarios u
                LEFT JOIN Paises p ON u.Pais = p.IdPais
                LEFT JOIN Estilos e ON u.Estilo = e.IdEstilo
                WHERE u.NomUsuario = ?
                LIMIT 1
            ");
            $stmt->bind_param('s', $login);
            $stmt->execute();
            $res = $stmt->get_result();
            $fila = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            if ($fila) {
                $mapaSexo = [
                    1 => 'Hombre',
                    2 => 'Mujer',
                    3 => 'No binario',
                    4 => 'Prefiero no responder'
                ];
                return [
                    'id'          => (int)$fila['IdUsuario'],
                    'usuario'     => $fila['NomUsuario'],
                    'clave_hash'  => $fila['Clave'],
                    'nombre'      => $fila['NomUsuario'],
                    'email'       => $fila['Email'],
                    'sexo_id'     => (int)$fila['Sexo'],
                    'sexo'        => $mapaSexo[(int)$fila['Sexo']] ?? 'Prefiero no responder',
                    'nacimiento'  => $fila['FNacimiento'],
                    'ciudad'      => $fila['Ciudad'] ?? '',
                    'pais_id'     => $fila['PaisId'] !== null ? (int)$fila['PaisId'] : null,
                    'pais'        => $fila['NomPais'] ?? 'España',
                    'foto'        => $fila['Foto'] ?? '../img/user.png',
                    'fregistro'   => $fila['FRegistro'],
                    'estilo_id'   => (int)$fila['EstiloId'],
                    'estilo'      => $fila['EstiloFichero'] ?? 'variables.css',
                    'fuente_bd'   => true
                ];
            }
            return null;
        } catch (mysqli_sql_exception $e) {
            error_log('Error buscando usuario en BD: ' . $e->getMessage());
        }
    }

    // Respaldo con datos estáticos si la BD no está disponible
    $usuarios = require(__DIR__ . '/datos_usuarios.php');
    foreach ($usuarios as $u) {
        if (strcasecmp($u['usuario'], $login) === 0) {
            $u['fuente_bd'] = false;
            return $u;
        }
    }
    return null;
}

/**
 * Autentica a un usuario comprobando su contraseña contra BD o respaldo estático.
 *
 * @param string $login
 * @param string $password
 * @return array|null
 */
function autenticarUsuario($login, $password)
{
    $usuario = buscarUsuarioPorLogin($login);
    if ($usuario === null) {
        return null;
    }

    if (!empty($usuario['fuente_bd'])) {
        $hash = $usuario['clave_hash'] ?? '';
        if (password_verify($password, $hash)) {
            return $usuario;
        }
        return null;
    }

    if (isset($usuario['password']) && $usuario['password'] === $password) {
        return $usuario;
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
    $id = (int)$id;
    if ($id > 0) {
        $detalle = obtenerDetalleAnuncioBD($id);
        if ($detalle) {
            return [
                'id' => $detalle['IdAnuncio'],
                'titulo' => $detalle['Titulo'],
                'tipoAnuncio' => $detalle['TipoAnuncio'] ?? 'Venta',
                'tipoVivienda' => $detalle['TipoVivienda'] ?? 'Vivienda',
                'precio' => number_format((float)$detalle['Precio'], 2, ',', '.') . ' €',
                'precio_num' => (float)$detalle['Precio'],
                'fecha' => date('d/m/Y', strtotime($detalle['FRegistro'])),
                'ciudad' => $detalle['Ciudad'],
                'pais' => $detalle['NomPais'] ?? 'España',
                'descripcion' => $detalle['Descripcion'] ?? '',
                'superficie' => ($detalle['Superficie'] ?? 100) . ' m²',
                'habitaciones' => $detalle['NHabitaciones'] ?? 3,
                'banos' => $detalle['NBanyos'] ?? 2,
                'planta' => ($detalle['Planta'] ?? 1) . 'ª',
                'anyo' => $detalle['Anyo'] ?? 2020,
                'fotoPrincipal' => $detalle['FPrincipal'] ?? '../img/casa1.png',
                'usuario' => $detalle['NomUsuario'] ?? 'Usuario'
            ];
        }
    }
    static $anuncios = null;
    if ($anuncios === null) {
        $anuncios = require(__DIR__ . '/datos_anuncios.php');
    }
    return ((int)$id % 2 === 0) ? $anuncios['par'] : $anuncios['impar'];
}

/**
 * ============================================================================
 * LÓGICA DE BASE DE DATOS (Práctica 9 - MySQL / MariaDB mediante mysqli)
 * ============================================================================
 */

function obtenerConexionBD()
{
    static $mysqli = null;
    static $intentado = false;
    if ($mysqli !== null) {
        return $mysqli;
    }
    if ($intentado) {
        return null;
    }
    $intentado = true;

    // Verificar que la extensión mysqli esté habilitada en el entorno PHP
    if (!extension_loaded('mysqli') || !function_exists('mysqli_report') || !class_exists('mysqli')) {
        return null;
    }

    $config = obtenerConfigBD();
    if (!$config) {
        return null;
    }

    $host = $config['Server'] ?? 'localhost';
    $usuario = $config['User'] ?? 'root';
    $password = $config['Password'] ?? '';
    $bd = $config['Database'] ?? 'pibd';
    $charset = $config['Charset'] ?? 'utf8mb4';

    // Comprobación rápida de puerto para evitar bloqueos largos si el servidor MySQL no es accesible
    $esLocal = ($host === 'localhost' || $host === '127.0.0.1');
    $socketHost = $esLocal ? '127.0.0.1' : $host;
    $socketTimeout = $esLocal ? 0.15 : 1.0;
    $testSocket = @fsockopen($socketHost, 3306, $errno, $errstr, $socketTimeout);
    if (!$testSocket) {
        return null;
    }
    fclose($testSocket);

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $mysqli = new mysqli($host, $usuario, $password, $bd);
        $mysqli->set_charset($charset);
        return $mysqli;
    } catch (mysqli_sql_exception $e) {
        // En XAMPP local por defecto el usuario es root sin contraseña
        if ($esLocal && $usuario !== 'root') {
            try {
                $mysqli = new mysqli($host, 'root', '', $bd);
                $mysqli->set_charset($charset);
                return $mysqli;
            } catch (mysqli_sql_exception $e2) {
                // Servidor MySQL no disponible o base de datos aún no creada
            }
        }
        return null;
    }
}

function obtenerPaisesBD()
{
    $db = obtenerConexionBD();
    if (!$db) {
        return [
            ['IdPais' => 1, 'NomPais' => 'Alemania'],
            ['IdPais' => 2, 'NomPais' => 'Andorra'],
            ['IdPais' => 3, 'NomPais' => 'Argentina'],
            ['IdPais' => 4, 'NomPais' => 'Bélgica'],
            ['IdPais' => 5, 'NomPais' => 'España'],
            ['IdPais' => 6, 'NomPais' => 'Estados Unidos'],
            ['IdPais' => 7, 'NomPais' => 'Francia'],
            ['IdPais' => 8, 'NomPais' => 'Italia'],
            ['IdPais' => 9, 'NomPais' => 'Portugal'],
            ['IdPais' => 10, 'NomPais' => 'Reino Unido']
        ];
    }
    try {
        $res = $db->query("SELECT IdPais, NomPais FROM Paises ORDER BY NomPais ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo países: ' . $e->getMessage());
        return [];
    }
}

function obtenerTiposAnunciosBD()
{
    $db = obtenerConexionBD();
    if (!$db) {
        return [
            ['IdTAnuncio' => 1, 'NomTAnuncio' => 'Venta'],
            ['IdTAnuncio' => 2, 'NomTAnuncio' => 'Alquiler']
        ];
    }
    try {
        $res = $db->query("SELECT IdTAnuncio, NomTAnuncio FROM TiposAnuncios ORDER BY IdTAnuncio ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo tipos de anuncios: ' . $e->getMessage());
        return [];
    }
}

function obtenerTiposViviendasBD()
{
    $db = obtenerConexionBD();
    if (!$db) {
        return [
            ['IdTVivienda' => 1, 'NomTVivienda' => 'Obra nueva'],
            ['IdTVivienda' => 2, 'NomTVivienda' => 'Vivienda'],
            ['IdTVivienda' => 3, 'NomTVivienda' => 'Oficina'],
            ['IdTVivienda' => 4, 'NomTVivienda' => 'Local'],
            ['IdTVivienda' => 5, 'NomTVivienda' => 'Garaje']
        ];
    }
    try {
        $res = $db->query("SELECT IdTVivienda, NomTVivienda FROM TiposViviendas ORDER BY IdTVivienda ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo tipos de viviendas: ' . $e->getMessage());
        return [];
    }
}

function obtenerUltimosAnunciosBD($limite = 5)
{
    $limite = (int)$limite;
    if ($limite <= 0) {
        $limite = 5;
    }

    $db = obtenerConexionBD();
    if (!$db) {
        return [
            [
                'IdAnuncio' => 9,
                'Titulo' => 'Vivienda de obra nueva en Roma',
                'FPrincipal' => '../img/casa4.png',
                'Alternativo' => 'Vivienda unifamiliar de obra nueva con jardín',
                'Precio' => 365000,
                'Ciudad' => 'Roma',
                'NomPais' => 'Italia',
                'FRegistro' => '2026-10-03 19:15:00'
            ],
            [
                'IdAnuncio' => 8,
                'Titulo' => 'Plaza de garaje doble en centro',
                'FPrincipal' => '../img/casa3.png',
                'Alternativo' => 'Plaza de garaje amplia en sótano con acceso fácil',
                'Precio' => 24500,
                'Ciudad' => 'Lisboa',
                'NomPais' => 'Portugal',
                'FRegistro' => '2026-10-01 08:50:00'
            ],
            [
                'IdAnuncio' => 7,
                'Titulo' => 'Local comercial en zona peatonal',
                'FPrincipal' => '../img/casa2.png',
                'Alternativo' => 'Local comercial a pie de calle con escaparate',
                'Precio' => 1600,
                'Ciudad' => 'París',
                'NomPais' => 'Francia',
                'FRegistro' => '2026-09-29 15:00:00'
            ],
            [
                'IdAnuncio' => 6,
                'Titulo' => 'Oficina luminosa en centro financiero',
                'FPrincipal' => '../img/casa1.png',
                'Alternativo' => 'Oficina diáfana con grandes ventanales en avenida',
                'Precio' => 1100,
                'Ciudad' => 'Alicante',
                'NomPais' => 'España',
                'FRegistro' => '2026-09-27 11:10:00'
            ],
            [
                'IdAnuncio' => 5,
                'Titulo' => 'Dúplex de diseño',
                'FPrincipal' => '../img/casa5.png',
                'Alternativo' => 'Salón luminoso de dúplex de diseño contemporáneo',
                'Precio' => 1450,
                'Ciudad' => 'Barcelona',
                'NomPais' => 'España',
                'FRegistro' => '2026-09-25 18:40:00'
            ]
        ];
    }

    try {
        $stmt = $db->prepare("
            SELECT a.IdAnuncio, a.Titulo, a.FPrincipal, a.Alternativo, a.Precio, a.Ciudad, a.FRegistro,
                   p.NomPais, tv.NomTVivienda, ta.NomTAnuncio
            FROM Anuncios a
            JOIN Paises p ON a.Pais = p.IdPais
            JOIN TiposViviendas tv ON a.TVivienda = tv.IdTVivienda
            JOIN TiposAnuncios ta ON a.TAnuncio = ta.IdTAnuncio
            ORDER BY a.FRegistro DESC
            LIMIT ?
        ");
        $stmt->bind_param('i', $limite);
        $stmt->execute();
        $res = $stmt->get_result();
        $anuncios = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $anuncios;
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo últimos anuncios BD: ' . $e->getMessage());
        return [];
    }
}

function obtenerCatalogoRespaldoAnuncios()
{
    return [
        1 => [
            'IdAnuncio' => 1, 'Titulo' => 'Casa moderna con jardín', 'Precio' => 285000.00,
            'Descripcion' => 'Casa moderna y luminosa, completamente equipada, con amplios espacios interiores, jardín privado y excelente distribución en zona residencial tranquila.',
            'Ciudad' => 'Valencia', 'NomPais' => 'España', 'TipoVivienda' => 'Vivienda', 'TipoAnuncio' => 'Venta',
            'Superficie' => 180.00, 'NHabitaciones' => 3, 'NBanyos' => 2, 'Planta' => 2, 'Anyo' => 2020,
            'FPrincipal' => '../img/casa1.png', 'Alternativo' => 'Fachada exterior de casa moderna con jardín privado',
            'FRegistro' => '2026-09-15 10:00:00', 'UsuarioId' => 2, 'NomUsuario' => 'Antonio', 'EmailVendedor' => 'antonio@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 1, 'Titulo' => 'Jardín trasero', 'Foto' => '../img/casa2.png', 'Alternativo' => 'Jardín trasero con césped y zona de descanso'],
                ['IdFoto' => 2, 'Titulo' => 'Salón principal', 'Foto' => '../img/casa3.png', 'Alternativo' => 'Salón principal amplio con iluminación natural'],
            ],
        ],
        2 => [
            'IdAnuncio' => 2, 'Titulo' => 'Chalet exclusivo junto al mar', 'Precio' => 420000.00,
            'Descripcion' => 'Chalet mediterráneo con vistas panorámicas a la costa, acabados de primera calidad, piscina privada y acceso directo a calas.',
            'Ciudad' => 'Alicante', 'NomPais' => 'España', 'TipoVivienda' => 'Vivienda', 'TipoAnuncio' => 'Venta',
            'Superficie' => 250.00, 'NHabitaciones' => 4, 'NBanyos' => 3, 'Planta' => 0, 'Anyo' => 2022,
            'FPrincipal' => '../img/casa2.png', 'Alternativo' => 'Vista frontal de chalet exclusivo junto al mar',
            'FRegistro' => '2026-09-18 12:20:00', 'UsuarioId' => 1, 'NomUsuario' => 'Pau', 'EmailVendedor' => 'pau@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 3, 'Titulo' => 'Piscina exterior', 'Foto' => '../img/casa1.png', 'Alternativo' => 'Piscina privada rodeada de terraza solárium'],
                ['IdFoto' => 4, 'Titulo' => 'Porche cubierto', 'Foto' => '../img/casa4.png', 'Alternativo' => 'Porche cubierto con mobiliario de exterior'],
            ],
        ],
        3 => [
            'IdAnuncio' => 3, 'Titulo' => 'Casa rural de montaña', 'Precio' => 950.00,
            'Descripcion' => 'Acogedora vivienda rústica en alquiler de larga temporada, con chimenea, terraza orientada al sur y vistas a la sierra.',
            'Ciudad' => 'Granada', 'NomPais' => 'España', 'TipoVivienda' => 'Vivienda', 'TipoAnuncio' => 'Alquiler',
            'Superficie' => 140.00, 'NHabitaciones' => 3, 'NBanyos' => 1, 'Planta' => 0, 'Anyo' => 1998,
            'FPrincipal' => '../img/casa3.png', 'Alternativo' => 'Casa rural rodeada de pinos en zona de montaña',
            'FRegistro' => '2026-09-20 17:05:00', 'UsuarioId' => 3, 'NomUsuario' => 'DonPepito', 'EmailVendedor' => 'donpepito@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 5, 'Titulo' => 'Chimenea rústica', 'Foto' => '../img/casa5.png', 'Alternativo' => 'Zona de estar con chimenea de piedra natural'],
            ],
        ],
        4 => [
            'IdAnuncio' => 4, 'Titulo' => 'Ático céntrico con terraza', 'Precio' => 310000.00,
            'Descripcion' => 'Promoción de obra nueva en pleno centro con terraza privada de 40 metros cuadrados, aerotermia y calificación energética A.',
            'Ciudad' => 'Madrid', 'NomPais' => 'España', 'TipoVivienda' => 'Obra nueva', 'TipoAnuncio' => 'Venta',
            'Superficie' => 115.00, 'NHabitaciones' => 2, 'NBanyos' => 2, 'Planta' => 6, 'Anyo' => 2025,
            'FPrincipal' => '../img/casa4.png', 'Alternativo' => 'Ático de obra nueva con amplia terraza urbana',
            'FRegistro' => '2026-09-22 09:30:00', 'UsuarioId' => 4, 'NomUsuario' => 'DonJosé', 'EmailVendedor' => 'donjose@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 6, 'Titulo' => 'Terraza panorámica', 'Foto' => '../img/casa1.png', 'Alternativo' => 'Terraza en planta alta con vistas a la ciudad'],
            ],
        ],
        5 => [
            'IdAnuncio' => 5, 'Titulo' => 'Dúplex de diseño', 'Precio' => 1450.00,
            'Descripcion' => 'Dúplex reformado con doble altura, grandes ventanales, cocina abierta equipada y excelente comunicación con transporte público.',
            'Ciudad' => 'Barcelona', 'NomPais' => 'España', 'TipoVivienda' => 'Vivienda', 'TipoAnuncio' => 'Alquiler',
            'Superficie' => 130.00, 'NHabitaciones' => 3, 'NBanyos' => 2, 'Planta' => 4, 'Anyo' => 2018,
            'FPrincipal' => '../img/casa5.png', 'Alternativo' => 'Salón luminoso de dúplex de diseño contemporáneo',
            'FRegistro' => '2026-09-25 18:40:00', 'UsuarioId' => 1, 'NomUsuario' => 'Pau', 'EmailVendedor' => 'pau@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 7, 'Titulo' => 'Cocina abierta', 'Foto' => '../img/casa2.png', 'Alternativo' => 'Cocina moderna integrada en el salón comedor'],
            ],
        ],
        6 => [
            'IdAnuncio' => 6, 'Titulo' => 'Oficina luminosa en centro financiero', 'Precio' => 1100.00,
            'Descripcion' => 'Espacio de oficina listo para entrar a trabajar, con sala de reuniones acristalada, climatización por conductos y fibra óptica.',
            'Ciudad' => 'Alicante', 'NomPais' => 'España', 'TipoVivienda' => 'Oficina', 'TipoAnuncio' => 'Alquiler',
            'Superficie' => 95.00, 'NHabitaciones' => 2, 'NBanyos' => 1, 'Planta' => 3, 'Anyo' => 2016,
            'FPrincipal' => '../img/casa1.png', 'Alternativo' => 'Oficina diáfana con grandes ventanales en avenida',
            'FRegistro' => '2026-09-27 11:10:00', 'UsuarioId' => 2, 'NomUsuario' => 'Antonio', 'EmailVendedor' => 'antonio@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 8, 'Titulo' => 'Sala de reuniones', 'Foto' => '../img/casa4.png', 'Alternativo' => 'Sala de juntas luminosa con mesa para ocho personas'],
            ],
        ],
        7 => [
            'IdAnuncio' => 7, 'Titulo' => 'Local comercial en zona peatonal', 'Precio' => 1600.00,
            'Descripcion' => 'Local comercial en esquina con amplia fachada acristalada, almacén independiente y salida de humos autorizada.',
            'Ciudad' => 'París', 'NomPais' => 'Francia', 'TipoVivienda' => 'Local', 'TipoAnuncio' => 'Alquiler',
            'Superficie' => 120.00, 'NHabitaciones' => 0, 'NBanyos' => 1, 'Planta' => 0, 'Anyo' => 2010,
            'FPrincipal' => '../img/casa2.png', 'Alternativo' => 'Local comercial a pie de calle con escaparate',
            'FRegistro' => '2026-09-29 15:00:00', 'UsuarioId' => 3, 'NomUsuario' => 'DonPepito', 'EmailVendedor' => 'donpepito@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 9, 'Titulo' => 'Escaparate principal', 'Foto' => '../img/casa5.png', 'Alternativo' => 'Fachada acristalada del local comercial en esquina'],
            ],
        ],
        8 => [
            'IdAnuncio' => 8, 'Titulo' => 'Plaza de garaje doble en centro', 'Precio' => 24500.00,
            'Descripcion' => 'Plaza de garaje cerrada para vehículo grande y motocicleta, con puerta automática y vigilancia 24 horas.',
            'Ciudad' => 'Lisboa', 'NomPais' => 'Portugal', 'TipoVivienda' => 'Garaje', 'TipoAnuncio' => 'Venta',
            'Superficie' => 28.00, 'NHabitaciones' => 0, 'NBanyos' => 0, 'Planta' => -1, 'Anyo' => 2019,
            'FPrincipal' => '../img/casa3.png', 'Alternativo' => 'Plaza de garaje amplia en sótano con acceso fácil',
            'FRegistro' => '2026-10-01 08:50:00', 'UsuarioId' => 4, 'NomUsuario' => 'DonJosé', 'EmailVendedor' => 'donjose@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 11, 'Titulo' => 'Acceso al garaje', 'Foto' => '../img/casa3.png', 'Alternativo' => 'Plaza de garaje amplia en sótano con acceso fácil'],
            ],
        ],
        9 => [
            'IdAnuncio' => 9, 'Titulo' => 'Vivienda de obra nueva en Roma', 'Precio' => 365000.00,
            'Descripcion' => 'Residencia de reciente construcción en barrio tranquilo, materiales sostenibles, garaje privado y patio interior ajardinado.',
            'Ciudad' => 'Roma', 'NomPais' => 'Italia', 'TipoVivienda' => 'Obra nueva', 'TipoAnuncio' => 'Venta',
            'Superficie' => 165.00, 'NHabitaciones' => 3, 'NBanyos' => 2, 'Planta' => 1, 'Anyo' => 2026,
            'FPrincipal' => '../img/casa4.png', 'Alternativo' => 'Vivienda unifamiliar de obra nueva con jardín',
            'FRegistro' => '2026-10-03 19:15:00', 'UsuarioId' => 1, 'NomUsuario' => 'Pau', 'EmailVendedor' => 'pau@habitaq.com',
            'Fotos' => [
                ['IdFoto' => 10, 'Titulo' => 'Patio interior', 'Foto' => '../img/casa3.png', 'Alternativo' => 'Patio ajardinado de la vivienda de obra nueva'],
            ],
        ],
    ];
}

function obtenerDetalleAnuncioBD($idAnuncio)
{
    $idAnuncio = (int)$idAnuncio;
    if ($idAnuncio <= 0) {
        return null;
    }

    $db = obtenerConexionBD();
    if (!$db) {
        $catalogo = obtenerCatalogoRespaldoAnuncios();
        return $catalogo[$idAnuncio] ?? null;
    }

    try {
        $stmt = $db->prepare("
            SELECT a.IdAnuncio, a.Titulo, a.Precio, a.Texto AS Descripcion, a.Ciudad, a.Superficie,
                   a.NHabitaciones, a.NBanyos, a.Planta, a.Anyo, a.FPrincipal, a.Alternativo, a.FRegistro,
                   p.NomPais, tv.NomTVivienda AS TipoVivienda, ta.NomTAnuncio AS TipoAnuncio,
                   u.IdUsuario AS UsuarioId, u.NomUsuario, u.Email AS EmailVendedor
            FROM Anuncios a
            JOIN Paises p ON a.Pais = p.IdPais
            JOIN TiposViviendas tv ON a.TVivienda = tv.IdTVivienda
            JOIN TiposAnuncios ta ON a.TAnuncio = ta.IdTAnuncio
            JOIN Usuarios u ON a.Usuario = u.IdUsuario
            WHERE a.IdAnuncio = ?
            LIMIT 1
        ");
        $stmt->bind_param('i', $idAnuncio);
        $stmt->execute();
        $res = $stmt->get_result();
        $anuncio = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$anuncio) {
            return null;
        }

        $stmtFotos = $db->prepare("
            SELECT IdFoto, Titulo, Foto, Alternativo
            FROM Fotos
            WHERE Anuncio = ?
            ORDER BY IdFoto ASC
        ");
        $stmtFotos->bind_param('i', $idAnuncio);
        $stmtFotos->execute();
        $resFotos = $stmtFotos->get_result();
        $anuncio['Fotos'] = $resFotos ? $resFotos->fetch_all(MYSQLI_ASSOC) : [];
        $stmtFotos->close();

        return $anuncio;
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo detalle de anuncio BD: ' . $e->getMessage());
        return null;
    }
}

function buscarAnunciosRapidaBD($termino)
{
    $termino = trim((string)$termino);
    if ($termino === '') {
        return [];
    }

    // Normalizar quitando palabras vacías de la sintaxis especificada en la práctica ("un", "una", "en", "de")
    $palabras = preg_split('/\s+/', mb_strtolower($termino, 'UTF-8'));
    $stopwords = ['un', 'una', 'en', 'de', 'el', 'la', 'los', 'las'];
    $filtradas = [];
    foreach ($palabras as $p) {
        if (!in_array($p, $stopwords, true) && $p !== '') {
            $filtradas[] = $p;
        }
    }

    if (empty($filtradas)) {
        return [];
    }

    $db = obtenerConexionBD();
    if (!$db) {
        return [];
    }

    // El enunciado indica orden de parámetros: 1º tipo de vivienda, 2º tipo de anuncio, 3º ciudad
    // Opcionalmente buscar cualquiera de los términos si no se ajusta exactamente
    $viviendaTerm = $filtradas[0] ?? '';
    $anuncioTerm = $filtradas[1] ?? '';
    $ciudadTerm = $filtradas[2] ?? '';

    try {
        $sql = "
            SELECT a.IdAnuncio, a.Titulo, a.FPrincipal, a.Alternativo, a.Precio, a.Ciudad, a.FRegistro,
                   p.NomPais, tv.NomTVivienda, ta.NomTAnuncio
            FROM Anuncios a
            JOIN Paises p ON a.Pais = p.IdPais
            JOIN TiposViviendas tv ON a.TVivienda = tv.IdTVivienda
            JOIN TiposAnuncios ta ON a.TAnuncio = ta.IdTAnuncio
            WHERE 1=1
        ";
        $params = [];
        $types = '';

        if ($viviendaTerm !== '') {
            $sql .= " AND (LOWER(tv.NomTVivienda) LIKE ? OR LOWER(a.Titulo) LIKE ? OR LOWER(a.Ciudad) LIKE ?)";
            $like1 = '%' . $viviendaTerm . '%';
            $params[] = $like1;
            $params[] = $like1;
            $params[] = $like1;
            $types .= 'sss';
        }
        if ($anuncioTerm !== '') {
            $sql .= " AND (LOWER(ta.NomTAnuncio) LIKE ? OR LOWER(tv.NomTVivienda) LIKE ? OR LOWER(a.Ciudad) LIKE ?)";
            $like2 = '%' . $anuncioTerm . '%';
            $params[] = $like2;
            $params[] = $like2;
            $params[] = $like2;
            $types .= 'sss';
        }
        if ($ciudadTerm !== '') {
            $sql .= " AND LOWER(a.Ciudad) LIKE ?";
            $like3 = '%' . $ciudadTerm . '%';
            $params[] = $like3;
            $types .= 's';
        }

        $sql .= " ORDER BY a.FRegistro DESC";

        $stmt = $db->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $anuncios = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $anuncios;
    } catch (mysqli_sql_exception $e) {
        error_log('Error en búsqueda rápida BD: ' . $e->getMessage());
        return [];
    }
}

function buscarAnunciosAvanzadaBD(array $filtros)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return [];
    }

    try {
        $sql = "
            SELECT a.IdAnuncio, a.Titulo, a.FPrincipal, a.Alternativo, a.Precio, a.Ciudad, a.FRegistro,
                   p.NomPais, tv.NomTVivienda, ta.NomTAnuncio
            FROM Anuncios a
            JOIN Paises p ON a.Pais = p.IdPais
            JOIN TiposViviendas tv ON a.TVivienda = tv.IdTVivienda
            JOIN TiposAnuncios ta ON a.TAnuncio = ta.IdTAnuncio
            WHERE 1=1
        ";
        $params = [];
        $types = '';

        if (!empty($filtros['tipoAnuncio'])) {
            $sql .= " AND a.TAnuncio = ?";
            $params[] = (int)$filtros['tipoAnuncio'];
            $types .= 'i';
        }

        if (!empty($filtros['tipoVivienda'])) {
            $sql .= " AND a.TVivienda = ?";
            $params[] = (int)$filtros['tipoVivienda'];
            $types .= 'i';
        }

        if (!empty($filtros['pais'])) {
            $sql .= " AND a.Pais = ?";
            $params[] = (int)$filtros['pais'];
            $types .= 'i';
        }

        if (!empty($filtros['ciudad'])) {
            $sql .= " AND LOWER(a.Ciudad) LIKE ?";
            $params[] = '%' . mb_strtolower(trim($filtros['ciudad']), 'UTF-8') . '%';
            $types .= 's';
        }

        if (isset($filtros['precioMin']) && is_numeric($filtros['precioMin'])) {
            $sql .= " AND a.Precio >= ?";
            $params[] = (float)$filtros['precioMin'];
            $types .= 'd';
        }

        if (isset($filtros['precioMax']) && is_numeric($filtros['precioMax'])) {
            $sql .= " AND a.Precio <= ?";
            $params[] = (float)$filtros['precioMax'];
            $types .= 'd';
        }

        if (!empty($filtros['fechaDesde']) && validarFechaYmd($filtros['fechaDesde'])) {
            $sql .= " AND a.FRegistro >= ?";
            $params[] = $filtros['fechaDesde'] . ' 00:00:00';
            $types .= 's';
        }

        if (!empty($filtros['fechaHasta']) && validarFechaYmd($filtros['fechaHasta'])) {
            $sql .= " AND a.FRegistro <= ?";
            $params[] = $filtros['fechaHasta'] . ' 23:59:59';
            $types .= 's';
        }

        $sql .= " ORDER BY a.FRegistro DESC";

        $stmt = $db->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $anuncios = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $anuncios;
    } catch (mysqli_sql_exception $e) {
        error_log('Error en búsqueda avanzada BD: ' . $e->getMessage());
        return [];
    }
}

function obtenerPerfilUsuarioBD($idOUsuario)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return null;
    }

    try {
        if (is_numeric($idOUsuario)) {
            $stmt = $db->prepare("
                SELECT u.IdUsuario, u.NomUsuario, u.Email, u.Ciudad, u.Foto, u.FRegistro, p.NomPais
                FROM Usuarios u
                LEFT JOIN Paises p ON u.Pais = p.IdPais
                WHERE u.IdUsuario = ?
                LIMIT 1
            ");
            $id = (int)$idOUsuario;
            $stmt->bind_param('i', $id);
        } else {
            $stmt = $db->prepare("
                SELECT u.IdUsuario, u.NomUsuario, u.Email, u.Ciudad, u.Foto, u.FRegistro, p.NomPais
                FROM Usuarios u
                LEFT JOIN Paises p ON u.Pais = p.IdPais
                WHERE u.NomUsuario = ?
                LIMIT 1
            ");
            $user = (string)$idOUsuario;
            $stmt->bind_param('s', $user);
        }

        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$usuario) {
            return null;
        }

        // Obtener anuncios publicados por este usuario
        $stmtAnuncios = $db->prepare("
            SELECT a.IdAnuncio, a.Titulo, a.FPrincipal, a.Alternativo, a.Precio, a.Ciudad, a.FRegistro,
                   p.NomPais, tv.NomTVivienda, ta.NomTAnuncio
            FROM Anuncios a
            JOIN Paises p ON a.Pais = p.IdPais
            JOIN TiposViviendas tv ON a.TVivienda = tv.IdTVivienda
            JOIN TiposAnuncios ta ON a.TAnuncio = ta.IdTAnuncio
            WHERE a.Usuario = ?
            ORDER BY a.FRegistro DESC
        ");
        $stmtAnuncios->bind_param('i', $usuario['IdUsuario']);
        $stmtAnuncios->execute();
        $resAnuncios = $stmtAnuncios->get_result();
        $usuario['Anuncios'] = $resAnuncios ? $resAnuncios->fetch_all(MYSQLI_ASSOC) : [];
        $stmtAnuncios->close();

        return $usuario;
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo perfil de usuario BD: ' . $e->getMessage());
        return null;
    }
}

function obtenerFotosAnuncioBD($idAnuncio)
{
    $idAnuncio = (int)$idAnuncio;
    if ($idAnuncio <= 0) {
        return null;
    }

    $db = obtenerConexionBD();
    if (!$db) {
        $catalogo = obtenerCatalogoRespaldoAnuncios();
        if (isset($catalogo[$idAnuncio])) {
            $ad = $catalogo[$idAnuncio];
            $ad['NomTVivienda'] = $ad['TipoVivienda'];
            $ad['NomTAnuncio']  = $ad['TipoAnuncio'];
            return $ad;
        }
        return null;
    }

    try {
        $stmt = $db->prepare("
            SELECT a.IdAnuncio, a.Titulo, a.FPrincipal, a.Alternativo, a.Precio, a.Ciudad,
                   p.NomPais, tv.NomTVivienda, ta.NomTAnuncio
            FROM Anuncios a
            JOIN Paises p ON a.Pais = p.IdPais
            JOIN TiposViviendas tv ON a.TVivienda = tv.IdTVivienda
            JOIN TiposAnuncios ta ON a.TAnuncio = ta.IdTAnuncio
            WHERE a.IdAnuncio = ?
            LIMIT 1
        ");
        $stmt->bind_param('i', $idAnuncio);
        $stmt->execute();
        $res = $stmt->get_result();
        $anuncio = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$anuncio) {
            return null;
        }

        $stmtFotos = $db->prepare("
            SELECT IdFoto, Titulo, Foto, Alternativo
            FROM Fotos
            WHERE Anuncio = ?
            ORDER BY IdFoto ASC
        ");
        $stmtFotos->bind_param('i', $idAnuncio);
        $stmtFotos->execute();
        $resFotos = $stmtFotos->get_result();
        $anuncio['Fotos'] = $resFotos ? $resFotos->fetch_all(MYSQLI_ASSOC) : [];
        $stmtFotos->close();

        return $anuncio;
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo fotos de anuncio BD: ' . $e->getMessage());
        return null;
    }
}

function validarFechaYmd($fecha)
{
    if (!is_string($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    return $dt && $dt->format('Y-m-d') === $fecha;
}

function obtenerTiposMensajesBD()
{
    $db = obtenerConexionBD();
    if (!$db) {
        return [
            ['IdTMensaje' => 1, 'NomTMensaje' => 'Más información'],
            ['IdTMensaje' => 2, 'NomTMensaje' => 'Solicitar una cita'],
            ['IdTMensaje' => 3, 'NomTMensaje' => 'Comunicar una oferta']
        ];
    }
    try {
        $res = $db->query("SELECT IdTMensaje, NomTMensaje FROM TiposMensajes ORDER BY IdTMensaje ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo tipos de mensajes: ' . $e->getMessage());
        return [];
    }
}

function obtenerEstilosBD()
{
    $db = obtenerConexionBD();
    if (!$db) {
        return [
            ['IdEstilo' => 1, 'Nombre' => 'Estilo principal', 'Descripcion' => 'Diseño estándar luminoso de HabitaQ', 'Fichero' => 'variables.css'],
            ['IdEstilo' => 2, 'Nombre' => 'Tema oscuro / Modo noche', 'Descripcion' => 'Esquema oscuro de bajo brillo para entornos con poca luz', 'Fichero' => 'variables-oscuro.css'],
            ['IdEstilo' => 3, 'Nombre' => 'Letras grandes', 'Descripcion' => 'Tipografía ampliada para facilitar la lectura', 'Fichero' => 'variables-letra-grande.css'],
            ['IdEstilo' => 4, 'Nombre' => 'Alto contraste', 'Descripcion' => 'Paleta de contraste elevado conforme a WCAG AAA', 'Fichero' => 'variables-contraste.css'],
            ['IdEstilo' => 5, 'Nombre' => 'Alto contraste + Letras grandes', 'Descripcion' => 'Combinación de alto contraste y tipografía ampliada', 'Fichero' => 'variables-accesibilidad-combinada.css']
        ];
    }
    try {
        $res = $db->query("SELECT IdEstilo, Nombre, Descripcion, Fichero FROM Estilos ORDER BY IdEstilo ASC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo estilos: ' . $e->getMessage());
        return [];
    }
}

function obtenerAnunciosUsuarioBD($usuarioLogin)
{
    $db = obtenerConexionBD();
    if ($db) {
        try {
            $stmt = $db->prepare("
                SELECT a.IdAnuncio, a.Titulo, a.FPrincipal, a.Alternativo, a.Precio, a.Ciudad, a.FRegistro,
                       p.NomPais, tv.NomTVivienda, ta.NomTAnuncio
                FROM Anuncios a
                JOIN Usuarios u ON a.Usuario = u.IdUsuario
                JOIN Paises p ON a.Pais = p.IdPais
                JOIN TiposViviendas tv ON a.TVivienda = tv.IdTVivienda
                JOIN TiposAnuncios ta ON a.TAnuncio = ta.IdTAnuncio
                WHERE u.NomUsuario = ?
                ORDER BY a.FRegistro DESC
            ");
            $stmt->bind_param('s', $usuarioLogin);
            $stmt->execute();
            $res = $stmt->get_result();
            $anuncios = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
            return $anuncios;
        } catch (mysqli_sql_exception $e) {
            error_log('Error obteniendo anuncios del usuario BD: ' . $e->getMessage());
        }
    }

    // Respaldo con datos estáticos
    $datos = require(__DIR__ . '/datos_anuncios.php');
    $lista = [];
    foreach ([$datos['impar'], $datos['par']] as $item) {
        $lista[] = [
            'IdAnuncio'    => $item['id'],
            'Titulo'       => $item['titulo'],
            'FPrincipal'   => $item['fotoPrincipal'],
            'Alternativo'  => $item['titulo'],
            'Precio'       => $item['precio_num'],
            'Ciudad'       => $item['ciudad'],
            'NomPais'      => $item['pais'],
            'NomTVivienda' => $item['tipoVivienda'],
            'NomTAnuncio'  => $item['tipoAnuncio'],
            'FRegistro'    => '2026-09-15 10:00:00'
        ];
    }
    return $lista;
}

function obtenerMensajesUsuarioBD($usuarioLogin)
{
    $db = obtenerConexionBD();
    if ($db) {
        try {
            $sqlRecibidos = "
                SELECT m.IdMensaje, m.Texto, m.FRegistro, tm.NomTMensaje,
                       a.IdAnuncio, a.Titulo AS AnuncioTitulo, uo.NomUsuario AS OtroUsuario
                FROM Mensajes m
                JOIN TiposMensajes tm ON m.TMensaje = tm.IdTMensaje
                JOIN Anuncios a ON m.Anuncio = a.IdAnuncio
                JOIN Usuarios uo ON m.UsuOrigen = uo.IdUsuario
                JOIN Usuarios ud ON m.UsuDestino = ud.IdUsuario
                WHERE ud.NomUsuario = ?
                ORDER BY m.FRegistro DESC
            ";
            $stmtRec = $db->prepare($sqlRecibidos);
            $stmtRec->bind_param('s', $usuarioLogin);
            $stmtRec->execute();
            $recibidos = $stmtRec->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtRec->close();

            $sqlEnviados = "
                SELECT m.IdMensaje, m.Texto, m.FRegistro, tm.NomTMensaje,
                       a.IdAnuncio, a.Titulo AS AnuncioTitulo, ud.NomUsuario AS OtroUsuario
                FROM Mensajes m
                JOIN TiposMensajes tm ON m.TMensaje = tm.IdTMensaje
                JOIN Anuncios a ON m.Anuncio = a.IdAnuncio
                JOIN Usuarios uo ON m.UsuOrigen = uo.IdUsuario
                JOIN Usuarios ud ON m.UsuDestino = ud.IdUsuario
                WHERE uo.NomUsuario = ?
                ORDER BY m.FRegistro DESC
            ";
            $stmtEnv = $db->prepare($sqlEnviados);
            $stmtEnv->bind_param('s', $usuarioLogin);
            $stmtEnv->execute();
            $enviados = $stmtEnv->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtEnv->close();

            return ['recibidos' => $recibidos, 'enviados' => $enviados];
        } catch (mysqli_sql_exception $e) {
            error_log('Error obteniendo mensajes del usuario BD: ' . $e->getMessage());
        }
    }

    // Respaldo estático
    return [
        'recibidos' => [
            [
                'IdMensaje'     => 1,
                'OtroUsuario'   => 'Carlos Ruiz',
                'AnuncioTitulo' => 'Casa moderna con jardín',
                'IdAnuncio'     => 1,
                'NomTMensaje'   => 'Solicitar una cita',
                'Texto'         => '¿Sería posible concertar una visita este fin de semana? Muchas gracias.',
                'FRegistro'     => '2026-11-04 10:15:00'
            ],
            [
                'IdMensaje'     => 2,
                'OtroUsuario'   => 'Marta Gómez',
                'AnuncioTitulo' => 'Chalet junto al mar',
                'IdAnuncio'     => 2,
                'NomTMensaje'   => 'Más información',
                'Texto'         => 'Hola, me gustaría saber si la vivienda dispone de plaza de garaje incluida.',
                'FRegistro'     => '2026-11-03 16:30:00'
            ]
        ],
        'enviados' => [
            [
                'IdMensaje'     => 3,
                'OtroUsuario'   => 'Antonio Carbonell',
                'AnuncioTitulo' => 'Casa moderna con jardín',
                'IdAnuncio'     => 1,
                'NomTMensaje'   => 'Comunicar una oferta',
                'Texto'         => 'Buenos días, estoy muy interesado en el inmueble y me gustaría presentar una propuesta.',
                'FRegistro'     => '2026-11-02 12:00:00'
            ]
        ]
    ];
}

function obtenerMensajesAnuncioBD($idAnuncio)
{
    $idAnuncio = (int)$idAnuncio;
    if ($idAnuncio <= 0) {
        return null;
    }

    $anuncio = obtenerFotosAnuncioBD($idAnuncio);
    $db = obtenerConexionBD();
    if ($db && $anuncio) {
        try {
            $stmt = $db->prepare("
                SELECT m.IdMensaje, m.Texto, m.FRegistro, tm.NomTMensaje, uo.NomUsuario AS Remitente
                FROM Mensajes m
                JOIN TiposMensajes tm ON m.TMensaje = tm.IdTMensaje
                JOIN Usuarios uo ON m.UsuOrigen = uo.IdUsuario
                WHERE m.Anuncio = ?
                ORDER BY m.FRegistro DESC
            ");
            $stmt->bind_param('i', $idAnuncio);
            $stmt->execute();
            $anuncio['Mensajes'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $anuncio;
        } catch (mysqli_sql_exception $e) {
            error_log('Error obteniendo mensajes del anuncio BD: ' . $e->getMessage());
        }
    }

    // Respaldo estático
    $datos = obtenerDatosAnuncio($idAnuncio);
    return [
        'IdAnuncio'    => $idAnuncio,
        'Titulo'       => $datos['titulo'],
        'Ciudad'       => $datos['ciudad'],
        'NomPais'      => $datos['pais'],
        'Precio'       => $datos['precio_num'],
        'NomTVivienda' => $datos['tipoVivienda'],
        'NomTAnuncio'  => $datos['tipoAnuncio'],
        'Mensajes'     => [
            [
                'IdMensaje'   => 1,
                'Remitente'   => 'Carlos Ruiz',
                'NomTMensaje' => 'Solicitar una cita',
                'Texto'       => '¿Sería posible concertar una visita este fin de semana? Muchas gracias.',
                'FRegistro'   => '2026-11-04 10:15:00'
            ]
        ]
    ];
}

// ============================================================================
// PRÁCTICA 10: OPERACIONES DE ESCRITURA (INSERT, UPDATE, DELETE) CON SENTENCIAS PREPARADAS
// ============================================================================

if (!defined('FOTOS_POR_PAGINA_FOLLETO')) {
    define('FOTOS_POR_PAGINA_FOLLETO', 3);
}

/**
 * Calcula las tarifas de un folleto a partir del número real de fotos del anuncio,
 * usando la constante configurable FOTOS_POR_PAGINA_FOLLETO.
 *
 * @param int  $numFotos
 * @param bool $color
 * @param int  $resolucion
 * @param int  $copias
 * @return array
 */
function calcularTarifaFolletoPorFotos($numFotos, $color = false, $resolucion = 300, $copias = 1)
{
    $numFotos = max(0, (int)$numFotos);
    $fotosPorPagina = max(1, (int)FOTOS_POR_PAGINA_FOLLETO);
    $paginas = max(1, (int)ceil(($numFotos > 0 ? $numFotos : 1) / $fotosPorPagina));
    $copias = max(1, min(99, (int)$copias));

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
    $costeFotos = ($extraColorPorFoto + $extraDpiPorFoto) * $numFotos;

    $costeUnitario = $precioBase + $costePaginas + $costeFotos;
    $costeTotal = $costeUnitario * $copias;

    return [
        'paginas'        => $paginas,
        'fotos'          => $numFotos,
        'fotosPorPagina' => $fotosPorPagina,
        'color'          => $color,
        'resolucion'     => $resolucion,
        'copias'         => $copias,
        'precioBase'     => $precioBase,
        'costePaginas'   => $costePaginas,
        'costeFotos'     => $costeFotos,
        'costeUnitario'  => $costeUnitario,
        'costeTotal'     => $costeTotal,
    ];
}

/**
 * Comprueba si ya existe un usuario con el mismo NomUsuario en la BD
 * (opcionalmente excluyendo un IdUsuario concreto en modificaciones).
 *
 * @param string   $nomUsuario
 * @param int|null $excluirId
 * @return bool
 */
function existeNombreUsuarioBD($nomUsuario, $excluirId = null)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return false;
    }
    try {
        if ($excluirId !== null) {
            $stmt = $db->prepare("SELECT IdUsuario FROM Usuarios WHERE NomUsuario = ? AND IdUsuario <> ? LIMIT 1");
            $excluirIdInt = (int)$excluirId;
            $stmt->bind_param('si', $nomUsuario, $excluirIdInt);
        } else {
            $stmt = $db->prepare("SELECT IdUsuario FROM Usuarios WHERE NomUsuario = ? LIMIT 1");
            $stmt->bind_param('s', $nomUsuario);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $existe = ($res && $res->num_rows > 0);
        $stmt->close();
        return $existe;
    } catch (mysqli_sql_exception $e) {
        error_log('Error comprobando duplicado de NomUsuario: ' . $e->getMessage());
        return false;
    }
}

/**
 * Inserta un nuevo usuario en la tabla Usuarios con contraseña hasheada.
 *
 * @param array $datos Datos validados por validarDatosUsuarioServidor()
 * @return array ['ok' => bool, 'id' => int|null, 'error' => string|null]
 */
function insertarUsuarioBD(array $datos)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    if (existeNombreUsuarioBD($datos['usuario'])) {
        return ['ok' => false, 'id' => null, 'error' => 'Ya existe una cuenta registrada con ese nombre de usuario.'];
    }

    try {
        $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
        $ciudad = ($datos['ciudad'] !== '') ? $datos['ciudad'] : null;
        $paisId = $datos['pais_id']; // puede ser null
        $foto = !empty($datos['foto']) ? (string)$datos['foto'] : null;
        $estiloDefecto = 1;

        $stmt = $db->prepare("
            INSERT INTO Usuarios (NomUsuario, Clave, Email, Sexo, FNacimiento, Ciudad, Pais, Foto, Estilo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $sexoId = (int)$datos['sexo_id'];
        $stmt->bind_param(
            'sssissisi',
            $datos['usuario'],
            $hash,
            $datos['email'],
            $sexoId,
            $datos['nacimiento'],
            $ciudad,
            $paisId,
            $foto,
            $estiloDefecto
        );
        $stmt->execute();
        $nuevoId = (int)$db->insert_id;
        $stmt->close();

        return ['ok' => true, 'id' => $nuevoId, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error insertando usuario en BD: ' . $e->getMessage());
        return ['ok' => false, 'id' => null, 'error' => 'Error al registrar el usuario en la base de datos.'];
    }
}

/**
 * Actualiza los datos de un usuario existente en la tabla Usuarios.
 *
 * @param int   $idUsuario
 * @param array $datos Datos validados por validarDatosUsuarioServidor(..., 'edicion')
 * @return array ['ok' => bool, 'error' => string|null]
 */
function actualizarUsuarioBD($idUsuario, array $datos)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    $idUsuario = (int)$idUsuario;
    if (existeNombreUsuarioBD($datos['usuario'], $idUsuario)) {
        return ['ok' => false, 'error' => 'El nombre de usuario elegido ya está en uso por otra cuenta.'];
    }

    try {
        $ciudad = ($datos['ciudad'] !== '') ? $datos['ciudad'] : null;
        $paisId = $datos['pais_id'];
        $sexoId = (int)$datos['sexo_id'];
        $actualizarFoto = !empty($datos['actualizar_foto']);
        $fotoNueva = $datos['foto'] ?? null;

        if (!empty($datos['cambiar_pass']) && $actualizarFoto) {
            $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            $stmt = $db->prepare("
                UPDATE Usuarios
                SET NomUsuario = ?, Clave = ?, Email = ?, Sexo = ?, FNacimiento = ?, Ciudad = ?, Pais = ?, Foto = ?
                WHERE IdUsuario = ?
            ");
            $stmt->bind_param(
                'sssissisi',
                $datos['usuario'],
                $hash,
                $datos['email'],
                $sexoId,
                $datos['nacimiento'],
                $ciudad,
                $paisId,
                $fotoNueva,
                $idUsuario
            );
        } elseif (!empty($datos['cambiar_pass'])) {
            $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            $stmt = $db->prepare("
                UPDATE Usuarios
                SET NomUsuario = ?, Clave = ?, Email = ?, Sexo = ?, FNacimiento = ?, Ciudad = ?, Pais = ?
                WHERE IdUsuario = ?
            ");
            $stmt->bind_param(
                'sssissii',
                $datos['usuario'],
                $hash,
                $datos['email'],
                $sexoId,
                $datos['nacimiento'],
                $ciudad,
                $paisId,
                $idUsuario
            );
        } elseif ($actualizarFoto) {
            $stmt = $db->prepare("
                UPDATE Usuarios
                SET NomUsuario = ?, Email = ?, Sexo = ?, FNacimiento = ?, Ciudad = ?, Pais = ?, Foto = ?
                WHERE IdUsuario = ?
            ");
            $stmt->bind_param(
                'ssissisi',
                $datos['usuario'],
                $datos['email'],
                $sexoId,
                $datos['nacimiento'],
                $ciudad,
                $paisId,
                $fotoNueva,
                $idUsuario
            );
        } else {
            $stmt = $db->prepare("
                UPDATE Usuarios
                SET NomUsuario = ?, Email = ?, Sexo = ?, FNacimiento = ?, Ciudad = ?, Pais = ?
                WHERE IdUsuario = ?
            ");
            $stmt->bind_param(
                'ssissii',
                $datos['usuario'],
                $datos['email'],
                $sexoId,
                $datos['nacimiento'],
                $ciudad,
                $paisId,
                $idUsuario
            );
        }

        $stmt->execute();
        $stmt->close();
        return ['ok' => true, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error actualizando usuario en BD: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'No se pudieron actualizar los datos en la base de datos.'];
    }
}

/**
 * Actualiza el estilo visual preferido de un usuario en la tabla Usuarios.
 *
 * @param int $idUsuario
 * @param int $idEstilo
 * @return array ['ok' => bool, 'estilo' => array|null, 'error' => string|null]
 */
function actualizarEstiloUsuarioBD($idUsuario, $idEstilo)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'estilo' => null, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    $idUsuario = (int)$idUsuario;
    $idEstilo  = (int)$idEstilo;

    try {
        $stmtCheck = $db->prepare("SELECT IdEstilo, Nombre, Descripcion, Fichero FROM Estilos WHERE IdEstilo = ? LIMIT 1");
        $stmtCheck->bind_param('i', $idEstilo);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();
        $estilo = $resCheck ? $resCheck->fetch_assoc() : null;
        $stmtCheck->close();

        if (!$estilo) {
            return ['ok' => false, 'estilo' => null, 'error' => 'El estilo seleccionado no existe en el sistema.'];
        }

        $stmt = $db->prepare("UPDATE Usuarios SET Estilo = ? WHERE IdUsuario = ?");
        $stmt->bind_param('ii', $idEstilo, $idUsuario);
        $stmt->execute();
        $stmt->close();

        return ['ok' => true, 'estilo' => $estilo, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error actualizando estilo del usuario: ' . $e->getMessage());
        return ['ok' => false, 'estilo' => null, 'error' => 'Error al guardar el estilo en la base de datos.'];
    }
}

/**
 * Obtiene el resumen de anuncios y conteo de fotografías de un usuario (para "Darme de baja").
 *
 * @param int $idUsuario
 * @return array ['anuncios' => array, 'totalAnuncios' => int, 'totalFotos' => int]
 */
function obtenerResumenBajaUsuarioBD($idUsuario)
{
    $resumen = ['anuncios' => [], 'totalAnuncios' => 0, 'totalFotos' => 0];
    $db = obtenerConexionBD();
    if (!$db) {
        return $resumen;
    }

    $idUsuario = (int)$idUsuario;
    try {
        $stmt = $db->prepare("
            SELECT a.IdAnuncio, a.Titulo, a.Ciudad, a.Precio, COUNT(f.IdFoto) AS NumFotos
            FROM Anuncios a
            LEFT JOIN Fotos f ON f.Anuncio = a.IdAnuncio
            WHERE a.Usuario = ?
            GROUP BY a.IdAnuncio, a.Titulo, a.Ciudad, a.Precio
            ORDER BY a.FRegistro DESC
        ");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $totalFotos = 0;
        foreach ($filas as $f) {
            $totalFotos += (int)$f['NumFotos'];
        }

        return [
            'anuncios'      => $filas,
            'totalAnuncios' => count($filas),
            'totalFotos'    => $totalFotos,
        ];
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo resumen de baja: ' . $e->getMessage());
        return $resumen;
    }
}

/**
 * Elimina un usuario de la base de datos (las claves ajenas ON DELETE CASCADE borran
 * sus anuncios, fotos, solicitudes y mensajes asociados).
 *
 * @param int $idUsuario
 * @return array ['ok' => bool, 'error' => string|null]
 */
function eliminarUsuarioBD($idUsuario)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    require_once(__DIR__ . '/ficheros.php');
    $idUsuario = (int)$idUsuario;

    try {
        // Recopilar todas las rutas físicas (foto de perfil + fotos de todos sus anuncios) antes del DELETE
        $rutasABorrar = [];

        $stmtUsr = $db->prepare("SELECT Foto FROM Usuarios WHERE IdUsuario = ? LIMIT 1");
        $stmtUsr->bind_param('i', $idUsuario);
        $stmtUsr->execute();
        $usrRow = $stmtUsr->get_result()->fetch_assoc();
        $stmtUsr->close();
        if ($usrRow && !empty($usrRow['Foto'])) {
            $rutasABorrar[] = $usrRow['Foto'];
        }

        $stmtAds = $db->prepare("SELECT FPrincipal FROM Anuncios WHERE Usuario = ?");
        $stmtAds->bind_param('i', $idUsuario);
        $stmtAds->execute();
        $resAds = $stmtAds->get_result();
        while ($rowAd = $resAds->fetch_assoc()) {
            if (!empty($rowAd['FPrincipal'])) {
                $rutasABorrar[] = $rowAd['FPrincipal'];
            }
        }
        $stmtAds->close();

        $stmtFotos = $db->prepare("
            SELECT f.Foto
            FROM Fotos f
            JOIN Anuncios a ON f.Anuncio = a.IdAnuncio
            WHERE a.Usuario = ?
        ");
        $stmtFotos->bind_param('i', $idUsuario);
        $stmtFotos->execute();
        $resFotos = $stmtFotos->get_result();
        while ($rowFoto = $resFotos->fetch_assoc()) {
            if (!empty($rowFoto['Foto'])) {
                $rutasABorrar[] = $rowFoto['Foto'];
            }
        }
        $stmtFotos->close();

        // Ejecutar borrado en cascada en BD
        $stmt = $db->prepare("DELETE FROM Usuarios WHERE IdUsuario = ?");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();

        if ($afectadas <= 0) {
            return ['ok' => false, 'error' => 'No se encontró la cuenta del usuario en la base de datos.'];
        }

        // Borrado físico seguro de los ficheros en disco (perfiles y anuncios)
        foreach (array_unique($rutasABorrar) as $ruta) {
            borrarFicheroImagenSeguro($ruta);
        }

        return ['ok' => true, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error eliminando usuario de BD: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Error al eliminar la cuenta de la base de datos.'];
    }
}

/**
 * Inserta un nuevo anuncio en la tabla Anuncios.
 *
 * @param int   $idUsuario
 * @param array $datos Datos validados por validarDatosAnuncioServidor()
 * @return array ['ok' => bool, 'id' => int|null, 'error' => string|null]
 */
function insertarAnuncioBD($idUsuario, array $datos)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    $idUsuario = (int)$idUsuario;
    try {
        // La tabla Anuncios exige Alternativo NOT NULL con CHAR_LENGTH >= 10 (chk_anuncios_alternativo)
        $alternativo = 'Anuncio inmobiliario: ' . $datos['titulo'];
        if (mb_strlen($alternativo, 'UTF-8') > 255) {
            $alternativo = mb_substr($alternativo, 0, 255, 'UTF-8');
        }
        $fPrincipal = null;

        $stmt = $db->prepare("
            INSERT INTO Anuncios
                (TAnuncio, TVivienda, FPrincipal, Alternativo, Titulo, Precio, Texto, Ciudad, Pais,
                 Superficie, NHabitaciones, NBanyos, Planta, Anyo, Usuario)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            'iisssdssidiiiii',
            $datos['tipoAnuncio_id'],
            $datos['tipoVivienda_id'],
            $fPrincipal,
            $alternativo,
            $datos['titulo'],
            $datos['precio'],
            $datos['descripcion'],
            $datos['ciudad'],
            $datos['pais_id'],
            $datos['superficie'],
            $datos['habitaciones'],
            $datos['banos'],
            $datos['planta'],
            $datos['anyo'],
            $idUsuario
        );
        $stmt->execute();
        $nuevoId = (int)$db->insert_id;
        $stmt->close();

        return ['ok' => true, 'id' => $nuevoId, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error insertando anuncio en BD: ' . $e->getMessage());
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo insertar el anuncio en la base de datos.'];
    }
}

/**
 * Actualiza un anuncio existente verificando que pertenezca al usuario indicado.
 *
 * @param int   $idAnuncio
 * @param int   $idUsuario
 * @param array $datos
 * @return array ['ok' => bool, 'error' => string|null]
 */
function actualizarAnuncioBD($idAnuncio, $idUsuario, array $datos)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    $idAnuncio = (int)$idAnuncio;
    $idUsuario = (int)$idUsuario;

    try {
        $stmt = $db->prepare("
            UPDATE Anuncios
            SET TAnuncio = ?, TVivienda = ?, Titulo = ?, Precio = ?, Texto = ?, Ciudad = ?, Pais = ?,
                Superficie = ?, NHabitaciones = ?, NBanyos = ?, Planta = ?, Anyo = ?
            WHERE IdAnuncio = ? AND Usuario = ?
        ");
        $stmt->bind_param(
            'iisdssidiiiiii',
            $datos['tipoAnuncio_id'],
            $datos['tipoVivienda_id'],
            $datos['titulo'],
            $datos['precio'],
            $datos['descripcion'],
            $datos['ciudad'],
            $datos['pais_id'],
            $datos['superficie'],
            $datos['habitaciones'],
            $datos['banos'],
            $datos['planta'],
            $datos['anyo'],
            $idAnuncio,
            $idUsuario
        );
        $stmt->execute();
        $stmt->close();

        return ['ok' => true, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error actualizando anuncio en BD: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'No se pudo modificar el anuncio en la base de datos.'];
    }
}

/**
 * Elimina un anuncio verificando su pertenencia al usuario.
 *
 * @param int $idAnuncio
 * @param int $idUsuario
 * @return array ['ok' => bool, 'error' => string|null]
 */
function eliminarAnuncioBD($idAnuncio, $idUsuario)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    require_once(__DIR__ . '/ficheros.php');
    $idAnuncio = (int)$idAnuncio;
    $idUsuario = (int)$idUsuario;

    try {
        // Recopilar rutas de todas las fotografías del anuncio antes de eliminarlo
        $rutasABorrar = [];

        $stmtAd = $db->prepare("SELECT FPrincipal FROM Anuncios WHERE IdAnuncio = ? AND Usuario = ? LIMIT 1");
        $stmtAd->bind_param('ii', $idAnuncio, $idUsuario);
        $stmtAd->execute();
        $adRow = $stmtAd->get_result()->fetch_assoc();
        $stmtAd->close();

        if (!$adRow) {
            return ['ok' => false, 'error' => 'No se encontró el anuncio o no tienes permiso para eliminarlo.'];
        }
        if (!empty($adRow['FPrincipal'])) {
            $rutasABorrar[] = $adRow['FPrincipal'];
        }

        $stmtF = $db->prepare("SELECT Foto FROM Fotos WHERE Anuncio = ?");
        $stmtF->bind_param('i', $idAnuncio);
        $stmtF->execute();
        $resF = $stmtF->get_result();
        while ($rowF = $resF->fetch_assoc()) {
            if (!empty($rowF['Foto'])) {
                $rutasABorrar[] = $rowF['Foto'];
            }
        }
        $stmtF->close();

        $stmt = $db->prepare("DELETE FROM Anuncios WHERE IdAnuncio = ? AND Usuario = ?");
        $stmt->bind_param('ii', $idAnuncio, $idUsuario);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;
        $stmt->close();

        if ($afectadas <= 0) {
            return ['ok' => false, 'error' => 'No se encontró el anuncio o no tienes permiso para eliminarlo.'];
        }

        foreach (array_unique($rutasABorrar) as $ruta) {
            borrarFicheroImagenSeguro($ruta);
        }

        return ['ok' => true, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error eliminando anuncio en BD: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Error al eliminar el anuncio de la base de datos.'];
    }
}

/**
 * Inserta una nueva fotografía asociada a un anuncio del usuario.
 * Si el anuncio no tenía foto principal asignada, la actualiza también.
 *
 * @param int   $idUsuario
 * @param array $datos ['anuncio_id', 'titulo', 'alt', 'foto']
 * @return array ['ok' => bool, 'id' => int|null, 'error' => string|null]
 */
function insertarFotoBD($idUsuario, array $datos)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    $idUsuario = (int)$idUsuario;
    $idAnuncio = (int)$datos['anuncio_id'];

    try {
        // Verificar que el anuncio existe y pertenece al usuario
        $stmtCheck = $db->prepare("SELECT IdAnuncio, FPrincipal FROM Anuncios WHERE IdAnuncio = ? AND Usuario = ? LIMIT 1");
        $stmtCheck->bind_param('ii', $idAnuncio, $idUsuario);
        $stmtCheck->execute();
        $anuncioRow = $stmtCheck->get_result()->fetch_assoc();
        $stmtCheck->close();

        if (!$anuncioRow) {
            return ['ok' => false, 'id' => null, 'error' => 'El anuncio seleccionado no existe o no te pertenece.'];
        }

        $stmt = $db->prepare("INSERT INTO Fotos (Titulo, Foto, Alternativo, Anuncio) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('sssi', $datos['titulo'], $datos['foto'], $datos['alt'], $idAnuncio);
        $stmt->execute();
        $nuevoId = (int)$db->insert_id;
        $stmt->close();

        // Si el anuncio aún no tiene foto principal, asignar esta primera foto como principal
        if (empty($anuncioRow['FPrincipal'])) {
            $stmtUpd = $db->prepare("UPDATE Anuncios SET FPrincipal = ?, Alternativo = ? WHERE IdAnuncio = ?");
            $stmtUpd->bind_param('ssi', $datos['foto'], $datos['alt'], $idAnuncio);
            $stmtUpd->execute();
            $stmtUpd->close();
        }

        return ['ok' => true, 'id' => $nuevoId, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error insertando foto en BD: ' . $e->getMessage());
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo guardar la fotografía en la base de datos.'];
    }
}

/**
 * Obtiene los datos de una foto y su anuncio propietario para confirmar borrado.
 *
 * @param int $idFoto
 * @param int $idUsuario
 * @return array|null
 */
function obtenerFotoPropiaBD($idFoto, $idUsuario)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return null;
    }

    $idFoto = (int)$idFoto;
    $idUsuario = (int)$idUsuario;

    try {
        $stmt = $db->prepare("
            SELECT f.IdFoto, f.Titulo, f.Foto, f.Alternativo, f.Anuncio AS IdAnuncio,
                   a.Titulo AS AnuncioTitulo, a.Usuario AS IdPropietario
            FROM Fotos f
            JOIN Anuncios a ON f.Anuncio = a.IdAnuncio
            WHERE f.IdFoto = ? AND a.Usuario = ?
            LIMIT 1
        ");
        $stmt->bind_param('ii', $idFoto, $idUsuario);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $fila ?: null;
    } catch (mysqli_sql_exception $e) {
        error_log('Error obteniendo foto propia: ' . $e->getMessage());
        return null;
    }
}

/**
 * Elimina una fotografía de la base de datos (sin borrar el archivo físico en Práctica 10).
 *
 * @param int $idFoto
 * @param int $idUsuario
 * @return array ['ok' => bool, 'idAnuncio' => int|null, 'error' => string|null]
 */
function eliminarFotoBD($idFoto, $idUsuario)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'idAnuncio' => null, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    require_once(__DIR__ . '/ficheros.php');
    $foto = obtenerFotoPropiaBD($idFoto, $idUsuario);
    if (!$foto) {
        return ['ok' => false, 'idAnuncio' => null, 'error' => 'La fotografía no existe o no tienes permiso para eliminarla.'];
    }

    try {
        $idFotoInt = (int)$idFoto;
        $idAnuncio = (int)$foto['IdAnuncio'];
        $rutaBorrada = (string)($foto['Foto'] ?? '');

        $stmt = $db->prepare("DELETE FROM Fotos WHERE IdFoto = ?");
        $stmt->bind_param('i', $idFotoInt);
        $stmt->execute();
        $stmt->close();

        // Si esta foto era la FPrincipal del anuncio, reasignar a otra foto restante o NULL
        $stmtChk = $db->prepare("SELECT FPrincipal FROM Anuncios WHERE IdAnuncio = ? LIMIT 1");
        $stmtChk->bind_param('i', $idAnuncio);
        $stmtChk->execute();
        $adRow = $stmtChk->get_result()->fetch_assoc();
        $stmtChk->close();

        if ($adRow && $adRow['FPrincipal'] === $rutaBorrada) {
            $stmtSig = $db->prepare("SELECT Foto, Alternativo FROM Fotos WHERE Anuncio = ? ORDER BY IdFoto ASC LIMIT 1");
            $stmtSig->bind_param('i', $idAnuncio);
            $stmtSig->execute();
            $sigFoto = $stmtSig->get_result()->fetch_assoc();
            $stmtSig->close();

            if ($sigFoto) {
                $stmtUpd = $db->prepare("UPDATE Anuncios SET FPrincipal = ?, Alternativo = ? WHERE IdAnuncio = ?");
                $stmtUpd->bind_param('ssi', $sigFoto['Foto'], $sigFoto['Alternativo'], $idAnuncio);
            } else {
                $stmtUpd = $db->prepare("UPDATE Anuncios SET FPrincipal = NULL WHERE IdAnuncio = ?");
                $stmtUpd->bind_param('i', $idAnuncio);
            }
            $stmtUpd->execute();
            $stmtUpd->close();
        }

        // Borrado físico seguro del fichero en disco
        borrarFicheroImagenSeguro($rutaBorrada);

        return ['ok' => true, 'idAnuncio' => $idAnuncio, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error eliminando foto en BD: ' . $e->getMessage());
        return ['ok' => false, 'idAnuncio' => null, 'error' => 'Error al eliminar la fotografía de la base de datos.'];
    }
}

/**
 * Cuenta el número real de fotografías asociadas a un anuncio en la tabla Fotos.
 *
 * @param int $idAnuncio
 * @return int
 */
function contarFotosAnuncioBD($idAnuncio)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return 0;
    }

    $idAnuncio = (int)$idAnuncio;
    try {
        $stmt = $db->prepare("SELECT COUNT(*) AS Total FROM Fotos WHERE Anuncio = ?");
        $stmt->bind_param('i', $idAnuncio);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $fila ? (int)$fila['Total'] : 0;
    } catch (mysqli_sql_exception $e) {
        error_log('Error contando fotos del anuncio: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Inserta una solicitud de folleto impreso en la tabla Solicitudes.
 *
 * @param array $datos
 * @return array ['ok' => bool, 'id' => int|null, 'error' => string|null]
 */
function insertarSolicitudFolletoBD(array $datos)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    try {
        $texto    = ($datos['texto'] !== '') ? $datos['texto'] : null;
        $telefono = ($datos['telefono'] !== '') ? $datos['telefono'] : null;
        $fecha    = ($datos['fecha'] !== '') ? $datos['fecha'] : null;

        $stmt = $db->prepare("
            INSERT INTO Solicitudes
                (Anuncio, Texto, Nombre, Email, Direccion, Telefono, Color, Copias, Resolucion, Fecha, IColor, IPrecio, Coste)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            'issssssiisiid',
            $datos['anuncio_id'],
            $texto,
            $datos['nombre'],
            $datos['email'],
            $datos['direccion'],
            $telefono,
            $datos['color'],
            $datos['copias'],
            $datos['resolucion'],
            $fecha,
            $datos['icolor'],
            $datos['iprecio'],
            $datos['coste']
        );
        $stmt->execute();
        $nuevoId = (int)$db->insert_id;
        $stmt->close();

        return ['ok' => true, 'id' => $nuevoId, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error insertando solicitud de folleto en BD: ' . $e->getMessage());
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo registrar la solicitud de folleto en la base de datos.'];
    }
}

/**
 * Inserta un mensaje en la tabla Mensajes entre el usuario autenticado y el propietario del anuncio.
 *
 * @param int    $idAnuncio
 * @param int    $idTMensaje
 * @param string $texto
 * @param int    $idUsuOrigen
 * @return array ['ok' => bool, 'id' => int|null, 'error' => string|null]
 */
function insertarMensajeBD($idAnuncio, $idTMensaje, $texto, $idUsuOrigen)
{
    $db = obtenerConexionBD();
    if (!$db) {
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo conectar con la base de datos.'];
    }

    $idAnuncio   = (int)$idAnuncio;
    $idTMensaje  = (int)$idTMensaje;
    $idUsuOrigen = (int)$idUsuOrigen;

    try {
        // Obtener el propietario del anuncio como destinatario real
        $stmtAd = $db->prepare("SELECT Usuario FROM Anuncios WHERE IdAnuncio = ? LIMIT 1");
        $stmtAd->bind_param('i', $idAnuncio);
        $stmtAd->execute();
        $adRow = $stmtAd->get_result()->fetch_assoc();
        $stmtAd->close();

        if (!$adRow) {
            return ['ok' => false, 'id' => null, 'error' => 'El anuncio seleccionado no existe en la base de datos.'];
        }

        $idUsuDestino = (int)$adRow['Usuario'];
        if ($idUsuDestino === $idUsuOrigen) {
            return ['ok' => false, 'id' => null, 'error' => 'No puedes enviarte un mensaje a ti mismo sobre tu propio anuncio.'];
        }

        $stmt = $db->prepare("
            INSERT INTO Mensajes (TMensaje, Texto, Anuncio, UsuOrigen, UsuDestino)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('isiii', $idTMensaje, $texto, $idAnuncio, $idUsuOrigen, $idUsuDestino);
        $stmt->execute();
        $nuevoId = (int)$db->insert_id;
        $stmt->close();

        return ['ok' => true, 'id' => $nuevoId, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        error_log('Error insertando mensaje en BD: ' . $e->getMessage());
        return ['ok' => false, 'id' => null, 'error' => 'No se pudo guardar el mensaje en la base de datos.'];
    }
}

