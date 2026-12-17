<?php
/**
 * Respuesta Página "Eliminar foto" - HabitaQ (Área privada - Práctica 10)
 * Ejecuta el borrado del registro en la tabla Fotos tras la confirmación del usuario.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['confirmar'])) {
    header('Location: misAnuncios.php');
    exit;
}

$idFoto    = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
$errores   = [];
$idAnuncio = null;

if ($idFoto === false || $idFoto === null) {
    $errores[] = 'El identificador de la fotografía no es válido.';
}
if (!$usuarioBD || empty($usuarioBD['id'])) {
    $errores[] = 'No se pudo identificar tu usuario en la base de datos.';
}

if (empty($errores)) {
    $resDel = eliminarFotoBD((int)$idFoto, (int)$usuarioBD['id']);
    if (!$resDel['ok']) {
        $errores[] = $resDel['error'];
    } else {
        $idAnuncio = $resDel['idAnuncio'];
    }
}

$title = empty($errores) ? 'Fotografía Eliminada' : 'Error al Eliminar Fotografía';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <?php if (!empty($errores)): ?>
                <h2><i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Error"></i> No se pudo eliminar la fotografía</h2>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <ul>
                        <?php foreach ($errores as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Borrado"></i> Borrado realizado</h2>
                <p>La fotografía <strong>#<?= (int)$idFoto; ?></strong> ha sido eliminada correctamente tanto de la base de datos como del servidor.</p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <?php if ($idAnuncio !== null): ?>
                    <a href="verFotosPrivado.php?id=<?= (int)$idAnuncio; ?>" class="conBorde">
                        <i class="fa-solid fa-images" role="img" aria-label="Galería"></i> Volver a la galería del anuncio
                    </a>
                    <a href="verAnuncio.php?id=<?= (int)$idAnuncio; ?>" class="conBorde">
                        <i class="fa-solid fa-eye" role="img" aria-label="Anuncio"></i> Volver al anuncio
                    </a>
                <?php endif; ?>
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis Anuncios"></i> Volver a mis anuncios
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
