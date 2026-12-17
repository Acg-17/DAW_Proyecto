<?php
/**
 * Módulo de gestión del sistema de ficheros - HabitaQ (Práctica 11)
 *
 * Incluye:
 * 1. Lectura y validación del fichero de texto con formato propio (anuncios_escogidos.txt)
 * 2. Lectura y validación del fichero JSON (consejos.json)
 * 3. Subida segura de imágenes de perfil y anuncios (finfo_file + move_uploaded_file + nombres únicos)
 * 4. Borrado físico seguro de imágenes con protección contra path traversal
 */

if (!defined('MAX_TAMANYO_IMAGEN_BYTES')) {
    define('MAX_TAMANYO_IMAGEN_BYTES', 5 * 1024 * 1024); // 5 MB
}

if (!defined('RUTA_ICONO_USUARIO_DEFECTO')) {
    define('RUTA_ICONO_USUARIO_DEFECTO', '../img/user.png');
}

/**
 * Lee el fichero de anuncios escogidos (formato propio [ANUNCIO]...[/ANUNCIO]),
 * selecciona uno aleatoriamente y garantiza que existe en la base de datos (Estrategia 3).
 *
 * @param string|null $rutaPersonalizada Ruta opcional para pruebas unitarias.
 * @return array|null Datos completos del anuncio + experto + comentario, o null si no hay ninguno válido.
 */
