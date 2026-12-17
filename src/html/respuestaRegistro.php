<?php
/**
 * Respuesta a "Registro de Nuevo Usuario" - HabitaQ (Práctica 10 + Práctica 11)
 * Valida los datos en servidor, gestiona la subida segura de la foto de perfil en
 * src/img/perfiles/, inserta el usuario en BD y muestra la fotografía subida.
 */
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/validar_usuario.php');
require_once(__DIR__ . '/../php/ficheros.php');
iniciarSesionSegura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: registro.php');
    exit;
}

$validacion = validarDatosUsuarioServidor($_POST, 'registro');
$datos      = $validacion['datos'];
$errores    = $validacion['errores'];

$rutaFotoSubida = null;
if (empty($errores) && isset($_FILES['foto'])) {
    $resSubida = procesarSubidaImagenSegura($_FILES['foto'], 'perfil', 'usr_' . $datos['usuario']);
    if (!$resSubida['ok']) {
        $errores[] = $resSubida['error'];
    } elseif ($resSubida['subido']) {
        $rutaFotoSubida = $resSubida['ruta'];
    }
}

$datos['foto'] = $rutaFotoSubida;

if (empty($errores)) {
    $resultadoBD = insertarUsuarioBD($datos);
    if (!$resultadoBD['ok']) {
        $errores[] = $resultadoBD['error'];
        // Limpiar el fichero recién subido si falló la inserción en BD
        if ($rutaFotoSubida !== null) {
            borrarFicheroImagenSeguro($rutaFotoSubida);
        }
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

$fotoMostrar = obtenerUrlFotoPerfil($rutaFotoSubida);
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
                <div style="margin-bottom: 1rem;">
                    <img src="<?= e($fotoMostrar); ?>" alt="Foto de perfil de <?= e($datos['usuario']); ?>" style="width: 110px; height: 110px; object-fit: cover; border-radius: 50%; border: 3px solid var(--color-primario); display: block;">
                    <small><?= $rutaFotoSubida !== null ? 'Fotografía de perfil subida correctamente al servidor.' : 'Sin fotografía personalizada (se muestra el icono de usuario por defecto).'; ?></small>
                </div>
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
