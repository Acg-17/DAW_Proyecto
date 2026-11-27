<?php
/**
 * Página "Configurar" - HabitaQ (Área privada)
 * Muestra el listado de estilos alternativos disponibles en la base de datos.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$estilosBD = obtenerEstilosBD();
$estiloActual = $_SESSION['estilo'] ?? 'variables.css';
$title = 'Configurar Estilo Visual';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-palette" role="img" aria-label="Estilos"></i> Configurar Apariencia y Accesibilidad</h2>
            <p>Listado de temas visuales disponibles en HabitaQ. Actualmente tienes asignado el estilo <strong><?= e($estiloActual); ?></strong>.</p>

            <?php if (!empty($estilosBD)): ?>
                <table style="width: 100%; margin-top: 1rem;">
                    <caption>Estilos alternativos registrados en el sistema</caption>
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nombre del estilo</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Hoja CSS</th>
                            <th scope="col">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($estilosBD as $est):
                            $esActivo = ($est['Fichero'] === $estiloActual);
                        ?>
                            <tr>
                                <td>#<?= (int)$est['IdEstilo']; ?></td>
                                <td><strong><?= e($est['Nombre']); ?></strong></td>
                                <td><?= e($est['Descripcion'] ?? ''); ?></td>
                                <td><code><?= e($est['Fichero']); ?></code></td>
                                <td>
                                    <?php if ($esActivo): ?>
                                        <strong>Activo actualmente</strong>
                                    <?php else: ?>
                                        Disponible
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
