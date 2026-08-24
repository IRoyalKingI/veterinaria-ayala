<?php
// ============================================================
// includes/header.php
// Encabezado HTML reutilizable para todas las pÃ¡ginas internas
//
// Uso: include al INICIO de cada pÃ¡gina protegida, despuÃ©s de
// haber llamado a verificarSesion().
//
// Requiere que las variables $tituloPagina y $iconoPagina
// estÃ©n definidas en la pÃ¡gina que lo incluye.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarSesion(); // Protege la pÃ¡gina; redirige si no hay sesiÃ³n

$usuario = obtenerUsuarioActual();

// Inicial del nombre para el avatar
$inicialAvatar = strtoupper(substr($usuario['nombre'], 0, 1));

// Valores por defecto si la pÃ¡gina no los definiÃ³
$tituloPagina = $tituloPagina ?? 'Panel';
$iconoPagina  = $iconoPagina  ?? 'ðŸ“‹';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloPagina) ?> â€“ ClÃ­nica Veterinaria Ayala</title>
    <link rel="stylesheet" href="/veterinaria_ayala/assets/css/style.css">
</head>
<body>
<div class="app-contenedor">

    <!-- SIDEBAR (se incluye desde sidebar.php) -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="contenido-principal">

        <!-- HEADER SUPERIOR -->
        <header class="header-top">
            <div style="display:flex; align-items:center; gap:10px;">
                <button id="sidebarToggle" class="btn btn-secundario btn-sm" style="display:none; padding:6px 10px; font-size:1.1rem; line-height:1; font-weight:bold; border-radius:6px; cursor:pointer;" title="Abrir menÃº">
                    â˜°
                </button>
                <div class="header-titulo">
                    <?= $iconoPagina ?> <?= htmlspecialchars($tituloPagina) ?>
                </div>
            </div>

            <div class="header-usuario">
                <div class="usuario-info">
                    <div class="nombre"><?= htmlspecialchars($usuario['nombre']) ?></div>
                    <span class="rol-badge"><?= etiquetaRol($usuario['rol']) ?></span>
                </div>
                <div class="avatar" title="<?= htmlspecialchars($usuario['nombre']) ?>">
                    <?= $inicialAvatar ?>
                </div>
                <a href="/veterinaria_ayala/logout.php"
                   class="btn btn-secundario btn-sm"
                   title="Cerrar sesiÃ³n"
                   onclick="return confirm('Â¿Seguro que quieres cerrar sesiÃ³n?')">
                   ðŸšª Salir
                </a>
            </div>
        </header>

        <!-- CONTENIDO DE LA PÃGINA -->
        <main class="pagina-contenido">


