<?php
/**
 * Página "Darme de baja" (Confirmación previa) - HabitaQ (Área privada - Práctica 10)
 * Muestra el resumen de anuncios y fotos del usuario y solicita su contraseña actual
 * para confirmar la eliminación definitiva de la cuenta.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$datosUsuario = buscarUsuarioPorLogin($usuarioActual);
$idUsuario = (int)($datosUsuario['id'] ?? 0);
$resumen = ($idUsuario > 0)
    ? obtenerResumenBajaUsuarioBD($idUsuario)
    : ['anuncios' => [], 'totalAnuncios' => 0, 'totalFotos' => 0];

$erroresFlash = consumirFlashdata('error_baja', []);
$title = 'Darme de Baja';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-user-xmark" role="img" aria-label="Baja"></i> Confirmar Baja de Cuenta</h2>
            <p>Esta operación eliminará permanentemente tu cuenta (<strong><?= e($usuarioActual); ?></strong>) y todos los datos asociados en la base de datos (anuncios, fotografías registradas, solicitudes y mensajes). Esta acción no se puede deshacer.</p>

            <?php if (!empty($erroresFlash)): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <ul>
                        <?php foreach ($erroresFlash as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <fieldset>
                <legend>Resumen de información que será eliminada</legend>
                <p>
                    Total de anuncios publicados: <strong><?= (int)$resumen['totalAnuncios']; ?></strong> &bull;
                    Total de fotografías registradas: <strong><?= (int)$resumen['totalFotos']; ?></strong>
                </p>

                <?php if (!empty($resumen['anuncios'])): ?>
                    <table style="width: 100%; margin-top: 1rem;">
                        <caption>Listado de tus anuncios y número de fotos asociadas</caption>
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Título del anuncio</th>
                                <th scope="col">Ciudad</th>
                                <th scope="col">Precio</th>
                                <th scope="col">Número de fotos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resumen['anuncios'] as $ad): ?>
                                <tr>
                                    <td>#<?= (int)$ad['IdAnuncio']; ?></td>
                                    <td><strong><?= e($ad['Titulo']); ?></strong></td>
                                    <td><?= e($ad['Ciudad']); ?></td>
                                    <td><?= number_format((float)$ad['Precio'], 2, ',', '.'); ?> €</td>
                                    <td><strong><?= (int)$ad['NumFotos']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Actualmente no tienes ningún anuncio publicado en la plataforma.</p>
                <?php endif; ?>
            </fieldset>

            <form method="post" action="respuestaDarmeDeBaja.php" novalidate style="margin-top: 1.5rem;">
                <fieldset>
                    <legend>Confirmación de seguridad</legend>
                    <label for="passwordActual">Introduce tu contraseña actual para confirmar la baja definitiva: *</label>
                    <input type="password" id="passwordActual" name="passwordActual" value="" placeholder="Tu contraseña actual">

                    <div style="margin-top: 1rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                        <input type="submit" value="Confirmar y eliminar mi cuenta definitivamente">
                        <a href="menuUsuario.php" class="conBorde">Cancelar y volver al menú</a>
                    </div>
                </fieldset>
            </form>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
