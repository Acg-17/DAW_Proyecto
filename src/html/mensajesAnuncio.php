<?php
/**
 * Página "Mensajes" de un anuncio (Área privada) - HabitaQ
 * Muestra la información básica del anuncio y todos los mensajes recibidos en él.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($id <= 0) {
    $id = 1;
}

if (obtenerConexionBD() !== null) {
    $detalleCheck = obtenerDetalleAnuncioBD($id);
    $usuarioBD = buscarUsuarioPorLogin($usuarioActual);
    if (!$detalleCheck || !$usuarioBD || empty($usuarioBD['id']) || (int)($detalleCheck['UsuarioId'] ?? 0) !== (int)$usuarioBD['id']) {
        header('Location: misAnuncios.php');
        exit;
    }
}

$anuncio = obtenerMensajesAnuncioBD($id);
$mensajes = $anuncio['Mensajes'] ?? [];
$totalMensajes = count($mensajes);
$title = 'Mensajes del Anuncio - ' . ($anuncio['Titulo'] ?? ('#' . $id));

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <header>
            <div>
                <h2><i class="fa-solid fa-envelope-open-text" role="img" aria-label="Mensajes"></i> Mensajes del Anuncio</h2>
                <p>Inmueble: <strong><?= e($anuncio['Titulo'] ?? ('Anuncio #' . $id)); ?></strong> (#<?= $id; ?>)</p>
            </div>
            <a href="verAnuncio.php?id=<?= $id; ?>" class="conBorde">
                <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a ver anuncio
            </a>
        </header>

        <section style="background-color: var(--color-superficie); border-left: 4px solid var(--color-primario); margin-bottom: 2rem;">
            <h3>Información básica del anuncio</h3>
            <p>
                <strong><?= e($anuncio['NomTVivienda'] ?? 'Vivienda'); ?></strong> en <strong><?= e($anuncio['NomTAnuncio'] ?? 'Venta'); ?></strong> &bull;
                <?= e($anuncio['Ciudad'] ?? ''); ?>, <?= e($anuncio['NomPais'] ?? 'España'); ?> &bull;
                Precio: <strong><?= number_format((float)($anuncio['Precio'] ?? 0), 2, ',', '.'); ?> €</strong>
            </p>
            <p>
                Total de mensajes recibidos en este anuncio: <strong><?= $totalMensajes; ?></strong>
            </p>
        </section>

        <section>
            <h3><i class="fa-solid fa-inbox" role="img" aria-label="Recibidos"></i> Listado de mensajes recibidos</h3>

            <?php if ($totalMensajes > 0): ?>
                <table style="width: 100%; margin-top: 1rem;">
                    <caption>Mensajes recibidos para este inmueble</caption>
                    <thead>
                        <tr>
                            <th scope="col">Remitente</th>
                            <th scope="col">Tipo de mensaje</th>
                            <th scope="col">Texto</th>
                            <th scope="col">Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mensajes as $msg): ?>
                            <tr>
                                <td><strong><?= e($msg['Remitente'] ?? 'Usuario'); ?></strong></td>
                                <td><?= e($msg['NomTMensaje'] ?? 'Consulta'); ?></td>
                                <td><?= nl2br(e($msg['Texto'] ?? '')); ?></td>
                                <td><?= !empty($msg['FRegistro']) ? date('d/m/Y H:i', strtotime($msg['FRegistro'])) : ''; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="padding: 1.5rem; background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde);">
                    Este anuncio no ha recibido ningún mensaje todavía.
                </p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="verAnuncio.php?id=<?= $id; ?>" class="conBorde">
                    <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a ver anuncio
                </a>
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis anuncios"></i> Volver a mis anuncios
                </a>
                <a href="misMensajes.php" class="conBorde">
                    <i class="fa-solid fa-envelope" role="img" aria-label="Centro de mensajes"></i> Todos mis mensajes
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
