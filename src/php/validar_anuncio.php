<?php
/**
 * Módulo de validación y filtrado en servidor para anuncios - HabitaQ (Práctica 10)
 * Compartido entre respuestaCrearAnuncio.php y respuestaModificarAnuncio.php.
 *
 * Aplica funciones de filtrado de PHP (filter_var), expresiones regulares y validaciones
 * de integridad referencial para garantizar que PHP y MySQL nunca fallen ante datos erróneos.
 */

/**
 * Valida y normaliza los campos de un anuncio (creación o modificación).
 *
 * @param array $entrada Array asociativo (habitualmente $_POST)
 * @return array ['datos' => array, 'errores' => array]
 */
function validarDatosAnuncioServidor(array $entrada)
{
    $errores = [];

    $titulo      = isset($entrada['titulo']) ? trim((string)$entrada['titulo']) : '';
    $tipoAnRaw   = isset($entrada['tipoAnuncio']) ? trim((string)$entrada['tipoAnuncio']) : '';
    $tipoVivRaw  = isset($entrada['tipoVivienda']) ? trim((string)$entrada['tipoVivienda']) : '';
    $precioRaw   = isset($entrada['precio']) ? trim((string)$entrada['precio']) : '';
    $ciudad      = isset($entrada['ciudad']) ? trim((string)$entrada['ciudad']) : '';
    $paisRaw     = isset($entrada['pais']) ? trim((string)$entrada['pais']) : '';
    $supRaw      = isset($entrada['superficie']) ? trim((string)$entrada['superficie']) : '';
    $habRaw      = isset($entrada['habitaciones']) ? trim((string)$entrada['habitaciones']) : '';
    $banRaw      = isset($entrada['banos']) ? trim((string)$entrada['banos']) : '';
    $plantaRaw   = isset($entrada['planta']) ? trim((string)$entrada['planta']) : '';
    $anyoRaw     = isset($entrada['anyo']) ? trim((string)$entrada['anyo']) : '';
    $descripcion = isset($entrada['descripcion']) ? trim((string)$entrada['descripcion']) : '';

    // 1. Título obligatorio
    if ($titulo === '') {
        $errores[] = 'El título del anuncio es obligatorio y no puede estar vacío.';
    } elseif (mb_strlen($titulo, 'UTF-8') > 255) {
        $errores[] = 'El título del anuncio no puede superar los 255 caracteres.';
    }

    // 2. Texto / descripción obligatorio
    if ($descripcion === '') {
        $errores[] = 'El texto descriptivo del anuncio es obligatorio y no puede estar vacío.';
    }

    // 3. Tipo de anuncio (clave ajena a TiposAnuncios)
    $tAnuncioId = null;
    $tAnuncioNombre = '';
    $tAnInt = filter_var($tipoAnRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    foreach (obtenerTiposAnunciosBD() as $ta) {
        if (($tAnInt !== false && (int)$ta['IdTAnuncio'] === (int)$tAnInt) || strcasecmp($ta['NomTAnuncio'], $tipoAnRaw) === 0) {
            $tAnuncioId = (int)$ta['IdTAnuncio'];
            $tAnuncioNombre = $ta['NomTAnuncio'];
            break;
        }
    }
    if ($tAnuncioId === null) {
        $errores[] = 'Debes seleccionar un tipo de anuncio válido.';
    }

    // 4. Tipo de vivienda (clave ajena a TiposViviendas)
    $tViviendaId = null;
    $tViviendaNombre = '';
    $tVivInt = filter_var($tipoVivRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    foreach (obtenerTiposViviendasBD() as $tv) {
        if (($tVivInt !== false && (int)$tv['IdTVivienda'] === (int)$tVivInt) || strcasecmp($tv['NomTVivienda'], $tipoVivRaw) === 0) {
            $tViviendaId = (int)$tv['IdTVivienda'];
            $tViviendaNombre = $tv['NomTVivienda'];
            break;
        }
    }
    if ($tViviendaId === null) {
        $errores[] = 'Debes seleccionar un tipo de vivienda válido.';
    }

    // 5. Precio (DECIMAL(12,2) NOT NULL)
    $precioNormalizado = str_replace(',', '.', $precioRaw);
    $precioVal = filter_var($precioNormalizado, FILTER_VALIDATE_FLOAT);
    if ($precioRaw === '' || $precioVal === false || $precioVal < 0 || $precioVal > 9999999999.99) {
        $errores[] = 'El precio debe ser un número válido mayor o igual que 0.';
        $precioVal = 0.0;
    }

    // 6. Ciudad (VARCHAR(100) NOT NULL)
    if ($ciudad === '') {
        $errores[] = 'La ciudad del inmueble es obligatoria.';
    } elseif (mb_strlen($ciudad, 'UTF-8') > 100) {
        $errores[] = 'La ciudad no puede superar los 100 caracteres.';
    }

    // 7. País (clave ajena a Paises NOT NULL)
    $paisId = null;
    $paisNombre = '';
    $paisInt = filter_var($paisRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    foreach (obtenerPaisesBD() as $p) {
        if (($paisInt !== false && (int)$p['IdPais'] === (int)$paisInt) || strcasecmp($p['NomPais'], $paisRaw) === 0) {
            $paisId = (int)$p['IdPais'];
            $paisNombre = $p['NomPais'];
            break;
        }
    }
    if ($paisId === null) {
        $errores[] = 'Debes seleccionar un país válido.';
    }

    // 8. Superficie (DECIMAL(10,2) NULL)
    $superficie = null;
    if ($supRaw !== '') {
        $supNorm = str_replace(',', '.', $supRaw);
        $supVal = filter_var($supNorm, FILTER_VALIDATE_FLOAT);
        if ($supVal === false || $supVal <= 0 || $supVal > 99999999.99) {
            $errores[] = 'La superficie debe ser un número positivo válido.';
        } else {
            $superficie = (float)$supVal;
        }
    }

    // 9. Habitaciones (INT NULL)
    $habitaciones = null;
    if ($habRaw !== '') {
        $habVal = filter_var($habRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
        if ($habVal === false) {
            $errores[] = 'El número de habitaciones debe ser un número entero entre 0 y 100.';
        } else {
            $habitaciones = (int)$habVal;
        }
    }

    // 10. Baños (INT NULL)
    $banos = null;
    if ($banRaw !== '') {
        $banVal = filter_var($banRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 50]]);
        if ($banVal === false) {
            $errores[] = 'El número de baños debe ser un número entero entre 0 y 50.';
        } else {
            $banos = (int)$banVal;
        }
    }

    // 11. Planta (INT NULL)
    $planta = null;
    if ($plantaRaw !== '') {
        $plantaVal = filter_var($plantaRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => -10, 'max_range' => 200]]);
        if ($plantaVal === false) {
            $errores[] = 'La planta debe ser un número entero válido (por ejemplo: -1, 0, 1, 2...).';
        } else {
            $planta = (int)$plantaVal;
        }
    }

    // 12. Año de construcción (INT NULL)
    $anyo = null;
    if ($anyoRaw !== '') {
        $anyoActualMax = (int)date('Y') + 5;
        $anyoVal = filter_var($anyoRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1800, 'max_range' => $anyoActualMax]]);
        if ($anyoVal === false) {
            $errores[] = 'El año de construcción debe ser un entero válido entre 1800 y ' . $anyoActualMax . '.';
        } else {
            $anyo = (int)$anyoVal;
        }
    }

    return [
        'datos' => [
            'titulo'             => $titulo,
            'tipoAnuncio_id'     => $tAnuncioId,
            'tipoAnuncio'        => $tAnuncioNombre,
            'tipoVivienda_id'    => $tViviendaId,
            'tipoVivienda'       => $tViviendaNombre,
            'precio'             => (float)$precioVal,
            'precio_raw'         => $precioRaw,
            'ciudad'             => $ciudad,
            'pais_id'            => $paisId,
            'pais'               => $paisNombre,
            'superficie'         => $superficie,
            'superficie_raw'     => $supRaw,
            'habitaciones'       => $habitaciones,
            'habitaciones_raw'   => $habRaw,
            'banos'              => $banos,
            'banos_raw'          => $banRaw,
            'planta'             => $planta,
            'planta_raw'         => $plantaRaw,
            'anyo'               => $anyo,
            'anyo_raw'           => $anyoRaw,
            'descripcion'        => $descripcion,
        ],
        'errores' => $errores,
    ];
}

