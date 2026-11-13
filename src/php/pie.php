<?php
/**
 * Pie de página común - HabitaQ
 */
require_once(__DIR__ . '/funciones.php');
$ultimosVisitados = obtenerUltimosAnuncios();
?>
    <aside class="ultimos-anuncios" aria-label="Últimos anuncios visitados">
        <h3>Últimos anuncios visitados</h3>
        <?php if (empty($ultimosVisitados)): ?>
            <p style="font-size: 0.95rem; color: var(--color-texto-suave, #666); margin: 0.5rem 0 0;">No has visitado ningún anuncio todavía.</p>
        <?php else: ?>
            <div class="lista-ultimos-anuncios">
                <?php foreach ($ultimosVisitados as $idVisitado):
                    $adVisitado = obtenerDatosAnuncio($idVisitado);
                    $fotoAd = htmlspecialchars($adVisitado['fotoPrincipal'] ?? '../img/casa1.png');
                    $tituloAd = htmlspecialchars($adVisitado['titulo'] ?? ('Anuncio #' . $idVisitado));
                    $ciudadAd = htmlspecialchars($adVisitado['ciudad'] ?? 'Alicante');
                    $paisAd = htmlspecialchars($adVisitado['pais'] ?? 'España');
                    $precioAd = htmlspecialchars($adVisitado['precio'] ?? 'Consultar');
                ?>
                <a href="detalleAdd.php?id=<?= (int)$idVisitado ?>" class="anuncio-visitado">
                    <img src="<?= $fotoAd ?>" alt="<?= $tituloAd ?>">
                    <span>
                        <strong><?= $tituloAd ?></strong>
                        <span><?= $ciudadAd ?>, <?= $paisAd ?></span>
                        <span><?= $precioAd ?></span>
                    </span>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </aside>

    <footer>
        <p>Pau Cremades García. Antonio Carbonell Gómez</p>
        <p>&copy; HabitaQ &bull; <a href="accesibilidad.php">Declaración de accesibilidad</a></p>
    </footer>
</body>

</html>

