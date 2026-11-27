<?php
/**
 * Respuesta a "Registro de Nuevo Usuario" - HabitaQ
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

// Recoger datos del formulario de registro por POST
$usuario     = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
$password    = isset($_POST['password']) ? $_POST['password'] : '';
$repPass     = isset($_POST['repPass']) ? $_POST['repPass'] : '';
$email       = isset($_POST['email']) ? trim($_POST['email']) : '';
$sexo        = isset($_POST['sexo']) ? trim($_POST['sexo']) : '';
$fechaNac    = isset($_POST['nacimiento']) ? trim($_POST['nacimiento']) : '';
$ciudad      = isset($_POST['ciudad']) ? trim($_POST['ciudad']) : '';
$paisRaw     = isset($_POST['pais']) ? trim($_POST['pais']) : 'España';

$paisNombre = $paisRaw;
if (ctype_digit($paisRaw)) {
    foreach (obtenerPaisesBD() as $p) {
        if ((int)$p['IdPais'] === (int)$paisRaw) {
            $paisNombre = $p['NomPais'];
            break;
        }
    }
}
$pais = $paisNombre;

$errores = [];

// Validaciones en servidor
if ($usuario === '') {
    $errores[] = 'El nombre de usuario es obligatorio y no puede estar vacío ni contener solo espacios.';
}

if ($password === '') {
    $errores[] = 'La contraseña es obligatoria y no puede estar vacía.';
}

if ($password !== $repPass) {
    $errores[] = 'Las contraseñas introducidas no coinciden. Por favor, asegúrate de escribir la misma contraseña en ambos campos.';
}

if ($email === '') {
    $errores[] = 'La dirección de correo electrónico es obligatoria.';
}

if ($sexo === '') {
    $errores[] = 'Debes seleccionar una opción de sexo.';
}

if (!empty($errores)) {
    guardarFlashdata('error_registro', $errores);
    guardarFlashdata('datos_registro', [
        'usuario' => $usuario,
        'email' => $email,
        'sexo' => $sexo,
        'nacimiento' => $fechaNac,
        'ciudad' => $ciudad,
        'pais' => $pais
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
                <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Registro realizado, tus datos son:</h2>
                <p>Tu cuenta ha sido creada y procesada con éxito.</p>

                <fieldset>
                    <legend>Resumen de datos registrados</legend>
                    <p>Nombre de usuario: <strong><?= e($usuario); ?></strong></p>
                    <p>Contraseña registrada: <strong>********</strong> (<em><?= strlen($password); ?> caracteres introducidos y verificados</em>)</p>
                    <p>Correo electrónico: <strong><?= e($email ?: 'No proporcionado'); ?></strong></p>
                    <p>Sexo: <strong><?= e($sexo ?: 'No especificado'); ?></strong></p>
                    <p>Fecha de nacimiento: <strong><?= e($fechaNac ?: 'No especificada'); ?></strong></p>
                    <p>Ubicación: <strong><?= e($ciudad ?: 'No indicada'); ?>, <?= e($pais); ?></strong></p>
                </fieldset>

                <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="index.php" class="conBorde"><i class="fa-solid fa-right-to-bracket" role="img" aria-label="Acceso"></i> Ir a la página de inicio para iniciar sesión</a>
                    <a href="formBusqueda.php" class="conBorde"><i class="fa-solid fa-magnifying-glass" role="img" aria-label="Búsqueda"></i> Explorar inmuebles</a>
                </div>
            </section>

    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
