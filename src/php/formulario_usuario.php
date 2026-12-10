<?php
/**
 * Parcial compartido para el formulario de datos de usuario (registro y modificación).
 * Variables esperadas:
 * - $modoFormulario ('registro' | 'edicion')
 * - $actionFormulario (string)
 * - $valUsuario, $valEmail, $valSexo, $valNacimiento, $valCiudad, $valPais
 * - $paisesBD (array de filas IdPais, NomPais)
 */
$esEdicion = ($modoFormulario ?? 'registro') === 'edicion';
$textoBoton = $esEdicion ? 'Guardar cambios' : 'Completar Registro';
?>
<form id="formRegistro" method="post" action="<?= e($actionFormulario); ?>" novalidate>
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

        <label for="foto">Foto de perfil (opcional):</label>
        <input type="file" id="foto" name="foto" accept="image/*">

        <?php if ($esEdicion): ?>
            <div style="margin-top: 1rem; padding: 1rem; border: 1px solid var(--color-borde); border-radius: var(--radio-borde-sm, 6px); background: var(--color-fondo);">
                <label for="passwordActual">Contraseña actual (obligatoria para confirmar los cambios): *</label>
                <input type="password" id="passwordActual" name="passwordActual" value="" placeholder="Introduce tu contraseña actual">
            </div>
        <?php endif; ?>

        <input type="submit" value="<?= e($textoBoton); ?>">
    </fieldset>
</form>
