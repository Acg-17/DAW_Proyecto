<?php
/**
 * Página "Eliminar foto" (Confirmación previa) - HabitaQ (Área privada - Práctica 10)
 * Solicita confirmación antes de eliminar una fotografía de la base de datos.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$idFoto = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idFoto === false || $idFoto === null) {
    header('Location: misAnuncios.php');
    exit;
}

$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
$foto = ($usuarioBD && !empty($usuarioBD['id']))
    ? obtenerFotoPropiaBD((int)$idFoto, (int)$usuarioBD['id'])
    : null;

$title = 'Confirmar Eliminación de Fotografía';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-trash" role="img" aria-label="Eliminar"></i> Confirmar Eliminación de Fotografía</h2>

            <?php if (!$foto): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <p>La fotografía solicitada no existe o no tienes permiso para eliminarla.</p>
                </div>
                <p><a href="misAnuncios.php" class="conBorde">Volver a mis anuncios</a></p>
            <?php else: ?>
                <p>¿Estás seguro de que deseas eliminar esta fotografía de la base de datos? Esta acción no se puede deshacer.</p>

                <fieldset>
                    <legend>Fotografía seleccionada</legend>
                    <p>Anuncio asociado: <strong>#<?= (int)$foto['IdAnuncio']; ?> - <?= e($foto['AnuncioTitulo']); ?></strong></p>
                    <p>Título: <strong><?= e($foto['Titulo'] ?: 'Sin título'); ?></strong></p>
                    <p>Texto alternativo: <strong><?= e($foto['Alternativo']); ?></strong></p>
                    <p style="margin-top: 1rem;">
                        <img src="<?= e($foto['Foto']); ?>" alt="<?= e($foto['Alternativo']); ?>" style="max-width: 320px; width: 100%; border-radius: 6px; border: 1px solid var(--color-borde);">
                    </p>
                </fieldset>

                <form method="post" action="respuestaEliminarFoto.php" novalidate style="margin-top: 1.5rem;">
                    <input type="hidden" name="id" value="<?= (int)$foto['IdFoto']; ?>">
                    <input type="hidden" name="confirmar" value="1">
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                        <input type="submit" value="Sí, eliminar fotografía definitivamente">
                        <a href="verFotosPrivado.php?id=<?= (int)$foto['IdAnuncio']; ?>" class="conBorde">Cancelar y volver a la galería</a>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
