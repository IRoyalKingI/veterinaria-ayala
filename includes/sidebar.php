<?php
// ============================================================
// includes/sidebar.php
// MenÃº lateral de navegaciÃ³n, adaptado segÃºn el rol del usuario
//
// Cada enlace solo aparece si el rol del usuario tiene acceso.
// Roles: admin | veterinario | recepcionista
// ============================================================

// $usuario ya estÃ¡ disponible desde header.php
$rol = $usuario['rol'] ?? '';

// Detecta la pÃ¡gina actual para marcar el enlace activo
$rutaActual = $_SERVER['REQUEST_URI'];
?>

<aside class="sidebar" id="sidebar">

    <!-- Logo del sistema -->
    <div class="sidebar-logo" style="display:flex; justify-content:space-between; align-items:center; width:100%;">
        <div style="display:flex; align-items:center; gap:12px;">
            <span class="icono-logo">ðŸ¾</span>
            <div>
                <h2>ClÃ­nica Vet. Ayala</h2>
                <span>Sistema de GestiÃ³n</span>
            </div>
        </div>
        <button id="sidebarClose" style="display:none; background:transparent; border:none; color:white; font-size:1.3rem; cursor:pointer; padding:0 8px;" title="Cerrar menÃº">
            âœ•
        </button>
    </div>

    <!-- SecciÃ³n: Principal (todos los roles) -->
    <div class="sidebar-seccion">
        <p class="sidebar-seccion-titulo">Principal</p>

        <a href="/veterinaria_ayala/dashboard/index.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'dashboard') ? 'activo' : '' ?>">
            <span class="icono">ðŸ </span> Dashboard
        </a>
    </div>

    <!-- SecciÃ³n: Pacientes (admin, veterinario, recepcionista) -->
    <div class="sidebar-seccion">
        <p class="sidebar-seccion-titulo">Pacientes</p>

        <a href="/veterinaria_ayala/mascotas/index.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'mascotas') ? 'activo' : '' ?>">
            <span class="icono">ðŸ¶</span> Mascotas
        </a>

        <a href="/veterinaria_ayala/mascotas/propietarios.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'propietarios') ? 'activo' : '' ?>">
            <span class="icono">ðŸ‘¤</span> Propietarios
        </a>
    </div>

    <!-- SecciÃ³n: ClÃ­nica (admin y veterinario) -->
    <?php if (in_array($rol, ['admin', 'veterinario'])): ?>
    <div class="sidebar-seccion">
        <p class="sidebar-seccion-titulo">ClÃ­nica</p>

        <a href="/veterinaria_ayala/consultas/index.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'consultas') ? 'activo' : '' ?>">
            <span class="icono">ðŸ©º</span> Consultas
        </a>

        <a href="/veterinaria_ayala/vacunas/index.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'vacunas') ? 'activo' : '' ?>">
            <span class="icono">ðŸ’‰</span> Vacunas
        </a>

        <a href="/veterinaria_ayala/consultas/tratamientos.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'tratamientos') ? 'activo' : '' ?>">
            <span class="icono">ðŸ’Š</span> Tratamientos
        </a>
    </div>
    <?php endif; ?>

    <!-- SecciÃ³n: Agenda (todos los roles) -->
    <div class="sidebar-seccion">
        <p class="sidebar-seccion-titulo">Agenda</p>

        <a href="/veterinaria_ayala/citas/index.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'citas') ? 'activo' : '' ?>">
            <span class="icono">ðŸ“…</span> Citas
        </a>
    </div>

    <!-- SecciÃ³n: Reportes (admin y recepcionista) -->
    <?php if (in_array($rol, ['admin', 'recepcionista'])): ?>
    <div class="sidebar-seccion">
        <p class="sidebar-seccion-titulo">Reportes</p>

        <a href="/veterinaria_ayala/reportes/index.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'reportes') ? 'activo' : '' ?>">
            <span class="icono">ðŸ“Š</span> Reportes
        </a>
    </div>
    <?php endif; ?>

    <!-- SecciÃ³n: AdministraciÃ³n (solo admin) -->
    <?php if ($rol === 'admin'): ?>
    <div class="sidebar-seccion">
        <p class="sidebar-seccion-titulo">AdministraciÃ³n</p>

        <a href="/veterinaria_ayala/admin/usuarios.php"
           class="sidebar-enlace <?= str_contains($rutaActual, 'admin') ? 'activo' : '' ?>">
            <span class="icono">âš™ï¸</span> Usuarios del Sistema
        </a>
    </div>
    <?php endif; ?>

    <!-- Pie del sidebar -->
    <div class="sidebar-pie">
        ITSE â€“ Residencia Profesional <?= date('Y') ?>
    </div>

</aside>


