<?php
/**
 * Cabecera HTML y metadatos comunes - HabitaQ
 * Aplica el estilo preferido del usuario mediante persistencia en sesión PHP (Práctica 8).
 */
require_once(__DIR__ . '/funciones.php');
iniciarSesionSegura();

if (!isset($title)) {
    $title = 'Portal Inmobiliario';
}

// Estilo asignado al usuario en sesión, o estilo principal por defecto
$estiloActivo = $_SESSION['estilo'] ?? 'variables.css';

// Lista de temas disponibles en HabitaQ
$estilosDisponibles = [
    'variables.css'                             => 'Estilo principal',
    'variables-oscuro.css'                      => 'Tema oscuro / Modo noche',
    'variables-letra-grande.css'                => 'Letras grandes',
    'variables-contraste.css'                   => 'Alto contraste',
    'variables-accesibilidad-combinada.css'     => 'Alto contraste + Letras grandes',
    'variables-impresion.css'                   => 'Modo de impresión'
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HabitaQ - <?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="../img/favicon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos.css">

    <!-- Estilos principal y alternativos (Persistencia de tema mediante sesión PHP) -->
    <?php foreach ($estilosDisponibles as $archivo => $tituloEstilo): ?>
        <?php if ($archivo === $estiloActivo): ?>
            <link rel="stylesheet" type="text/css" href="../css/<?= $archivo; ?>" title="<?= $tituloEstilo; ?>" />
        <?php else: ?>
            <link rel="alternate stylesheet" type="text/css" href="../css/<?= $archivo; ?>" title="<?= $tituloEstilo; ?>" />
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (!empty($extraScripts)): ?>
        <?= $extraScripts; ?>
    <?php endif; ?>
</head>
