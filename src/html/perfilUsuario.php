<?php
/**
 * Página Perfil Público de Usuario - HabitaQ
 * Muestra información del anunciante (nombre de usuario, foto, fecha de registro)
 * y un listado simplificado con todos los anuncios que ha publicado.
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

$idOUsuario = $_GET['id'] ?? ($_GET['usuario'] ?? 1);
$perfil = obtenerPerfilUsuarioBD($idOUsuario);

// Fallback en caso de que la BD no esté disponible o el usuario no exista
if (!$perfil) {
    $nombreUsuario = is_numeric($idOUsuario) ? ($idOUsuario == 1 ? 'Pau' : 'Antonio') : (string)$idOUsuario;
    $perfil = [
        'IdUsuario' => is_numeric($idOUsuario) ? (int)$idOUsuario : 1,
        'NomUsuario' => $nombreUsuario,
        'Email' => strtolower($nombreUsuario) . '@habitaq.com',
        'Ciudad' => 'Alicante',
        'NomPais' => 'España',
        'Foto' => '../img/user.png',
        'FRegistro' => '2026-09-01 10:00:00',
        'Anuncios' => [
            [
                'IdAnuncio' => 1,
                'Titulo' => 'Casa moderna con jardín',
                'FPrincipal' => '../img/casa1.png',
                'Alternativo' => 'Fachada exterior de casa moderna con jardín privado',
                'Precio' => 285000,
                'Ciudad' => 'Valencia',
                'NomPais' => 'España',
                'NomTVivienda' => 'Vivienda',
                'NomTAnuncio' => 'Venta',
                'FRegistro' => '2026-09-15 10:00:00'
            ],
            [
                'IdAnuncio' => 2,
                'Titulo' => 'Chalet exclusivo junto al mar',
                'FPrincipal' => '../img/casa2.png',
                'Alternativo' => 'Vista frontal de chalet exclusivo junto al mar',
                'Precio' => 420000,
                'Ciudad' => 'Alicante',
                'NomPais' => 'España',
                'NomTVivienda' => 'Vivienda',
                'NomTAnuncio' => 'Venta',
                'FRegistro' => '2026-09-18 12:20:00'
            ]
        ]
    ];
}

$title = 'Perfil de ' . $perfil['NomUsuario'];
$fechaIncorporacion = !empty($perfil['FRegistro']) ? date('d/m/Y', strtotime($perfil['FRegistro'])) : '01/09/2026';
$totalAnunciosUsuario = count($perfil['Anuncios'] ?? []);

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section style="background-color: var(--color-superficie); border-left: 4px solid var(--color-primario); display: flex; gap: 2rem; align-items: center; flex-wrap: wrap;">
            <div>
                <img src="<?= e($perfil['Foto'] ?: '../img/user.png'); ?>" alt="Avatar de <?= e($perfil['NomUsuario']); ?>" width="110" height="110" style="border-radius: 50%; object-fit: cover; border: 3px solid var(--color-borde);">
            </div>
            <div>
                <h2>Perfil del anunciante: <?= e($perfil['NomUsuario']); ?></h2>
                <p style="margin: 0.35rem 0;">
                    <i class="fa-solid fa-calendar-check" role="img" aria-label="Fecha de registro"></i> Miembro de HabitaQ desde: <strong><?= e($fechaIncorporacion); ?></strong>
                </p>
                <?php if (!empty($perfil['Ciudad']) || !empty($perfil['NomPais'])): ?>
                    <p style="margin: 0.35rem 0;">
                        <i class="fa-solid fa-location-dot" role="img" aria-label="Ubicación"></i> Ubicación: <strong><?= e($perfil['Ciudad'] ?: 'Alicante'); ?>, <?= e($perfil['NomPais'] ?: 'España'); ?></strong>
                    </p>
                <?php endif; ?>
                <p style="margin: 0.35rem 0;">
                    <i class="fa-solid fa-bullhorn" role="img" aria-label="Anuncios"></i> Inmuebles publicados: <strong><?= $totalAnunciosUsuario; ?></strong>
                </p>
            </div>
        </section>

        <section>
            <h2>Inmuebles publicados por <?= e($perfil['NomUsuario']); ?></h2>
            <p>Listado simplificado de propiedades disponibles anunciadas por este usuario:</p>

            <?php if ($totalAnunciosUsuario > 0): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-top: 1rem;">
                    <?php foreach ($perfil['Anuncios'] as $ad):
                        $idAd = (int)$ad['IdAnuncio'];
                        $tituloAd = htmlspecialchars($ad['Titulo'] ?? 'Inmueble');
                        $fotoAd = htmlspecialchars($ad['FPrincipal'] ?? '../img/casa1.png');
                        $altAd = htmlspecialchars($ad['Alternativo'] ?? $tituloAd);
                        $ciudadAd = htmlspecialchars($ad['Ciudad'] ?? '');
                        $paisAd = htmlspecialchars($ad['NomPais'] ?? 'España');
                        $precioTexto = number_format((float)($ad['Precio'] ?? 0), 2, ',', '.') . ' €';
                        $fechaPub = !empty($ad['FRegistro']) ? date('d/m/Y', strtotime($ad['FRegistro'])) : '';
                    ?>
                        <article style="background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde); padding: 1rem; box-shadow: var(--sombra-tarjeta); display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <img src="<?= $fotoAd; ?>" alt="<?= $altAd; ?>" style="width: 100%; height: 180px; object-fit: cover; border-radius: var(--radio-borde-sm);">
                                <h3 style="margin: 0.75rem 0 0.35rem 0; font-size: 1.15rem;"><?= $tituloAd; ?></h3>
                                <p style="font-size: 0.9rem; color: var(--color-texto-suave); margin: 0.25rem 0;">
                                    <?= $ciudadAd; ?>, <?= $paisAd; ?> &bull; <?= $fechaPub; ?>
                                </p>
                                <p style="font-size: 1.15rem; font-weight: bold; color: var(--color-primario); margin: 0.5rem 0;">
                                    <?= $precioTexto; ?>
                                </p>
                            </div>
                            <div style="margin-top: 1rem;">
                                <a href="detalleAdd.php?id=<?= $idAd; ?>" class="conBorde" style="display: inline-block; text-align: center; width: 100%; box-sizing: border-box;">
                                    Ver detalle del inmueble &rarr;
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="padding: 1.5rem; background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde);">
                    Este usuario no tiene inmuebles publicados actualmente.
                </p>
            <?php endif; ?>

            <div style="margin-top: 2rem;">
                <a href="resultadoBusqueda.php" class="conBorde">
                    <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a la búsqueda de inmuebles
                </a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
