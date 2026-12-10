<?php
/**
 * Respuesta Página "Modificar anuncio" - HabitaQ (Área privada - Práctica 10)
 * Valida con validar_anuncio.php, verifica propiedad y actualiza en la tabla Anuncios.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/validar_anuncio.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: misAnuncios.php');
    exit;
}

$idAnuncio = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idAnuncio === false || $idAnuncio === null) {
    header('Location: misAnuncios.php');
    exit;
}

$validacion = validarDatosAnuncioServidor($_POST);
$datos      = $validacion['datos'];
$errores    = $validacion['errores'];

$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
$anuncioActual = obtenerDetalleAnuncioBD((int)$idAnuncio);

if (!$usuarioBD || empty($usuarioBD['id']) || !$anuncioActual || (int)($anuncioActual['UsuarioId'] ?? 0) !== (int)$usuarioBD['id']) {
    $errores[] = 'No tienes permiso para modificar este anuncio o el anuncio ya no existe.';
}

if (empty($errores)) {
    $resUpd = actualizarAnuncioBD((int)$idAnuncio, (int)$usuarioBD['id'], $datos);
    if (!$resUpd['ok']) {
        $errores[] = $resUpd['error'];
    }
}

if (!empty($errores)) {
    guardarFlashdata('error_modificar_anuncio', $errores);
    guardarFlashdata('datos_modificar_anuncio', [
        'titulo'       => $datos['titulo'],
        'tipoAnuncio'  => $datos['tipoAnuncio_id'] ?? ($_POST['tipoAnuncio'] ?? ''),
        'tipoVivienda' => $datos['tipoVivienda_id'] ?? ($_POST['tipoVivienda'] ?? ''),
        'precio'       => $datos['precio_raw'],
        'ciudad'       => $datos['ciudad'],
        'pais'         => $datos['pais_id'] ?? ($_POST['pais'] ?? ''),
        'superficie'   => $datos['superficie_raw'],
        'habitaciones' => $datos['habitaciones_raw'],
        'banos'        => $datos['banos_raw'],
        'planta'       => $datos['planta_raw'],
        'anyo'         => $datos['anyo_raw'],
        'descripcion'  => $datos['descripcion'],
    ]);
    header('Location: modificarAnuncio.php?id=' . (int)$idAnuncio);
    exit;
}

$title = 'Anuncio Modificado';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Modificación realizada, tu anuncio es:</h2>
            <p>Los datos del anuncio <strong>#<?= (int)$idAnuncio; ?></strong> se han actualizado correctamente en la base de datos.</p>

            <fieldset>
                <legend>Datos actualizados del anuncio</legend>
                <p>Título: <strong><?= e($datos['titulo']); ?></strong></p>
                <p>Operación: <strong><?= e($datos['tipoAnuncio']); ?></strong> &bull; Tipo de vivienda: <strong><?= e($datos['tipoVivienda']); ?></strong></p>
                <p>Precio: <strong><?= number_format((float)$datos['precio'], 2, ',', '.'); ?> €</strong></p>
                <p>Ubicación: <strong><?= e($datos['ciudad']); ?>, <?= e($datos['pais']); ?></strong></p>
                <p>Texto: <strong><?= nl2br(e($datos['descripcion'])); ?></strong></p>
            </fieldset>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="verAnuncio.php?id=<?= (int)$idAnuncio; ?>" class="conBorde">
                    <i class="fa-solid fa-eye" role="img" aria-label="Ver"></i> Ver ficha del anuncio
                </a>
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis Anuncios"></i> Volver a mis anuncios
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