function obtenerAnuncioEscogidoAleatorio($rutaPersonalizada = null)
{
    $ruta = $rutaPersonalizada ?? (__DIR__ . '/../data/anuncios_escogidos.txt');

    // Comprobación previa obligatoria de existencia y legibilidad
    if (!is_file($ruta) || !is_readable($ruta)) {
        return null;
    }

    $lineas = file($ruta, FILE_IGNORE_NEW_LINES);
    if ($lineas === false || empty($lineas)) {
        return null;
    }

    $entradas = [];
    $enBloque = false;
    $actual = [];

    foreach ($lineas as $lineaRaw) {
        $linea = trim($lineaRaw);
        if ($linea === '' || $linea[0] === '#') {
            continue;
        }

        if ($linea === '[ANUNCIO]') {
            $enBloque = true;
            $actual = [];
            continue;
        }

        if ($linea === '[/ANUNCIO]') {
            if ($enBloque) {
                $idVal = filter_var($actual['ID'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $experto = trim((string)($actual['EXPERTO'] ?? ''));
                $comentario = trim((string)($actual['COMENTARIO'] ?? ''));
                if ($idVal !== false && $experto !== '' && $comentario !== '') {
                    $entradas[] = [
                        'id'         => (int)$idVal,
                        'experto'    => $experto,
                        'comentario' => $comentario,
                    ];
                }
            }
            $enBloque = false;
            $actual = [];
            continue;
        }

        if ($enBloque && strpos($linea, '=>') !== false) {
            [$clave, $valor] = explode('=>', $linea, 2);
            $clave = strtoupper(trim($clave));
            $actual[$clave] = trim($valor);
        }
    }

    if (empty($entradas)) {
        return null;
    }

    // Mezclar aleatoriamente para intentar encontrar un anuncio existente garantizando terminación
    shuffle($entradas);

    $dbDisponible = (obtenerConexionBD() !== null);

    foreach ($entradas as $entrada) {
        if ($dbDisponible) {
            $anuncioBD = obtenerDetalleAnuncioBD($entrada['id']);
            if ($anuncioBD !== null) {
                return [
                    'IdAnuncio'   => (int)$anuncioBD['IdAnuncio'],
                    'Titulo'      => $anuncioBD['Titulo'],
                    'Ciudad'      => $anuncioBD['Ciudad'],
                    'NomPais'     => $anuncioBD['NomPais'],
                    'Precio'      => (float)$anuncioBD['Precio'],
                    'FPrincipal'  => !empty($anuncioBD['FPrincipal']) ? $anuncioBD['FPrincipal'] : '../img/casa1.png',
                    'Alternativo' => !empty($anuncioBD['Alternativo']) ? $anuncioBD['Alternativo'] : $anuncioBD['Titulo'],
                    'Experto'     => $entrada['experto'],
                    'Comentario'  => $entrada['comentario'],
                ];
            }
        } else {
            // Respaldo si la BD no está disponible en local
            $datos = obtenerDatosAnuncio($entrada['id']);
            return [
                'IdAnuncio'   => (int)$entrada['id'],
                'Titulo'      => $datos['titulo'],
                'Ciudad'      => $datos['ciudad'],
                'NomPais'     => $datos['pais'],
                'Precio'      => (float)($datos['precio_num'] ?? 0),
                'FPrincipal'  => $datos['fotoPrincipal'] ?? '../img/casa1.png',
                'Alternativo' => $datos['titulo'],
                'Experto'     => $entrada['experto'],
                'Comentario'  => $entrada['comentario'],
            ];
        }
    }

    // Ninguno de los IDs del fichero existe en la base de datos
    return null;
}

/**
 * Lee el fichero JSON de consejos de compra/venta, valida su sintaxis y estructura,
 * y devuelve un consejo seleccionado aleatoriamente.
 *
 * @param string|null $rutaPersonalizada Ruta opcional para pruebas unitarias.
 * @return array|null ['categoria' => string, 'importancia' => string, 'descripcion' => string] o null.
 */
function obtenerConsejoAleatorio($rutaPersonalizada = null)
{
    $ruta = $rutaPersonalizada ?? (__DIR__ . '/../data/consejos.json');

    if (!is_file($ruta) || !is_readable($ruta)) {
        return null;
    }

    $contenido = file_get_contents($ruta);
    if ($contenido === false || trim($contenido) === '') {
        return null;
    }

    $datos = json_decode($contenido, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($datos)) {
        error_log('Error decodificando consejos.json: ' . json_last_error_msg());
        return null;
    }

    $validos = [];
    foreach ($datos as $item) {
        if (!is_array($item)) {
            continue;
        }
        $cat  = isset($item['categoria']) ? trim((string)$item['categoria']) : '';
        $imp  = isset($item['importancia']) ? trim((string)$item['importancia']) : '';
        $desc = isset($item['descripcion']) ? trim((string)$item['descripcion']) : '';

        if ($cat !== '' && $imp !== '' && $desc !== '') {
            $validos[] = [
                'categoria'   => $cat,
                'importancia' => $imp,
                'descripcion' => $desc,
            ];
        }
    }

    if (empty($validos)) {
        return null;
    }

    $indice = random_int(0, count($validos) - 1);
    return $validos[$indice];
}

/**
 * Devuelve un mensaje legible para cada código de error de subida PHP (UPLOAD_ERR_*).
 *
 * @param int $codigo
 * @return string
 */
function obtenerMensajeErrorSubida($codigo)
{
    $mensajes = [
        UPLOAD_ERR_OK         => 'El fichero se subió con éxito.',
        UPLOAD_ERR_INI_SIZE   => 'El tamaño del fichero supera el máximo permitido por la configuración del servidor.',
        UPLOAD_ERR_FORM_SIZE  => 'El tamaño del fichero supera el límite especificado en el formulario.',
        UPLOAD_ERR_PARTIAL    => 'El fichero se subió solo parcialmente. Inténtalo de nuevo.',
        UPLOAD_ERR_NO_FILE    => 'No se ha seleccionado ningún fichero para subir.',
        UPLOAD_ERR_NO_TMP_DIR => 'No existe un directorio temporal disponible en el servidor.',
        UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el fichero en el disco del servidor.',
        UPLOAD_ERR_EXTENSION  => 'Una extensión de PHP detuvo la subida del fichero.',
    ];
    return $mensajes[$codigo] ?? 'Error desconocido durante la subida del fichero.';
}

/**
 * Valida y almacena de forma segura una imagen subida mediante HTTP POST ($_FILES).
 * Inspecciona el tipo MIME real a nivel binario con finfo_file(), verifica tamaño,
 * genera un nombre único libre de colisiones y usa move_uploaded_file().
 *
 * @param array  $archivo    Entrada de $_FILES['campo']
 * @param string $tipo       'perfil' (src/img/perfiles/) o 'anuncio' (src/img/anuncios/)
 * @param string $prefijo    Prefijo informativo para el nombre único (ej. 'usr' o 'ad_5')
 * @return array ['ok' => bool, 'subido' => bool, 'ruta' => string|null, 'error' => string|null]
 */
function procesarSubidaImagenSegura(array $archivo, $tipo = 'perfil', $prefijo = 'img')
{
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'subido' => false, 'ruta' => null, 'error' => null];
    }

    if ((int)$archivo['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'subido' => false, 'ruta' => null, 'error' => obtenerMensajeErrorSubida((int)$archivo['error'])];
    }

    $tmpName = (string)($archivo['tmp_name'] ?? '');
    $size    = (int)($archivo['size'] ?? 0);

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'subido' => false, 'ruta' => null, 'error' => 'El fichero recibido no proviene de una subida HTTP válida.'];
    }

    if ($size <= 0 || $size > MAX_TAMANYO_IMAGEN_BYTES) {
        $maxMb = round(MAX_TAMANYO_IMAGEN_BYTES / (1024 * 1024), 1);
        return ['ok' => false, 'subido' => false, 'ruta' => null, 'error' => "La imagen debe tener un tamaño entre 1 byte y {$maxMb} MB."];
    }

    // Inspección binaria real del tipo MIME (sin confiar en $_FILES['type'])
    $mimeReal = null;
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mimeReal = finfo_file($finfo, $tmpName);
            finfo_close($finfo);
        }
    }
    if (!$mimeReal && function_exists('mime_content_type')) {
        $mimeReal = @mime_content_type($tmpName);
    }
    if (!$mimeReal && function_exists('getimagesize')) {
        $infoImg = @getimagesize($tmpName);
        if (is_array($infoImg) && !empty($infoImg['mime'])) {
            $mimeReal = $infoImg['mime'];
        }
    }

    $mimesPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    if (!$mimeReal || !isset($mimesPermitidos[$mimeReal])) {
        return ['ok' => false, 'subido' => false, 'ruta' => null, 'error' => 'Formato de imagen no permitido. Solo se aceptan imágenes JPG, PNG, GIF o WEBP válidas.'];
    }

    $extFinal = $mimesPermitidos[$mimeReal];
    $subcarpeta = ($tipo === 'anuncio') ? 'anuncios' : 'perfiles';
    $dirFisico = __DIR__ . '/../img/' . $subcarpeta;

    if (!is_dir($dirFisico)) {
        if (!mkdir($dirFisico, 0755, true) && !is_dir($dirFisico)) {
            return ['ok' => false, 'subido' => false, 'ruta' => null, 'error' => 'No se pudo preparar el directorio de almacenamiento en el servidor.'];
        }
    }

    // Generación de nombre único libre de colisiones
    $prefijoLimpio = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$prefijo);
    if ($prefijoLimpio === '') {
        $prefijoLimpio = $subcarpeta;
    }
    $aleatorio = bin2hex(random_bytes(8));
    $nombreUnico = $prefijoLimpio . '_' . date('Ymd_His') . '_' . $aleatorio . '.' . $extFinal;
    $rutaDestinoFisica = $dirFisico . DIRECTORY_SEPARATOR . $nombreUnico;

    if (!move_uploaded_file($tmpName, $rutaDestinoFisica)) {
        return ['ok' => false, 'subido' => false, 'ruta' => null, 'error' => 'No se pudo mover la imagen subida a su ubicación definitiva.'];
    }

    return [
        'ok'     => true,
        'subido' => true,
        'ruta'   => '../img/' . $subcarpeta . '/' . $nombreUnico,
        'error'  => null,
    ];
}

