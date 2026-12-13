<?php
/**
 * Respuesta a "Enviar Mensaje" - HabitaQ (Área privada - Práctica 10)
 * Valida los datos en servidor e inserta el mensaje en la tabla Mensajes.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: indexRegistrado.php');
    exit;
}

$tiposValidos = [];
foreach (obtenerTiposMensajesBD() as $tm) {
    $tiposValidos[(int)$tm['IdTMensaje']] = $tm['NomTMensaje'];
}

$anuncioId       = filter_input(INPUT_POST, 'anuncioId', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$anuncioTitulo   = isset($_POST['anuncioTitulo']) ? trim((string)$_POST['anuncioTitulo']) : 'Inmueble HabitaQ';
$destinatario    = isset($_POST['destinatario']) ? trim((string)$_POST['destinatario']) : 'Propietario';
$nombreRemitente = isset($_POST['nombreRemitente']) ? trim((string)$_POST['nombreRemitente']) : $usuarioActual;
$emailRemitente  = isset($_POST['emailRemitente']) ? trim((string)$_POST['emailRemitente']) : '';
$messageType     = filter_input(INPUT_POST, 'messageType', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$message         = isset($_POST['message']) ? trim((string)$_POST['message']) : '';

$errores = [];

if ($anuncioId === false || $anuncioId === null) {
    $errores[] = 'El identificador del anuncio no es válido.';
    $anuncioId = 1;
}

if ($messageType === false || $messageType === null || !array_key_exists((int)$messageType, $tiposValidos)) {
    $errores[] = 'El tipo de comunicación seleccionado no es válido.';
}

if ($message === '') {
    $errores[] = 'El contenido del mensaje es obligatorio y no puede estar vacío ni contener solo espacios.';
} elseif (mb_strlen($message, 'UTF-8') > 4000) {
    $errores[] = 'El contenido del mensaje no puede superar los 4000 caracteres.';
}

$usuarioOrigenBD = buscarUsuarioPorLogin($usuarioActual);
if (!$usuarioOrigenBD || empty($usuarioOrigenBD['id'])) {
    $errores[] = 'No se pudo identificar tu usuario en la base de datos.';
}

$nuevoMensajeId = null;
if (empty($errores)) {
    $adInfo = obtenerDetalleAnuncioBD((int)$anuncioId);
    if ($adInfo) {
        $anuncioTitulo = $adInfo['Titulo'];
        $destinatario  = $adInfo['NomUsuario'];
        if ((int)$adInfo['UsuarioId'] === (int)$usuarioOrigenBD['id']) {
            $errores[] = 'No puedes enviarte un mensaje a ti mismo sobre tu propio anuncio.';
        }
    }
    if (empty($errores)) {
        $resIns = insertarMensajeBD((int)$anuncioId, (int)$messageType, $message, (int)$usuarioOrigenBD['id']);
        if (!$resIns['ok']) {
            $errores[] = $resIns['error'];
        } else {
            $nuevoMensajeId = (int)$resIns['id'];
        }
    }
}

$title = empty($errores) ? 'Mensaje Enviado' : 'Error al Enviar Mensaje';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <?php if (!empty($errores)): ?>
            <section>
                <h2><i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Error"></i> No se pudo enviar el mensaje</h2>
                <div style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <p><strong>Por favor, corrige los siguientes problemas:</strong></p>
                    <ul>
                        <?php foreach ($errores as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p>
                    <a href="mensaje.php?id=<?= (int)$anuncioId; ?>" class="conBorde"><i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver al formulario de mensaje</a>
                </p>
            </section>
        <?php else: ?>
            <section>
                <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Mensaje enviado con éxito</h2>
                <p><strong>Tu mensaje (#<?= $nuevoMensajeId; ?>) ha sido registrado en la base de datos y enviado al anunciante.</strong></p>

                <fieldset>
                    <legend>Resumen de la comunicación</legend>
                    <p>Destinatario / Propietario: <strong><?= e($destinatario); ?></strong></p>
                    <p>Inmueble de referencia: <strong><?= e($anuncioTitulo); ?> (#<?= (int)$anuncioId; ?>)</strong></p>
                    <p>Remitente: <strong><?= e($nombreRemitente ?: $usuarioActual); ?></strong><?= $emailRemitente !== '' ? ' (' . e($emailRemitente) . ')' : ''; ?></p>
                    <p>Tipo de comunicación: <strong><?= e($tiposValidos[(int)$messageType]); ?></strong></p>
                    <p>Texto del mensaje:</p>
                    <blockquote style="background: var(--color-fondo); border-left: 4px solid var(--color-primario); padding: 0.75rem 1rem; margin: 0.5rem 0; border-radius: 4px;">
                        <?= nl2br(e($message)); ?>
                    </blockquote>
                    <p style="font-size: 0.85rem; color: var(--color-texto-suave);">
                        Fecha y hora del envío: <strong><?= date('d/m/Y - H:i:s'); ?></strong>
                    </p>
                </fieldset>

                <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="detalleAdd.php?id=<?= (int)$anuncioId; ?>" class="conBorde">
                        <i class="fa-solid fa-house" role="img" aria-label="Anuncio"></i> Volver a la ficha del inmueble
                    </a>
                    <a href="misMensajes.php" class="conBorde">
                        <i class="fa-solid fa-envelope" role="img" aria-label="Mensajes"></i> Ir a mis mensajes
                    </a>
                    <a href="indexRegistrado.php" class="conBorde">
                        <i class="fa-solid fa-house-chimney" role="img" aria-label="Inicio"></i> Ir a la página principal
                    </a>
                </div>
            </section>
        <?php endif; ?>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
