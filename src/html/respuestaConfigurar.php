<?php
/**
 * Respuesta Página "Configurar" - HabitaQ (Área privada - Práctica 10)
 * Actualiza el estilo del usuario en BD y sesión ANTES de renderizar cabecera.php
 * para que la confirmación ya se muestre con el nuevo estilo seleccionado.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: configurar.php');
    exit;
}

$idEstilo = filter_input(INPUT_POST, 'estilo', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

$datosUsuario = buscarUsuarioPorLogin($usuarioActual);
$errores = [];
$estiloSeleccionado = null;
$guardadoEnBD = false;

if ($idEstilo === false || $idEstilo === null) {
    $errores[] = 'Debes seleccionar un estilo visual válido.';
}

if (empty($errores)) {
    if ($datosUsuario && !empty($datosUsuario['id']) && obtenerConexionBD() !== null) {
        $res = actualizarEstiloUsuarioBD((int)$datosUsuario['id'], (int)$idEstilo);
        if (!$res['ok']) {
            $errores[] = $res['error'];
        } else {
            $estiloSeleccionado = $res['estilo'];
            $guardadoEnBD = true;
            $_SESSION['estilo'] = $estiloSeleccionado['Fichero'];
        }
    } else {
        // Modo respaldo local sin MySQL: aplicar el estilo en la sesión actual
        foreach (obtenerEstilosBD() as $est) {
            if ((int)$est['IdEstilo'] === (int)$idEstilo) {
                $estiloSeleccionado = $est;
                break;
            }
        }
        if ($estiloSeleccionado === null) {
            $errores[] = 'El estilo seleccionado no existe en el sistema.';
        } else {
            $_SESSION['estilo'] = $estiloSeleccionado['Fichero'];
        }
    }
}

if (!empty($errores)) {
    guardarFlashdata('error_configurar', $errores);
    header('Location: configurar.php');
    exit;
}

$title = 'Configuración Modificada';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Configuración modificada</h2>
            <p>
                <?php if ($guardadoEnBD): ?>
                    Tu preferencia de estilo visual se ha guardado correctamente en la base de datos y ya está aplicada en esta página.
                <?php else: ?>
                    Tu preferencia de estilo visual se ha aplicado correctamente a tu sesión actual.
                <?php endif; ?>
            </p>

            <fieldset>
                <legend>Nuevo estilo seleccionado</legend>
                <p>Nombre del estilo: <strong><?= e($estiloSeleccionado['Nombre']); ?></strong></p>
                <p>Descripción: <strong><?= e($estiloSeleccionado['Descripcion'] ?? ''); ?></strong></p>
                <p>Hoja de estilos activa: <code><?= e($estiloSeleccionado['Fichero']); ?></code></p>
            </fieldset>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="configurar.php" class="conBorde">
                    <i class="fa-solid fa-palette" role="img" aria-label="Estilos"></i> Cambiar de nuevo el estilo
                </a>
                <a href="menuUsuario.php" class="conBorde">
                    <i class="fa-solid fa-user" role="img" aria-label="Perfil"></i> Volver al menú de usuario
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
