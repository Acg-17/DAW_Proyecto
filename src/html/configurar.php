<?php
/**
 * Página "Configurar" - HabitaQ (Área privada - Práctica 10)
 * Permite al usuario elegir el estilo alternativo y guardarlo en la base de datos.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$estilosBD = obtenerEstilosBD();
$estiloActual = $_SESSION['estilo'] ?? 'variables.css';
$erroresFlash = consumirFlashdata('error_configurar', []);
$title = 'Configurar Estilo Visual';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-palette" role="img" aria-label="Estilos"></i> Configurar Apariencia y Accesibilidad</h2>
            <p>Selecciona el tema visual que deseas utilizar en HabitaQ. Tu preferencia quedará guardada en tu cuenta para futuras visitas.</p>

            <?php if (!empty($erroresFlash)): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <ul>
                        <?php foreach ($erroresFlash as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($estilosBD)): ?>
                <form method="post" action="respuestaConfigurar.php" novalidate>
                    <fieldset>
                        <legend>Estilos alternativos disponibles</legend>

                        <?php foreach ($estilosBD as $est):
                            $idEst = (int)$est['IdEstilo'];
                            $esActivo = ($est['Fichero'] === $estiloActual);
                        ?>
                            <div style="margin-bottom: 0.75rem; padding: 0.75rem; border: 1px solid var(--color-borde); border-radius: var(--radio-borde-sm, 6px); background: var(--color-superficie);">
                                <label for="estilo_<?= $idEst; ?>" style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer; margin: 0;">
                                    <input type="radio" id="estilo_<?= $idEst; ?>" name="estilo" value="<?= $idEst; ?>" <?= $esActivo ? 'checked' : ''; ?> style="width: auto; margin-top: 0.25rem;">
                                    <span>
                                        <strong><?= e($est['Nombre']); ?></strong>
                                        <?php if ($esActivo): ?> <em>(Activo actualmente)</em><?php endif; ?><br>
                                        <small><?= e($est['Descripcion'] ?? ''); ?> (<code><?= e($est['Fichero']); ?></code>)</small>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>

                        <input type="submit" value="Aplicar y guardar estilo">
                    </fieldset>
                </form>
            <?php else: ?>
                <p>No se han encontrado estilos configurados en la base de datos.</p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="menuUsuario.php" class="conBorde">
                    <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver al menú de usuario
                </a>
                <a href="accesibilidad.php" class="conBorde">
                    <i class="fa-solid fa-universal-access" role="img" aria-label="Accesibilidad"></i> Declaración de accesibilidad
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
