<?php
/**
 * Respuesta Página "Mis datos" - HabitaQ (Área privada - Práctica 10 + Práctica 11)
 * Valida los datos, verifica la contraseña actual, gestiona el reemplazo o borrado
 * físico de la fotografía de perfil y actualiza el registro en Usuarios.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/validar_usuario.php');
require_once(__DIR__ . '/../php/ficheros.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: misDatos.php');
    exit;
}

$passwordActual = isset($_POST['passwordActual']) ? (string)$_POST['passwordActual'] : '';
$eliminarFoto   = !empty($_POST['eliminarFoto']);
$validacion     = validarDatosUsuarioServidor($_POST, 'edicion');
$datos          = $validacion['datos'];
$errores        = $validacion['errores'];

// Comprobar contraseña actual como medida de seguridad obligatoria
$usuarioBD = null;
if ($passwordActual === '') {
    $errores[] = 'Debes introducir tu contraseña actual para confirmar la modificación de tus datos.';
} else {
    $usuarioBD = autenticarUsuario($usuarioActual, $passwordActual);
    if ($usuarioBD === null) {
        $errores[] = 'La contraseña actual introducida no es correcta.';
    }
}

$fotoAnterior = $usuarioBD['foto'] ?? null;
$rutaFotoNueva = null;
$actualizarFoto = false;

if (empty($errores)) {
    // Si el usuario sube una nueva fotografía, prima la sustitución
    if (isset($_FILES['foto']) && (int)($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $resSubida = procesarSubidaImagenSegura($_FILES['foto'], 'perfil', 'usr_' . $datos['usuario']);
        if (!$resSubida['ok']) {
            $errores[] = $resSubida['error'];
        } elseif ($resSubida['subido']) {
            $rutaFotoNueva = $resSubida['ruta'];
            $actualizarFoto = true;
        }
    } elseif ($eliminarFoto) {
        $rutaFotoNueva = null;
        $actualizarFoto = true;
    }
}

$datos['actualizar_foto'] = $actualizarFoto;
$datos['foto']            = $rutaFotoNueva;

if (empty($errores)) {
    if (empty($usuarioBD['id'])) {
        $errores[] = 'No se pudo localizar tu cuenta en la base de datos.';
        if ($rutaFotoNueva !== null) {
            borrarFicheroImagenSeguro($rutaFotoNueva);
        }
    } else {
        $resUpd = actualizarUsuarioBD((int)$usuarioBD['id'], $datos);
        if (!$resUpd['ok']) {
            $errores[] = $resUpd['error'];
            if ($rutaFotoNueva !== null) {
                borrarFicheroImagenSeguro($rutaFotoNueva);
            }
        } else {
            // Si se reemplazó o eliminó la foto, borrar físicamente la foto anterior gestionada
            if ($actualizarFoto && !empty($fotoAnterior)) {
                borrarFicheroImagenSeguro($fotoAnterior);
            }
            $_SESSION['usuario'] = $datos['usuario'];
            $_SESSION['nombre']  = $datos['usuario'];
        }
    }
}

if (!empty($errores)) {
    guardarFlashdata('error_mis_datos', $errores);
    guardarFlashdata('datos_mis_datos', [
        'usuario'    => $datos['usuario'],
        'email'      => $datos['email'],
        'sexo'       => $datos['sexo'],
        'nacimiento' => $datos['nacimiento'],
        'ciudad'     => $datos['ciudad'],
        'pais'       => $datos['pais_id'] ?? ''
    ]);
    header('Location: misDatos.php');
    exit;
}

$fotoFinalMostrar = obtenerUrlFotoPerfil($actualizarFoto ? $rutaFotoNueva : $fotoAnterior);
$title = 'Datos Modificados';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Modificación realizada, tus datos son:</h2>
            <p>Los datos de tu cuenta han sido actualizados correctamente en la base de datos.</p>

            <fieldset>
                <legend>Resumen de datos actualizados</legend>
                <div style="margin-bottom: 1rem;">
                    <img src="<?= e($fotoFinalMostrar); ?>" alt="Foto de perfil de <?= e($datos['usuario']); ?>" style="width: 110px; height: 110px; object-fit: cover; border-radius: 50%; border: 3px solid var(--color-primario); display: block;">
                    <?php if ($actualizarFoto && $rutaFotoNueva !== null): ?>
                        <small>Fotografía de perfil actualizada correctamente.</small>
                    <?php elseif ($actualizarFoto && $rutaFotoNueva === null): ?>
                        <small>Fotografía de perfil eliminada. Se muestra el icono de usuario por defecto.</small>
                    <?php endif; ?>
                </div>
                <p>Nombre de usuario: <strong><?= e($datos['usuario']); ?></strong></p>
                <p>Contraseña: <strong><?= $datos['cambiar_pass'] ? '******** (actualizada correctamente)' : 'Sin cambios (se mantiene tu contraseña actual)'; ?></strong></p>
                <p>Correo electrónico: <strong><?= e($datos['email']); ?></strong></p>
                <p>Sexo: <strong><?= e($datos['sexo']); ?></strong></p>
                <p>Fecha de nacimiento: <strong><?= e($datos['nacimiento']); ?></strong></p>
                <p>Ciudad: <strong><?= e($datos['ciudad'] !== '' ? $datos['ciudad'] : 'No indicada'); ?></strong></p>
                <p>País: <strong><?= e($datos['pais'] !== '' ? $datos['pais'] : 'No indicado'); ?></strong></p>
            </fieldset>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="misDatos.php" class="conBorde">
                    <i class="fa-solid fa-user-gear" role="img" aria-label="Mis datos"></i> Volver a mis datos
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
