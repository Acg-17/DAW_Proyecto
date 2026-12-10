<?php
/**
 * Formulario de Registro de Nuevo Usuario - HabitaQ
 */
require_once(__DIR__ . '/../php/funciones.php');

$title = 'Registro de Nuevo Usuario';
$paisesBD = obtenerPaisesBD();

// Recuperar los datos temporales de un intento de registro anterior
$erroresFlash = consumirFlashdata('error_registro', []);
$mensajeError = is_array($erroresFlash) ? implode(' ', $erroresFlash) : '';
$datosFlash = consumirFlashdata('datos_registro', []);
$valUsuario = $datosFlash['usuario'] ?? '';
$valEmail = $datosFlash['email'] ?? '';
$valSexo = $datosFlash['sexo'] ?? '';
$valNacimiento = $datosFlash['nacimiento'] ?? '';
$valCiudad = $datosFlash['ciudad'] ?? '';
$valPais = $datosFlash['pais'] ?? 'España';

$modoFormulario = 'registro';
$actionFormulario = 'respuestaRegistro.php';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-user-plus" role="img" aria-label="Registro"></i> Crear una Cuenta en HabitaQ</h2>
            <p>Únete a HabitaQ para publicar anuncios y contactar con propietarios de forma directa. Los campos marcados con asterisco (*) son obligatorios.</p>

            <?php if (!empty($erroresFlash)): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <h3><i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Error"></i> Errores en el formulario de registro:</h3>
                    <ul>
                        <?php foreach ($erroresFlash as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <small>Por favor, revisa los campos señalados a continuación y vuelve a enviar el formulario.</small>
                </div>
            <?php endif; ?>

            <?php require(__DIR__ . '/../php/formulario_usuario.php'); ?>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