/**
 * Valida los datos de una fotografía añadida a un anuncio (Práctica 10).
 * Comprueba título obligatorio, texto alternativo obligatorio (>= 10 caracteres y sin
 * prefijos redundantes como "foto", "imagen", "texto", etc.) y ruta de fichero.
 *
 * @param array $entrada
 * @param array $archivos ($_FILES)
 * @return array ['datos' => array, 'errores' => array]
 */
function validarDatosFotoServidor(array $entrada, array $archivos = [])
{
    $errores = [];

    $anuncioId  = filter_var($entrada['anuncio'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $tituloFoto = isset($entrada['tituloFoto']) ? trim((string)$entrada['tituloFoto']) : '';
    $textoAlt   = isset($entrada['textoAlt']) ? trim((string)$entrada['textoAlt']) : '';
    $rutaManual = isset($entrada['fotoRuta']) ? trim((string)$entrada['fotoRuta']) : '';

    if ($anuncioId === false) {
        $errores[] = 'Debes seleccionar un anuncio válido al que asociar la fotografía.';
    }

    if ($tituloFoto === '') {
        $errores[] = 'El título de la fotografía es obligatorio y no puede estar vacío.';
    } elseif (mb_strlen($tituloFoto, 'UTF-8') > 255) {
        $errores[] = 'El título de la fotografía no puede superar los 255 caracteres.';
    }

    if ($textoAlt === '') {
        $errores[] = 'El texto alternativo es obligatorio y no puede estar vacío.';
    } else {
        if (mb_strlen($textoAlt, 'UTF-8') < 10) {
            $errores[] = 'El texto alternativo debe tener una longitud mínima de 10 caracteres.';
        }
        if (mb_strlen($textoAlt, 'UTF-8') > 255) {
            $errores[] = 'El texto alternativo no puede superar los 255 caracteres.';
        }
        // No puede empezar por texto redundante: "foto", "fotografía", "imagen", "texto", "gráfico", etc.
        if (preg_match('/^(foto(graf[ií]a)?|imagen|texto|gr[aá]fico)(\s|$|[:.,;-])/iu', $textoAlt)) {
            $errores[] = 'El texto alternativo no debe empezar por términos redundantes como "foto", "imagen" o "texto".';
        }
    }

    // Determinar nombre del fichero (en Práctica 10 el fichero se sube a mano al servidor; no se mueve $_FILES)
    $nombreArchivo = '';
    if ($rutaManual !== '') {
        $nombreArchivo = $rutaManual;
    } elseif (!empty($archivos['foto']['name'])) {
        $nombreArchivo = basename((string)$archivos['foto']['name']);
    }

    if ($nombreArchivo === '') {
        $errores[] = 'Debes indicar el nombre del fichero de la fotografía o seleccionarlo.';
    } else {
        // Evitar directory traversal y normalizar a ../img/<archivo> si solo se indicó el nombre
        $nombreArchivo = str_replace('\\', '/', $nombreArchivo);
        if (strpos($nombreArchivo, '../img/') === 0) {
            $soloBase = basename($nombreArchivo);
            $rutaFinal = '../img/' . $soloBase;
        } else {
            $soloBase = basename($nombreArchivo);
            $rutaFinal = '../img/' . $soloBase;
        }
        if (!preg_match('/^[a-zA-Z0-9._-]+\.(png|jpe?g|gif|webp)$/i', $soloBase)) {
            $errores[] = 'El fichero de imagen debe tener un nombre válido y extensión .png, .jpg, .jpeg, .gif o .webp.';
        }
    }

    return [
        'datos' => [
            'anuncio_id' => $anuncioId !== false ? (int)$anuncioId : 0,
            'titulo'     => $tituloFoto,
            'alt'        => $textoAlt,
            'foto'       => $rutaFinal ?? '',
        ],
        'errores' => $errores,
    ];
}
