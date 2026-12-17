<?php
/**
 * Respuesta Página "Añadir foto a anuncio" - HabitaQ (Área privada - Práctica 11)
 * Valida título, texto alternativo (>= 10 chars, sin prefijos redundantes) y sube el
 * fichero de forma segura a src/img/anuncios/ con nombre único, insertando en Fotos.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/validar_anuncio.php');
require_once(__DIR__ . '/../php/ficheros.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: anadirFoto.php');
    exit;
}

$validacion = validarDatosFotoServidor($_POST, $_FILES);
$datos      = $validacion['datos'];
$errores    = $validacion['errores'];

$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
if (!$usuarioBD || empty($usuarioBD['id'])) {
    $errores[] = 'No se pudo identificar tu usuario en la base de datos.';
}

// Verificar propiedad del anuncio ANTES de mover el archivo al disco
if (empty($errores)) {
    $adCheck = obtenerDetalleAnuncioBD((int)$datos['anuncio_id']);
    if (!$adCheck || (int)($adCheck['UsuarioId'] ?? 0) !== (int)$usuarioBD['id']) {
        $errores[] = 'El anuncio seleccionado no existe o no pertenece a tu cuenta.';
    }
}

$rutaSubida = null;
if (empty($errores)) {
    $resSubida = procesarSubidaImagenSegura($_FILES['foto'], 'anuncio', 'ad_' . (int)$datos['anuncio_id']);
    if (!$resSubida['ok'] || !$resSubida['subido']) {
        $errores[] = $resSubida['error'] ?? 'No se pudo subir el fichero de imagen.';
    } else {
        $rutaSubida = $resSubida['ruta'];
        $datos['foto'] = $rutaSubida;
    }
}

$nuevaFotoId = null;
if (empty($errores)) {
    $resIns = insertarFotoBD((int)$usuarioBD['id'], $datos);
    if (!$resIns['ok']) {
        $errores[] = $resIns['error'];
        // Limpiar archivo físico si falló el INSERT en BD
        if ($rutaSubida !== null) {
            borrarFicheroImagenSeguro($rutaSubida);
        }
    } else {
        $nuevaFotoId = (int)$resIns['id'];
    }
}

if (!empty($errores)) {
    guardarFlashdata('error_anadir_foto', $errores);
    guardarFlashdata('datos_anadir_foto', [
        'anuncio'    => $_POST['anuncio'] ?? '',
        'tituloFoto' => $_POST['tituloFoto'] ?? '',
        'textoAlt'   => $_POST['textoAlt'] ?? '',
    ]);
    $idFijo = filter_input(INPUT_POST, 'idFijo', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $redir = ($idFijo !== false && $idFijo !== null) ? 'anadirFoto.php?id=' . (int)$idFijo : 'anadirFoto.php';
    header('Location: ' . $redir);
    exit;
}

$title = 'Fotografía Añadida';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Inserción realizada, la nueva foto es:</h2>
            <p>La fotografía se ha subido al servidor y registrado en la base de datos (ID <strong>#<?= $nuevaFotoId; ?></strong>) para el anuncio <strong>#<?= (int)$datos['anuncio_id']; ?></strong>.</p>

            <fieldset>
                <legend>Resumen de la nueva fotografía</legend>
                <p>Título: <strong><?= e($datos['titulo']); ?></strong></p>
                <p>Texto alternativo: <strong><?= e($datos['alt']); ?></strong></p>
                <p>Fichero almacenado: <code><?= e($datos['foto']); ?></code></p>
                <p style="margin-top: 1rem;">
                    <img src="<?= e($datos['foto']); ?>" alt="<?= e($datos['alt']); ?>" style="max-width: 360px; width: 100%; border-radius: 6px; border: 1px solid var(--color-borde);">
                </p>
            </fieldset>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="anadirFoto.php?id=<?= (int)$datos['anuncio_id']; ?>" class="conBorde">
                    <i class="fa-solid fa-camera" role="img" aria-label="Añadir otra"></i> Añadir otra fotografía a este anuncio
                </a>
                <a href="verFotosPrivado.php?id=<?= (int)$datos['anuncio_id']; ?>" class="conBorde">
                    <i class="fa-solid fa-images" role="img" aria-label="Galería"></i> Ver galería del anuncio
                </a>
                <a href="verAnuncio.php?id=<?= (int)$datos['anuncio_id']; ?>" class="conBorde">
                    <i class="fa-solid fa-eye" role="img" aria-label="Anuncio"></i> Volver al anuncio
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
