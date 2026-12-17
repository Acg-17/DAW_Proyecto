<?php
/**
 * Respuesta Página "Darme de baja" - HabitaQ (Área privada - Práctica 10)
 * Verifica la contraseña actual, elimina el usuario y sus datos asociados en BD,
 * cierra la sesión y muestra confirmación del borrado.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: darmeDeBaja.php');
    exit;
}

$passwordActual = isset($_POST['passwordActual']) ? (string)$_POST['passwordActual'] : '';
$errores = [];

if ($passwordActual === '') {
    $errores[] = 'Debes introducir tu contraseña actual para confirmar la eliminación de la cuenta.';
} else {
    $usuarioBD = autenticarUsuario($usuarioActual, $passwordActual);
    if ($usuarioBD === null || empty($usuarioBD['id'])) {
        $errores[] = 'La contraseña introducida no es correcta. No se ha eliminado la cuenta.';
    }
}

if (empty($errores)) {
    $resDel = eliminarUsuarioBD((int)$usuarioBD['id']);
    if (!$resDel['ok']) {
        $errores[] = $resDel['error'];
    }
}

if (!empty($errores)) {
    guardarFlashdata('error_baja', $errores);
    header('Location: darmeDeBaja.php');
    exit;
}

// Cerrar sesión y limpiar cookies persistentes de usuario recordado
$usuarioEliminado = $usuarioActual;
if (function_exists('eliminarCookiesRecuerdame')) {
    eliminarCookiesRecuerdame();
} else {
    setcookie('usuario_recordado', '', time() - 3600, '/');
    setcookie('ultima_visita', '', time() - 3600, '/');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

$title = 'Baja Realizada';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Borrado"></i> Borrado realizado</h2>
            <p>La cuenta <strong><?= e($usuarioEliminado); ?></strong>, todos sus datos asociados en la base de datos y los ficheros de fotografías de perfil y anuncios han sido eliminados definitivamente del servidor.</p>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="index.php" class="conBorde">
                    <i class="fa-solid fa-house" role="img" aria-label="Inicio"></i> Volver a la página principal
                </a>
                <a href="registro.php" class="conBorde">
                    <i class="fa-solid fa-user-plus" role="img" aria-label="Registro"></i> Crear una nueva cuenta
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