/**
 * Elimina físicamente del servidor una imagen subida por un usuario.
 * Por seguridad, SOLO borra ficheros ubicados estrictamente dentro de
 * src/img/perfiles/ o src/img/anuncios/, protegiendo los recursos base del portal
 * (user.png, casa1..5.png, favicon.png) y previniendo path traversal.
 *
 * @param string|null $rutaRelativa Ruta almacenada en BD (ej. '../img/perfiles/xxx.png')
 * @return bool true si el fichero existía en carpeta gestionada y fue borrado; false en caso contrario.
 */
function borrarFicheroImagenSeguro($rutaRelativa)
{
    if (!is_string($rutaRelativa) || trim($rutaRelativa) === '') {
        return false;
    }

    $rutaNorm = str_replace('\\', '/', trim($rutaRelativa));
    if (preg_match('#^\.\./img/(perfiles|anuncios)/([a-zA-Z0-9._-]+)$#', $rutaNorm, $m) !== 1) {
        return false;
    }

    $subcarpeta = $m[1];
    $archivo = $m[2];

    $baseDir = realpath(__DIR__ . '/../img/' . $subcarpeta);
    if ($baseDir === false) {
        return false;
    }

    $rutaFisica = realpath($baseDir . DIRECTORY_SEPARATOR . $archivo);
    if ($rutaFisica === false || !is_file($rutaFisica)) {
        return false;
    }

    // Confirmar que la ruta resuelta permanece estrictamente dentro de $baseDir
    if (strpos($rutaFisica, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
        return false;
    }

    return @unlink($rutaFisica);
}

/**
 * Devuelve la ruta de imagen de perfil a mostrar (icono por defecto si no tiene foto).
 *
 * @param string|null $rutaFoto
 * @return string
 */
function obtenerUrlFotoPerfil($rutaFoto)
{
    if (!is_string($rutaFoto) || trim($rutaFoto) === '') {
        return RUTA_ICONO_USUARIO_DEFECTO;
    }
    return trim($rutaFoto);
}
