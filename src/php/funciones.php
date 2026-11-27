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

    // Comprobación rápida de puerto en local para responder instantáneamente si MySQL está apagado
    if ($host === 'localhost' || $host === '127.0.0.1') {
        $testSocket = @fsockopen('127.0.0.1', 3306, $errno, $errstr, 0.15);
        if (!$testSocket) {
            return null;
        }
        fclose($testSocket);
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $mysqli = new mysqli($host, $usuario, $password, $bd);
        $mysqli->set_charset($charset);
        return $mysqli;
    } catch (mysqli_sql_exception $e) {
        // En XAMPP por defecto el usuario es root sin contraseña
        if ($usuario !== 'root') {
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

function obtenerDetalleAnuncioBD($idAnuncio)
{
    $idAnuncio = (int)$idAnuncio;
    if ($idAnuncio <= 0) {
        return null;
    }

    $db = obtenerConexionBD();
    if (!$db) {
        return null;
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
