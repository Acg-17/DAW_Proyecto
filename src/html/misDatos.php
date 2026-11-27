<?php
/**
 * Página "Mis datos" - HabitaQ (Área privada)
 * Muestra los datos actuales del usuario y el formulario reutilizado de registro.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$datosUsuario = buscarUsuarioPorLogin($usuarioActual);
if ($datosUsuario === null) {
    $datosUsuario = [
        'usuario'    => $usuarioActual,
        'email'      => '',
        'sexo'       => 'Hombre',
        'nacimiento' => '',
        'ciudad'     => '',
        'pais'       => 'España'
    ];
}

$paisesBD = obtenerPaisesBD();
$errores = [];
$mensajeExito = '';

$valUsuario    = $datosUsuario['usuario'];
$valEmail      = $datosUsuario['email'] ?? '';
$valSexo       = $datosUsuario['sexo'] ?? '';
$valNacimiento = $datosUsuario['nacimiento'] ?? '';
$valCiudad     = $datosUsuario['ciudad'] ?? '';
$valPais       = $datosUsuario['pais_id'] ?? ($datosUsuario['pais'] ?? 'España');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valEmail      = isset($_POST['email']) ? trim($_POST['email']) : '';
    $valSexo       = isset($_POST['sexo']) ? trim($_POST['sexo']) : '';
    $valNacimiento = isset($_POST['nacimiento']) ? trim($_POST['nacimiento']) : '';
    $valCiudad     = isset($_POST['ciudad']) ? trim($_POST['ciudad']) : '';
    $valPais       = isset($_POST['pais']) ? trim($_POST['pais']) : $valPais;
    $password      = $_POST['password'] ?? '';
    $repPass       = $_POST['repPass'] ?? '';

    if ($valEmail === '' || !filter_var($valEmail, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'La dirección de correo electrónico es obligatoria y debe tener un formato válido.';
    }
    if ($valSexo === '') {
        $errores[] = 'Debes seleccionar una opción de sexo.';
    }
    if ($valNacimiento !== '' && !validarFechaYmd($valNacimiento)) {
        $errores[] = 'La fecha de nacimiento introducida no es válida.';
    }
    if ($password !== '' && $password !== $repPass) {
        $errores[] = 'Las nuevas contraseñas introducidas no coinciden.';
    }

    if (empty($errores)) {
        $mensajeExito = 'Los datos han sido validados correctamente. La actualización persistente en base de datos se habilitará en la siguiente fase.';
    }
}

$title = 'Mis Datos - ' . $valUsuario;
$modoFormulario = 'edicion';
$actionFormulario = 'misDatos.php';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-user-gear" role="img" aria-label="Mis datos"></i> Mis Datos de Registro</h2>
            <p>Consulta y revisa la información personal asociada a tu cuenta en HabitaQ.</p>

            <?php if (!empty($errores)): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <h3><i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Error"></i> Revisa los siguientes errores:</h3>
                    <ul>
                        <?php foreach ($errores as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($mensajeExito !== ''): ?>
                <div class="mensaje-exito" role="status" style="background-color: #dcfce7; color: #166534; padding: 0.75rem 1rem; border-radius: 6px; border: 1px solid #86efac; margin-bottom: 1rem;">
                    <i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> <?= e($mensajeExito); ?>
                </div>
            <?php endif; ?>

            <?php require(__DIR__ . '/../php/formulario_usuario.php'); ?>

            <div style="margin-top: 1.5rem;">
                <a href="menuUsuario.php" class="conBorde">
                    <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver al menú de usuario
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
