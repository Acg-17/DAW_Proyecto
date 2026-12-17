<?php
/**
 * Parcial compartido para el formulario de datos de usuario (registro y modificación).
 * Variables esperadas:
 * - $modoFormulario ('registro' | 'edicion')
 * - $actionFormulario (string)
 * - $valUsuario, $valEmail, $valSexo, $valNacimiento, $valCiudad, $valPais
 * - $valFotoActual (opcional, string|null en modo edicion)
 * - $paisesBD (array de filas IdPais, NomPais)
 */
require_once(__DIR__ . '/ficheros.php');
$esEdicion = ($modoFormulario ?? 'registro') === 'edicion';
$textoBoton = $esEdicion ? 'Guardar cambios' : 'Completar Registro';
$fotoActualUrl = obtenerUrlFotoPerfil($valFotoActual ?? null);
$tieneFotoPropia = !empty($valFotoActual) && ($valFotoActual !== RUTA_ICONO_USUARIO_DEFECTO);
?>
<form id="formRegistro" method="post" action="<?= e($actionFormulario); ?>" enctype="multipart/form-data" novalidate>
    <fieldset>
        <legend>Datos de acceso y personales</legend>

        <label for="usuario">Nombre de usuario: *</label>
        <input type="text" id="usuario" name="usuario" value="<?= e($valUsuario); ?>" placeholder="3-15 caracteres, empieza por letra">

        <label for="password"><?= $esEdicion ? 'Nueva contraseña (opcional):' : 'Contraseña: *'; ?></label>
        <input type="password" id="password" name="password" value="" placeholder="<?= $esEdicion ? 'Déjalo vacío para mantener la actual' : '6-15 caracteres (Mayús, minús y número)'; ?>">

        <label for="repPass"><?= $esEdicion ? 'Repetir nueva contraseña:' : 'Repetir contraseña: *'; ?></label>
        <input type="password" id="repPass" name="repPass" value="" placeholder="Vuelve a introducir la misma contraseña">

        <label for="email">Dirección de correo electrónico: *</label>
        <input type="text" id="email" name="email" value="<?= e($valEmail); ?>" placeholder="nombre@correo.com">

        <label for="sexo">Sexo: *</label>
        <select name="sexo" id="sexo">
            <option value="" <?= ($valSexo === '') ? 'selected' : ''; ?>>-- Selecciona una opción --</option>
            <option value="Hombre" <?= ($valSexo === 'Hombre') ? 'selected' : ''; ?>>Hombre</option>
            <option value="Mujer" <?= ($valSexo === 'Mujer') ? 'selected' : ''; ?>>Mujer</option>
            <option value="No binario" <?= ($valSexo === 'No binario') ? 'selected' : ''; ?>>No binario</option>
            <option value="Prefiero no responder" <?= ($valSexo === 'Prefiero no responder') ? 'selected' : ''; ?>>Prefiero no responder</option>
        </select>

        <label for="nacimiento">Fecha de nacimiento (AAAA-MM-DD): *</label>
        <input type="text" id="nacimiento" name="nacimiento" value="<?= e($valNacimiento); ?>" placeholder="Ej: 2000-05-15">

        <label for="ciudad">Ciudad de residencia (opcional):</label>
        <input type="text" id="ciudad" name="ciudad" value="<?= e($valCiudad); ?>" placeholder="Ej: Alicante">

        <label for="pais">País (opcional):</label>
        <select id="pais" name="pais">
            <option value="" <?= ($valPais === '' || $valPais === null) ? 'selected' : ''; ?>>-- Sin especificar --</option>
            <?php foreach ($paisesBD as $p):
                $idP = (int)$p['IdPais'];
                $nomP = $p['NomPais'];
                $seleccionado = ((string)$valPais === (string)$idP || strcasecmp((string)$valPais, $nomP) === 0);
            ?>
                <option value="<?= $idP; ?>" <?= $seleccionado ? 'selected' : ''; ?>><?= e($nomP); ?></option>
            <?php endforeach; ?>
        </select>

        <?php if ($esEdicion): ?>
            <div style="margin: 1rem 0; padding: 1rem; border: 1px solid var(--color-borde); border-radius: var(--radio-borde-sm, 6px); background: var(--color-superficie);">
                <p style="margin-top: 0;"><strong>Fotografía de perfil actual:</strong></p>
                <img src="<?= e($fotoActualUrl); ?>" alt="Foto de perfil actual" style="width: 96px; height: 96px; object-fit: cover; border-radius: 50%; border: 2px solid var(--color-primario); display: block; margin-bottom: 0.75rem;">
                <label for="foto">Subir nueva fotografía de perfil (opcional, reemplaza la actual):</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">

                <?php if ($tieneFotoPropia): ?>
                    <label for="eliminarFoto" style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem; cursor: pointer;">
                        <input type="checkbox" id="eliminarFoto" name="eliminarFoto" value="1" style="width: auto;">
                        Eliminar mi fotografía de perfil actual y mostrar el icono por defecto
                    </label>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <label for="foto">Foto de perfil (opcional, JPG/PNG/GIF/WEBP máx. 5 MB):</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
        <?php endif; ?>

        <?php if ($esEdicion): ?>
            <div style="margin-top: 1rem; padding: 1rem; border: 1px solid var(--color-borde); border-radius: var(--radio-borde-sm, 6px); background: var(--color-fondo);">
                <label for="passwordActual">Contraseña actual (obligatoria para confirmar los cambios): *</label>
                <input type="password" id="passwordActual" name="passwordActual" value="" placeholder="Introduce tu contraseña actual">
            </div>
        <?php endif; ?>

        <input type="submit" value="<?= e($textoBoton); ?>">
    </fieldset>
</form>
