<?php
/**
 * Parcial compartido para el formulario de creación y modificación de anuncios - HabitaQ (Práctica 10)
 * Variables esperadas:
 * - $modoAnuncio ('crear' | 'modificar')
 * - $actionAnuncio (string)
 * - $idAnuncioEdicion (int|null)
 * - $tiposAnunciosBD, $tiposViviendasBD, $paisesBD (arrays)
 * - $valTitulo, $valTipoAnuncio, $valTipoVivienda, $valPrecio, $valCiudad, $valPais,
 *   $valSuperficie, $valHabitaciones, $valBanos, $valPlanta, $valAnyo, $valDescripcion
 */
$esModificacion = ($modoAnuncio ?? 'crear') === 'modificar';
$textoBoton = $esModificacion ? 'Guardar cambios del anuncio' : 'Publicar Inmueble';
?>
<form method="post" action="<?= e($actionAnuncio); ?>" novalidate>
    <?php if ($esModificacion && !empty($idAnuncioEdicion)): ?>
        <input type="hidden" name="id" value="<?= (int)$idAnuncioEdicion; ?>">
    <?php endif; ?>

    <fieldset>
        <legend>Información general del anuncio</legend>

        <label for="titulo">Título descriptivo del anuncio: *</label>
        <input type="text" name="titulo" id="titulo" value="<?= e($valTitulo ?? ''); ?>" placeholder="Ej: Ático de lujo con terraza panorámica">

        <label for="tipoAnuncio">Tipo de operación: *</label>
        <select name="tipoAnuncio" id="tipoAnuncio">
            <?php foreach ($tiposAnunciosBD as $ta):
                $idTa = (int)$ta['IdTAnuncio'];
                $selTa = ((string)($valTipoAnuncio ?? '') === (string)$idTa || strcasecmp((string)($valTipoAnuncio ?? ''), $ta['NomTAnuncio']) === 0);
            ?>
                <option value="<?= $idTa; ?>" <?= $selTa ? 'selected' : ''; ?>><?= e($ta['NomTAnuncio']); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="tipoVivienda">Tipo de vivienda: *</label>
        <select name="tipoVivienda" id="tipoVivienda">
            <?php foreach ($tiposViviendasBD as $tv):
                $idTv = (int)$tv['IdTVivienda'];
                $selTv = ((string)($valTipoVivienda ?? '') === (string)$idTv || strcasecmp((string)($valTipoVivienda ?? ''), $tv['NomTVivienda']) === 0);
            ?>
                <option value="<?= $idTv; ?>" <?= $selTv ? 'selected' : ''; ?>><?= e($tv['NomTVivienda']); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="precio">Precio (€): *</label>
        <input type="text" name="precio" id="precio" value="<?= e($valPrecio ?? ''); ?>" placeholder="Ej: 285000">
    </fieldset>

    <fieldset>
        <legend>Ubicación del inmueble</legend>

        <label for="ciudad">Ciudad / Municipio: *</label>
        <input type="text" name="ciudad" id="ciudad" value="<?= e($valCiudad ?? ''); ?>" placeholder="Ej: Valencia">

        <label for="pais">País: *</label>
        <select name="pais" id="pais">
            <?php foreach ($paisesBD as $p):
                $idP = (int)$p['IdPais'];
                $selP = ((string)($valPais ?? '5') === (string)$idP || strcasecmp((string)($valPais ?? 'España'), $p['NomPais']) === 0);
            ?>
                <option value="<?= $idP; ?>" <?= $selP ? 'selected' : ''; ?>><?= e($p['NomPais']); ?></option>
            <?php endforeach; ?>
        </select>
    </fieldset>

    <fieldset>
        <legend>Características de la propiedad</legend>

        <label for="superficie">Superficie útil (m²):</label>
        <input type="text" name="superficie" id="superficie" value="<?= e($valSuperficie ?? ''); ?>" placeholder="Ej: 120">

        <label for="habitaciones">Número de habitaciones:</label>
        <input type="text" name="habitaciones" id="habitaciones" value="<?= e($valHabitaciones ?? ''); ?>" placeholder="Ej: 3">

        <label for="banos">Número de baños:</label>
        <input type="text" name="banos" id="banos" value="<?= e($valBanos ?? ''); ?>" placeholder="Ej: 2">

        <label for="planta">Planta / Altura (número entero):</label>
        <input type="text" name="planta" id="planta" value="<?= e($valPlanta ?? ''); ?>" placeholder="Ej: 2 (0 para bajo, -1 sótano)">

        <label for="anyo">Año de construcción:</label>
        <input type="text" name="anyo" id="anyo" value="<?= e($valAnyo ?? ''); ?>" placeholder="Ej: 2020">

        <label for="descripcion">Descripción detallada: *</label>
        <textarea name="descripcion" id="descripcion" placeholder="Describe los puntos fuertes del inmueble..."><?= e($valDescripcion ?? ''); ?></textarea>
    </fieldset>

    <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <input type="submit" value="<?= e($textoBoton); ?>">
        <a href="<?= $esModificacion ? 'verAnuncio.php?id=' . (int)$idAnuncioEdicion : 'menuUsuario.php'; ?>" class="btn-secundario">Cancelar y volver</a>
    </div>
</form>
