<?php
/**
 * Respuesta Página "Eliminar anuncio" - HabitaQ (Área privada - Práctica 10)
 * Ejecuta el borrado en BD tras la confirmación del usuario.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['confirmar'])) {
    header('Location: misAnuncios.php');
    exit;
}

$idAnuncio = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
$errores = [];

if ($idAnuncio === false || $idAnuncio === null) {
    $errores[] = 'El identificador del anuncio no es válido.';
}
if (!$usuarioBD || empty($usuarioBD['id'])) {
    $errores[] = 'No se pudo identificar tu usuario en la base de datos.';
}

if (empty($errores)) {
    $resDel = eliminarAnuncioBD((int)$idAnuncio, (int)$usuarioBD['id']);
    if (!$resDel['ok']) {
        $errores[] = $resDel['error'];
    }
}

$title = empty($errores) ? 'Anuncio Eliminado' : 'Error al Eliminar Anuncio';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <?php if (!empty($errores)): ?>
                <h2><i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Error"></i> No se pudo eliminar el anuncio</h2>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <ul>
                        <?php foreach ($errores as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Borrado"></i> Borrado realizado</h2>
                <p>El anuncio <strong>#<?= (int)$idAnuncio; ?></strong>, sus datos asociados y todos sus ficheros de fotografías han sido eliminados correctamente del servidor.</p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis Anuncios"></i> Volver a mis anuncios
                </a>
                <a href="menuUsuario.php" class="conBorde">
                    <i class="fa-solid fa-user" role="img" aria-label="Perfil"></i> Panel de usuario
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
