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
$textoBoton = $esEdicion ? 'Guardar cambios' : 'Completar Registro &rarr;';
?>
<form id="formRegistro" method="post" action="<?= e($actionFormulario); ?>" novalidate>
    <fieldset>
        <legend>Datos de acceso y personales</legend>

        <label for="usuario">Nombre de usuario: *</label>
        <input type="text" id="usuario" name="usuario" value="<?= e($valUsuario); ?>" placeholder="Tu nombre de usuario" <?= $esEdicion ? 'readonly' : ''; ?>>

        <label for="password"><?= $esEdicion ? 'Nueva contraseña (opcional):' : 'Contraseña: *'; ?></label>
        <input type="password" id="password" name="password" placeholder="<?= $esEdicion ? 'Déjalo vacío para mantener la actual' : 'Introduce tu contraseña'; ?>">

        <label for="repPass"><?= $esEdicion ? 'Repetir nueva contraseña:' : 'Repetir contraseña: *'; ?></label>
        <input type="password" id="repPass" name="repPass" placeholder="Vuelve a introducir la misma contraseña">

        <label for="email">Dirección de correo electrónico: *</label>
        <input type="email" id="email" name="email" value="<?= e($valEmail); ?>" placeholder="nombre@correo.com">

        <label for="sexo">Sexo: *</label>
        <select name="sexo" id="sexo">
            <option value="" disabled <?= ($valSexo === '') ? 'selected' : ''; ?>>Selecciona una opción</option>
            <option value="Hombre" <?= ($valSexo === 'Hombre') ? 'selected' : ''; ?>>Hombre</option>
            <option value="Mujer" <?= ($valSexo === 'Mujer') ? 'selected' : ''; ?>>Mujer</option>
            <option value="No binario" <?= ($valSexo === 'No binario') ? 'selected' : ''; ?>>No binario</option>
            <option value="Prefiero no responder" <?= ($valSexo === 'Prefiero no responder') ? 'selected' : ''; ?>>Prefiero no responder</option>
        </select>

        <label for="nacimiento">Fecha de nacimiento:</label>
        <input type="date" id="nacimiento" name="nacimiento" value="<?= e($valNacimiento); ?>">

        <label for="ciudad">Ciudad de residencia:</label>
        <input type="text" id="ciudad" name="ciudad" value="<?= e($valCiudad); ?>" placeholder="Ej: Alicante">

        <label for="pais">País:</label>
        <select id="pais" name="pais">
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

        <input type="submit" value="<?= $textoBoton; ?>">
    </fieldset>
</form>
