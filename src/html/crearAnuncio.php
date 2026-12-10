<?php
/**
 * Página "Crear anuncio" - HabitaQ (Área privada - Práctica 10)
 * Reutiliza el formulario compartido formulario_anuncio.php y envía a respuestaCrearAnuncio.php.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$tiposAnunciosBD  = obtenerTiposAnunciosBD();
$tiposViviendasBD = obtenerTiposViviendasBD();
$paisesBD         = obtenerPaisesBD();

$erroresFlash = consumirFlashdata('error_crear_anuncio', []);
$datosFlash   = consumirFlashdata('datos_crear_anuncio', []);

$valTitulo       = $datosFlash['titulo']       ?? '';
$valTipoAnuncio  = $datosFlash['tipoAnuncio']  ?? ($tiposAnunciosBD[0]['IdTAnuncio'] ?? 1);
$valTipoVivienda = $datosFlash['tipoVivienda'] ?? ($tiposViviendasBD[0]['IdTVivienda'] ?? 1);
$valPrecio       = $datosFlash['precio']       ?? '';
$valCiudad       = $datosFlash['ciudad']       ?? '';
$valPais         = $datosFlash['pais']         ?? 5;
$valSuperficie   = $datosFlash['superficie']   ?? '';
$valHabitaciones = $datosFlash['habitaciones'] ?? '';
$valBanos        = $datosFlash['banos']        ?? '';
$valPlanta       = $datosFlash['planta']       ?? '';
$valAnyo         = $datosFlash['anyo']         ?? '';
$valDescripcion  = $datosFlash['descripcion']  ?? '';

$modoAnuncio      = 'crear';
$actionAnuncio    = 'respuestaCrearAnuncio.php';
$idAnuncioEdicion = null;
$title            = 'Publicar Nuevo Anuncio';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-circle-plus" role="img" aria-label="Crear"></i> Publicar Nuevo Anuncio</h2>
            <p>Rellena las especificaciones del inmueble para ponerlo a la venta o en alquiler en HabitaQ. Los campos con asterisco (*) son obligatorios.</p>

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
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
