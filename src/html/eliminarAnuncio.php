<?php
/**
 * Página "Eliminar anuncio" (Confirmación previa) - HabitaQ (Área privada - Práctica 10)
 * Solicita confirmación explícita al usuario antes de eliminar el anuncio y sus datos asociados.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    header('Location: misAnuncios.php');
    exit;
}

$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
$anuncio = obtenerDetalleAnuncioBD((int)$id);
$sinPermiso = (!$anuncio || !$usuarioBD || (int)($anuncio['UsuarioId'] ?? 0) !== (int)($usuarioBD['id'] ?? -1));
$numFotos = !$sinPermiso ? contarFotosAnuncioBD((int)$id) : 0;

$title = 'Confirmar Eliminación de Anuncio';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-trash" role="img" aria-label="Eliminar"></i> Confirmar Eliminación de Anuncio</h2>

            <?php if ($sinPermiso): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <p>El anuncio solicitado no existe o no tienes permiso para eliminarlo.</p>
                </div>
                <p><a href="misAnuncios.php" class="conBorde">Volver a mis anuncios</a></p>
            <?php else: ?>
                <p>¿Estás seguro de que deseas eliminar definitivamente este anuncio y todos sus datos asociados (fotografías registradas en base de datos, mensajes y solicitudes)? Esta acción no se puede deshacer.</p>

                <fieldset>
                    <legend>Resumen del anuncio a eliminar</legend>
                    <p>Identificador: <strong>#<?= (int)$id; ?></strong></p>
                    <p>Título: <strong><?= e($anuncio['Titulo']); ?></strong></p>
                    <p>Tipo: <strong><?= e($anuncio['TipoAnuncio']); ?></strong> &bull; <strong><?= e($anuncio['TipoVivienda']); ?></strong></p>
                    <p>Ubicación: <strong><?= e($anuncio['Ciudad']); ?>, <?= e($anuncio['NomPais']); ?></strong></p>
                    <p>Precio: <strong><?= number_format((float)$anuncio['Precio'], 2, ',', '.'); ?> €</strong></p>
                    <p>Fotografías asociadas en base de datos: <strong><?= (int)$numFotos; ?></strong></p>
                </fieldset>

                <form method="post" action="respuestaEliminarAnuncio.php" novalidate style="margin-top: 1.5rem;">
                    <input type="hidden" name="id" value="<?= (int)$id; ?>">
                    <input type="hidden" name="confirmar" value="1">
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                        <input type="submit" value="Sí, eliminar anuncio definitivamente">
                        <a href="verAnuncio.php?id=<?= (int)$id; ?>" class="conBorde">Cancelar y volver al anuncio</a>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
