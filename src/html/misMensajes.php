<?php
/**
 * Página "Mis mensajes" - HabitaQ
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
                <h2><i class="fa-solid fa-envelope" role="img" aria-label="Mensajes"></i> Centro de Mensajes de <?= e($usuarioActual); ?></h2>
                <p>Historial de comunicaciones recibidas y enviadas a través del portal inmobiliario.</p>
            </div>
            <a href="menuUsuario.php" class="conBorde"><i class="fa-solid fa-user" role="img" aria-label="Perfil"></i> Mi perfil</a>
        </header>

        <section>
            <h3><i class="fa-solid fa-inbox" role="img" aria-label="Recibidos"></i> Mensajes Recibidos (<?= $totalRecibidos; ?>)</h3>
            <?php if ($totalRecibidos > 0): ?>
                <table style="width: 100%;">
                    <caption>Buzón de entrada de comunicaciones</caption>
                    <thead>
                        <tr>
                            <th scope="col">Remitente</th>
                            <th scope="col">Anuncio de referencia</th>
                            <th scope="col">Tipo de mensaje</th>
                            <th scope="col">Contenido del mensaje</th>
                            <th scope="col">Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recibidos as $msg): ?>
                            <tr>
                                <td><strong><?= e($msg['OtroUsuario']); ?></strong></td>
                                <td><a href="verAnuncio.php?id=<?= (int)$msg['IdAnuncio']; ?>"><?= e($msg['AnuncioTitulo']); ?></a></td>
                                <td><?= e($msg['NomTMensaje']); ?></td>
                                <td><?= nl2br(e($msg['Texto'])); ?></td>
                                <td><?= !empty($msg['FRegistro']) ? date('d/m/Y H:i', strtotime($msg['FRegistro'])) : ''; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No has recibido ningún mensaje todavía.</p>
            <?php endif; ?>
        </section>

        <section>
            <h3><i class="fa-solid fa-paper-plane" role="img" aria-label="Enviados"></i> Mensajes Enviados (<?= $totalEnviados; ?>)</h3>
            <?php if ($totalEnviados > 0): ?>
                <table style="width: 100%;">
                    <caption>Registro de comunicaciones remitidas</caption>
                    <thead>
                        <tr>
                            <th scope="col">Destinatario</th>
                            <th scope="col">Anuncio de referencia</th>
                            <th scope="col">Tipo de comunicación</th>
                            <th scope="col">Mensaje enviado</th>
                            <th scope="col">Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enviados as $msg): ?>
                            <tr>
                                <td><strong><?= e($msg['OtroUsuario']); ?></strong></td>
                                <td><a href="detalleAdd.php?id=<?= (int)$msg['IdAnuncio']; ?>"><?= e($msg['AnuncioTitulo']); ?></a></td>
                                <td><?= e($msg['NomTMensaje']); ?></td>
                                <td><?= nl2br(e($msg['Texto'])); ?></td>
                                <td><?= !empty($msg['FRegistro']) ? date('d/m/Y H:i', strtotime($msg['FRegistro'])) : ''; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
