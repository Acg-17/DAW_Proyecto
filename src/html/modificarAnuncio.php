<?php
/**
 * Página "Modificar anuncio" - HabitaQ (Área privada - Práctica 10)
 * Carga los datos actuales de un anuncio propio y reutiliza formulario_anuncio.php.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    header('Location: misAnuncios.php');
    exit;
}

$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
$anuncio = obtenerDetalleAnuncioBD((int)$id);

$sinPermiso = (!$anuncio || !$usuarioBD || (int)($anuncio['UsuarioId'] ?? 0) !== (int)($usuarioBD['id'] ?? -1));

$tiposAnunciosBD  = obtenerTiposAnunciosBD();
$tiposViviendasBD = obtenerTiposViviendasBD();
$paisesBD         = obtenerPaisesBD();

$erroresFlash = consumirFlashdata('error_modificar_anuncio', []);
$datosFlash   = consumirFlashdata('datos_modificar_anuncio', []);

if (!$sinPermiso) {
    $valTitulo       = $datosFlash['titulo']       ?? ($anuncio['Titulo'] ?? '');
    $valTipoAnuncio  = $datosFlash['tipoAnuncio']  ?? ($anuncio['TipoAnuncio'] ?? '');
    $valTipoVivienda = $datosFlash['tipoVivienda'] ?? ($anuncio['TipoVivienda'] ?? '');
    $valPrecio       = $datosFlash['precio']       ?? ($anuncio['Precio'] ?? '');
    $valCiudad       = $datosFlash['ciudad']       ?? ($anuncio['Ciudad'] ?? '');
    $valPais         = $datosFlash['pais']         ?? ($anuncio['NomPais'] ?? '');
    $valSuperficie   = array_key_exists('superficie', $datosFlash)   ? $datosFlash['superficie']   : ($anuncio['Superficie'] ?? '');
    $valHabitaciones = array_key_exists('habitaciones', $datosFlash) ? $datosFlash['habitaciones'] : ($anuncio['NHabitaciones'] ?? '');
    $valBanos        = array_key_exists('banos', $datosFlash)        ? $datosFlash['banos']        : ($anuncio['NBanyos'] ?? '');
    $valPlanta       = array_key_exists('planta', $datosFlash)       ? $datosFlash['planta']       : ($anuncio['Planta'] ?? '');
    $valAnyo         = array_key_exists('anyo', $datosFlash)         ? $datosFlash['anyo']         : ($anuncio['Anyo'] ?? '');
    $valDescripcion  = $datosFlash['descripcion']  ?? ($anuncio['Descripcion'] ?? '');
}

$modoAnuncio      = 'modificar';
$actionAnuncio    = 'respuestaModificarAnuncio.php';
$idAnuncioEdicion = (int)$id;
$title            = 'Modificar Anuncio #' . (int)$id;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-pen-to-square" role="img" aria-label="Modificar"></i> Modificar Anuncio #<?= (int)$id; ?></h2>

            <?php if ($sinPermiso): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <p>El anuncio solicitado no existe o no tienes permiso para modificarlo.</p>
                </div>
                <p><a href="misAnuncios.php" class="conBorde">Volver a mis anuncios</a></p>
            <?php else: ?>
                <p>Edita los campos que desees actualizar y guarda los cambios.</p>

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

                <?php require(__DIR__ . '/../php/formulario_anuncio.php'); ?>
            <?php endif; ?>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
