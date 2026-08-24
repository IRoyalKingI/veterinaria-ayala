<?php
// ============================================================
// logout.php
// Cierra la sesiÃ³n activa y redirige al login
// ============================================================

require_once __DIR__ . '/includes/auth.php';

cerrarSesion(); // Destruye toda la sesiÃ³n

// Redirige al login con mensaje de confirmaciÃ³n
header("Location: /veterinaria_ayala/login.php?msg=sesion_cerrada");
exit;


