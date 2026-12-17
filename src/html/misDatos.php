<?php
/**
 * Página "Mis datos" - HabitaQ (Área privada - Práctica 10)
 * Muestra los datos actuales del usuario y envía las modificaciones a respuestaMisDatos.php.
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
        'pais_id'    => ''
    ];
}

$paisesBD = obtenerPaisesBD();
$erroresFlash = consumirFlashdata('error_mis_datos', []);
$datosFlash   = consumirFlashdata('datos_mis_datos', []);

$valUsuario    = $datosFlash['usuario']    ?? ($datosUsuario['usuario'] ?? $usuarioActual);
$valEmail      = $datosFlash['email']      ?? ($datosUsuario['email'] ?? '');
$valSexo       = $datosFlash['sexo']       ?? ($datosUsuario['sexo'] ?? '');
$valNacimiento = $datosFlash['nacimiento'] ?? ($datosUsuario['nacimiento'] ?? '');
$valCiudad     = $datosFlash['ciudad']     ?? ($datosUsuario['ciudad'] ?? '');
$valPais       = array_key_exists('pais', $datosFlash)
    ? $datosFlash['pais']
    : ($datosUsuario['pais_id'] ?? ($datosUsuario['pais'] ?? ''));
$valFotoActual = $datosUsuario['foto'] ?? null;

$title = 'Mis Datos - ' . $valUsuario;
$modoFormulario = 'edicion';
$actionFormulario = 'respuestaMisDatos.php';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-user-gear" role="img" aria-label="Mis datos"></i> Mis Datos de Registro</h2>
            <p>Consulta y modifica la información personal asociada a tu cuenta en HabitaQ. Para confirmar los cambios deberás introducir tu contraseña actual.</p>

            <?php if (!empty($erroresFlash)): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <h3><i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Error"></i> Revisa los siguientes errores:</h3>
                    <ul>
                        <?php foreach ($erroresFlash as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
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
