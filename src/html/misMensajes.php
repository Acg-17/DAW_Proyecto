<?php
/**
 * Página "Mis mensajes" - HabitaQ
 * Presenta las comunicaciones recibidas y enviadas como tarjetas desplegables.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$datosMensajes = obtenerMensajesUsuarioBD($usuarioActual);
$recibidos = $datosMensajes['recibidos'] ?? [];
$enviados = $datosMensajes['enviados'] ?? [];
$totalRecibidos = count($recibidos);
$totalEnviados = count($enviados);

$title = 'Mis Mensajes';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <header>
            <div>
                <h2><i class="fa-solid fa-envelope" role="img" aria-label="Mensajes"></i> Centro de Mensajes</h2>
                <p>Pulsa en cualquier mensaje para desplegar su contenido completo.</p>
            </div>
            <a href="menuUsuario.php" class="conBorde"><i class="fa-solid fa-user" role="img" aria-label="Perfil"></i> Mi perfil</a>
        </header>

        <section>
            <h3><i class="fa-solid fa-inbox" role="img" aria-label="Recibidos"></i> Mensajes Recibidos (<?= $totalRecibidos; ?>)</h3>
            <?php if ($totalRecibidos > 0): ?>
                <div class="lista-mensajes">
                    <?php foreach ($recibidos as $idx => $msg): ?>
                        <details class="mensaje-desplegable" <?= $idx === 0 ? 'open' : ''; ?>>
                            <summary>
                                <div class="mensaje-resumen-izq">
                                    <strong><?= e($msg['OtroUsuario']); ?></strong>
                                    <span class="mensaje-badge"><?= e($msg['NomTMensaje']); ?></span>
                                    <span>&bull; <?= e($msg['AnuncioTitulo']); ?></span>
                                </div>
                                <div class="mensaje-resumen-der">
                                    <span><?= !empty($msg['FRegistro']) ? date('d/m/Y H:i', strtotime($msg['FRegistro'])) : ''; ?></span>
                                    <i class="fa-solid fa-chevron-down" role="img" aria-label="Desplegar"></i>
                                </div>
                            </summary>
                            <div class="mensaje-cuerpo">
                                <p><?= nl2br(e($msg['Texto'])); ?></p>
                                <p>
                                    <a href="verAnuncio.php?id=<?= (int)$msg['IdAnuncio']; ?>" class="conBorde">
                                        <i class="fa-solid fa-house" role="img" aria-label="Anuncio"></i> Ver anuncio: <?= e($msg['AnuncioTitulo']); ?>
                                    </a>
                                </p>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No has recibido ningún mensaje todavía.</p>
            <?php endif; ?>
        </section>

        <section>
            <h3><i class="fa-solid fa-paper-plane" role="img" aria-label="Enviados"></i> Mensajes Enviados (<?= $totalEnviados; ?>)</h3>
            <?php if ($totalEnviados > 0): ?>
                <div class="lista-mensajes">
                    <?php foreach ($enviados as $msg): ?>
                        <details class="mensaje-desplegable">
                            <summary>
                                <div class="mensaje-resumen-izq">
                                    <strong>Para: <?= e($msg['OtroUsuario']); ?></strong>
                                    <span class="mensaje-badge"><?= e($msg['NomTMensaje']); ?></span>
                                    <span>&bull; <?= e($msg['AnuncioTitulo']); ?></span>
                                </div>
                                <div class="mensaje-resumen-der">
                                    <span><?= !empty($msg['FRegistro']) ? date('d/m/Y H:i', strtotime($msg['FRegistro'])) : ''; ?></span>
                                    <i class="fa-solid fa-chevron-down" role="img" aria-label="Desplegar"></i>
                                </div>
                            </summary>
                            <div class="mensaje-cuerpo">
                                <p><?= nl2br(e($msg['Texto'])); ?></p>
                                <p>
                                    <a href="detalleAdd.php?id=<?= (int)$msg['IdAnuncio']; ?>" class="conBorde">
                                        <i class="fa-solid fa-house" role="img" aria-label="Anuncio"></i> Ver anuncio: <?= e($msg['AnuncioTitulo']); ?>
                                    </a>
                                </p>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No has enviado ningún mensaje todavía.</p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="menuUsuario.php" class="conBorde"><i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a mi perfil</a>
                <a href="misAnuncios.php" class="conBorde"><i class="fa-solid fa-list-check" role="img" aria-label="Anuncios"></i> Ver mis anuncios</a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
