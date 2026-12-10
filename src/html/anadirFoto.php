<?php
/**
 * Página "Añadir foto a anuncio" - HabitaQ (Área privada - Práctica 10)
 * Envía los datos a respuestaAnadirFoto.php para su validación en servidor e inserción en BD.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$idFijo = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idFijo === false || $idFijo === null) {
    $idFijo = null;
}

$anunciosUsuario = obtenerAnunciosUsuarioBD($usuarioActual);
$erroresFlash    = consumirFlashdata('error_anadir_foto', []);
$datosFlash      = consumirFlashdata('datos_anadir_foto', []);

$valAnuncio    = $datosFlash['anuncio']    ?? ($idFijo ?? '');
$valTituloFoto = $datosFlash['tituloFoto'] ?? '';
$valTextoAlt   = $datosFlash['textoAlt']   ?? '';
$valFotoRuta   = $datosFlash['fotoRuta']   ?? '';

$title = 'Añadir Fotografía a Anuncio';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-camera" role="img" aria-label="Foto"></i> Añadir Fotografía a Anuncio</h2>
            <p>Adjunta una nueva fotografía a uno de tus anuncios. El título y el texto alternativo (mínimo 10 caracteres, sin empezar por palabras redundantes como "foto" o "imagen") son obligatorios.</p>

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

            <form method="post" action="respuestaAnadirFoto.php" enctype="multipart/form-data" novalidate>
                <fieldset>
                    <legend>Detalles de la fotografía</legend>

                    <label for="anuncio">Anuncio asociado: *</label>
                    <?php if ($idFijo !== null): ?>
                        <?php
                            $adFijo = obtenerDetalleAnuncioBD((int)$idFijo);
                            $nombreAnuncioFijo = $adFijo['Titulo'] ?? ('Anuncio #' . $idFijo);
                        ?>
                        <select id="anuncio_bloqueado" disabled style="background-color: var(--color-fondo); color: var(--color-texto);">
                            <option selected>Anuncio #<?= (int)$idFijo; ?>: <?= e($nombreAnuncioFijo); ?></option>
                        </select>
                        <input type="hidden" name="anuncio" value="<?= (int)$idFijo; ?>">
                        <input type="hidden" name="idFijo" value="<?= (int)$idFijo; ?>">
                    <?php else: ?>
                        <select name="anuncio" id="anuncio">
                            <option value="">-- Selecciona un anuncio en el que incluir la foto --</option>
                            <?php foreach ($anunciosUsuario as $ad):
                                $idAd = (int)$ad['IdAnuncio'];
                            ?>
                                <option value="<?= $idAd; ?>" <?= ((string)$valAnuncio === (string)$idAd) ? 'selected' : ''; ?>>
                                    Anuncio #<?= $idAd; ?>: <?= e($ad['Titulo']); ?> (<?= e($ad['Ciudad']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <label for="foto">Seleccionar fichero de imagen (subido previamente al servidor en src/img/):</label>
                    <input type="file" name="foto" id="foto" accept="image/*">

                    <label for="fotoRuta">O indicar nombre del fichero en el servidor (ej: casa1.png):</label>
                    <input type="text" name="fotoRuta" id="fotoRuta" value="<?= e($valFotoRuta); ?>" placeholder="Ej: casa1.png">

                    <label for="tituloFoto">Título de la foto: *</label>
                    <input type="text" name="tituloFoto" id="tituloFoto" value="<?= e($valTituloFoto); ?>" placeholder="Ej: Salón principal luminoso, Terraza al atardecer...">

                    <label for="textoAlt">Texto alternativo (accesibilidad, mín. 10 caracteres): *</label>
                    <input type="text" name="textoAlt" id="textoAlt" value="<?= e($valTextoAlt); ?>" placeholder="Ej: Salón amplio con grandes ventanales orientados al sur">

                    <input type="submit" value="Guardar Fotografía">
                </fieldset>
            </form>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <?php if ($idFijo !== null): ?>
                    <a href="verAnuncio.php?id=<?= (int)$idFijo; ?>" class="conBorde">
                        <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a la ficha del anuncio
                    </a>
                <?php endif; ?>
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis Anuncios"></i> Ir a mis anuncios
                </a>
                <a href="menuUsuario.php" class="conBorde">
                    <i class="fa-solid fa-user" role="img" aria-label="Perfil"></i> Panel de usuario
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
