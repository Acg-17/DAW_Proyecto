<?php
/**
 * Página "Enviar Mensaje al Anunciante" - HabitaQ
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($id <= 0) {
    $id = 1;
}

$anuncioBD = obtenerDetalleAnuncioBD($id);
if ($anuncioBD !== null) {
    $anuncio = [
        'titulo'        => $anuncioBD['Titulo'],
        'ciudad'        => $anuncioBD['Ciudad'],
        'usuario'       => $anuncioBD['NomUsuario'],
        'usuario_login' => $anuncioBD['NomUsuario'],
    ];
} else {
    $anuncio = obtenerDatosAnuncio($id);
}
$tiposMensajesBD = obtenerTiposMensajesBD();
$propietarioLogin = (string)($anuncio['usuario_login'] ?? ($anuncio['usuario'] ?? ''));
$esPropioAnuncio = ($propietarioLogin !== '' && strcasecmp($usuarioActual, $propietarioLogin) === 0);

$title = 'Contactar con el Anunciante';
$esRegistrado = true;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-paper-plane" role="img" aria-label="Contactar"></i> Contactar con el Anunciante</h2>

            <?php if ($esPropioAnuncio): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <p><strong>No puedes enviarte un mensaje a ti mismo sobre tu propio anuncio.</strong></p>
                </div>
                <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="verAnuncio.php?id=<?= $id; ?>" class="conBorde">
                        <i class="fa-solid fa-gear" role="img" aria-label="Gestionar"></i> Gestionar mi anuncio
                    </a>
                    <a href="detalleAdd.php?id=<?= $id; ?>" class="conBorde">
                        <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a la ficha del inmueble
                    </a>
                </div>
            <?php else: ?>
                <p>Envía tu consulta o propuesta directamente al propietario del inmueble: <strong><?= e($anuncio['titulo']); ?></strong> (<?= e($anuncio['ciudad']); ?>).</p>

                <form method="post" action="respuestaMensaje.php" novalidate>
                    <input type="hidden" name="anuncioId" value="<?= $id; ?>">
                    <input type="hidden" name="anuncioTitulo" value="<?= e($anuncio['titulo']); ?>">
                    <input type="hidden" name="destinatario" value="<?= e($anuncio['usuario']); ?>">

                    <fieldset>
                        <legend>Detalles del mensaje</legend>

                        <label for="nombreRemitente">Tu nombre completo: *</label>
                        <input type="text" name="nombreRemitente" id="nombreRemitente" value="<?= e($usuarioActual ?: ''); ?>" placeholder="Introduce tu nombre">

                        <label for="emailRemitente">Tu correo electrónico: *</label>
                        <input type="email" name="emailRemitente" id="emailRemitente" placeholder="nombre@correo.com">

                        <label for="messageType">Tipo de comunicación: *</label>
                        <select name="messageType" id="messageType">
                            <?php foreach ($tiposMensajesBD as $tm): ?>
                                <option value="<?= (int)$tm['IdTMensaje']; ?>"><?= e($tm['NomTMensaje']); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label for="message">Texto del mensaje: *</label>
                        <textarea name="message" id="message" placeholder="Escribe aquí tu consulta detallada..."></textarea>

                        <input type="submit" value="Enviar Mensaje &rarr;">
                    </fieldset>
                </form>

                <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="detalleAdd.php?id=<?= $id; ?>" class="conBorde">
                        <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a la ficha del inmueble
                    </a>
                </div>
            <?php endif; ?>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
