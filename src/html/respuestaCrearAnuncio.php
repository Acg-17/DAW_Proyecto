<?php
/**
 * Respuesta Página "Crear anuncio" - HabitaQ (Área privada - Práctica 10)
 * Valida los datos con validar_anuncio.php, inserta el nuevo anuncio en BD e invita
 * al usuario a añadir su primera fotografía.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/validar_anuncio.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: crearAnuncio.php');
    exit;
}

$validacion = validarDatosAnuncioServidor($_POST);
$datos      = $validacion['datos'];
$errores    = $validacion['errores'];

$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
if (!$usuarioBD || empty($usuarioBD['id'])) {
    $errores[] = 'No se pudo identificar tu usuario en la base de datos.';
}

$nuevoId = null;
if (empty($errores)) {
    $resIns = insertarAnuncioBD((int)$usuarioBD['id'], $datos);
    if (!$resIns['ok']) {
        $errores[] = $resIns['error'];
    } else {
        $nuevoId = (int)$resIns['id'];
    }
}

if (!empty($errores)) {
    guardarFlashdata('error_crear_anuncio', $errores);
    guardarFlashdata('datos_crear_anuncio', [
        'titulo'       => $datos['titulo'],
        'tipoAnuncio'  => $datos['tipoAnuncio_id'] ?? ($_POST['tipoAnuncio'] ?? ''),
        'tipoVivienda' => $datos['tipoVivienda_id'] ?? ($_POST['tipoVivienda'] ?? ''),
        'precio'       => $datos['precio_raw'],
        'ciudad'       => $datos['ciudad'],
        'pais'         => $datos['pais_id'] ?? ($_POST['pais'] ?? ''),
        'superficie'   => $datos['superficie_raw'],
        'habitaciones' => $datos['habitaciones_raw'],
        'banos'        => $datos['banos_raw'],
        'planta'       => $datos['planta_raw'],
        'anyo'         => $datos['anyo_raw'],
        'descripcion'  => $datos['descripcion'],
    ]);
    header('Location: crearAnuncio.php');
    exit;
}

$title = 'Anuncio Publicado';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Éxito"></i> Inserción realizada, el nuevo anuncio es:</h2>
            <p>Tu inmueble se ha registrado correctamente en la base de datos con el identificador <strong>#<?= $nuevoId; ?></strong>.</p>

            <fieldset>
                <legend>Resumen del nuevo anuncio</legend>
                <p>Título: <strong><?= e($datos['titulo']); ?></strong></p>
                <p>Operación: <strong><?= e($datos['tipoAnuncio']); ?></strong> &bull; Tipo de vivienda: <strong><?= e($datos['tipoVivienda']); ?></strong></p>
                <p>Precio: <strong><?= number_format((float)$datos['precio'], 2, ',', '.'); ?> €</strong></p>
                <p>Ubicación: <strong><?= e($datos['ciudad']); ?>, <?= e($datos['pais']); ?></strong></p>
                <p>Texto: <strong><?= nl2br(e($datos['descripcion'])); ?></strong></p>
                <?php if ($datos['superficie'] !== null || $datos['habitaciones'] !== null || $datos['banos'] !== null): ?>
                    <p>
                        Características:
                        <?= $datos['superficie'] !== null ? e($datos['superficie']) . ' m² ' : ''; ?>
                        <?= $datos['habitaciones'] !== null ? '&bull; ' . (int)$datos['habitaciones'] . ' hab. ' : ''; ?>
                        <?= $datos['banos'] !== null ? '&bull; ' . (int)$datos['banos'] . ' baños ' : ''; ?>
                        <?= $datos['planta'] !== null ? '&bull; Planta ' . (int)$datos['planta'] . ' ' : ''; ?>
                        <?= $datos['anyo'] !== null ? '&bull; Año ' . (int)$datos['anyo'] : ''; ?>
                    </p>
                <?php endif; ?>
            </fieldset>

            <div style="margin-top: 1.5rem; padding: 1rem; border-left: 4px solid var(--color-primario); background: var(--color-superficie); border-radius: 4px;">
                <h3>Siguiente paso recomendado: añade tu primera fotografía</h3>
                <p>Un anuncio con imágenes recibe muchas más visitas. Te invitamos a subir ahora la primera fotografía de este inmueble.</p>
                <p style="margin-top: 0.75rem;">
                    <a href="anadirFoto.php?id=<?= $nuevoId; ?>" class="conBorde">
                        <i class="fa-solid fa-camera" role="img" aria-label="Foto"></i> Añadir primera fotografía a este anuncio
                    </a>
                </p>
            </div>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="verAnuncio.php?id=<?= $nuevoId; ?>" class="conBorde">
                    <i class="fa-solid fa-eye" role="img" aria-label="Ver"></i> Ver ficha del anuncio
                </a>
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis Anuncios"></i> Ir a mis anuncios
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
