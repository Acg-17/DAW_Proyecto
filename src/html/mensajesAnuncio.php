<?php
/**
 * Página "Mensajes" de un anuncio (Área privada) - HabitaQ
 * Muestra la información básica del anuncio y los mensajes recibidos como tarjetas desplegables.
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
            <h3><i class="fa-solid fa-inbox" role="img" aria-label="Recibidos"></i> Mensajes recibidos (<?= $totalMensajes; ?>)</h3>

            <?php if ($totalMensajes > 0): ?>
                <div class="lista-mensajes">
                    <?php foreach ($mensajes as $idx => $msg): ?>
                        <details class="mensaje-desplegable" <?= $idx === 0 ? 'open' : ''; ?>>
                            <summary>
                                <div class="mensaje-resumen-izq">
                                    <strong><?= e($msg['Remitente']); ?></strong>
                                    <span class="mensaje-badge"><?= e($msg['NomTMensaje']); ?></span>
                                </div>
                                <div class="mensaje-resumen-der">
                                    <span><?= !empty($msg['FRegistro']) ? date('d/m/Y H:i', strtotime($msg['FRegistro'])) : ''; ?></span>
                                    <i class="fa-solid fa-chevron-down" role="img" aria-label="Desplegar"></i>
                                </div>
                            </summary>
                            <div class="mensaje-cuerpo">
                                <p><?= nl2br(e($msg['Texto'])); ?></p>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>Este anuncio todavía no ha recibido ningún mensaje.</p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="verAnuncio.php?id=<?= $id; ?>" class="conBorde">
                    <i class="fa-solid fa-eye" role="img" aria-label="Anuncio"></i> Volver al anuncio
                </a>
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis Anuncios"></i> Ir a mis anuncios
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
