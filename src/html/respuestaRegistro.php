<?php
/**
 * Respuesta a "Registro de Nuevo Usuario" - HabitaQ (Práctica 10)
 * Valida los datos en servidor mediante validar_usuario.php e inserta en la tabla Usuarios.
 */
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/validar_usuario.php');
iniciarSesionSegura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: registro.php');
    exit;
}

$validacion = validarDatosUsuarioServidor($_POST, 'registro');
$datos      = $validacion['datos'];
$errores    = $validacion['errores'];

if (empty($errores)) {
    $resultadoBD = insertarUsuarioBD($datos);
    if (!$resultadoBD['ok']) {
        $errores[] = $resultadoBD['error'];
    }
}

if (!empty($errores)) {
    guardarFlashdata('error_registro', $errores);
    guardarFlashdata('datos_registro', [
        'usuario'    => $datos['usuario'],
        'email'      => $datos['email'],
        'sexo'       => $datos['sexo'],
        'nacimiento' => $datos['nacimiento'],
        'ciudad'     => $datos['ciudad'],
        'pais'       => $datos['pais_id'] ?? ''
    ]);
    header('Location: registro.php');
    exit;
}

$title = 'Registro Completado';
$esRegistrado = false;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Inserción realizada, tus datos son:</h2>
            <p>Tu cuenta ha sido creada y guardada correctamente en la base de datos de HabitaQ.</p>

            <fieldset>
                <legend>Resumen de datos registrados</legend>
                <p>Nombre de usuario: <strong><?= e($datos['usuario']); ?></strong></p>
                <p>Contraseña registrada: <strong>********</strong> (<em><?= strlen($datos['password']); ?> caracteres verificados y cifrados</em>)</p>
                <p>Correo electrónico: <strong><?= e($datos['email']); ?></strong></p>
                <p>Sexo: <strong><?= e($datos['sexo']); ?></strong></p>
                <p>Fecha de nacimiento: <strong><?= e($datos['nacimiento']); ?></strong></p>
                <p>Ciudad: <strong><?= e($datos['ciudad'] !== '' ? $datos['ciudad'] : 'No indicada'); ?></strong></p>
                <p>País: <strong><?= e($datos['pais'] !== '' ? $datos['pais'] : 'No indicado'); ?></strong></p>
            </fieldset>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="index.php" class="conBorde"><i class="fa-solid fa-right-to-bracket" role="img" aria-label="Acceso"></i> Ir a la página principal para iniciar sesión</a>
                <a href="formBusqueda.php" class="conBorde"><i class="fa-solid fa-magnifying-glass" role="img" aria-label="Búsqueda"></i> Explorar inmuebles</a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
