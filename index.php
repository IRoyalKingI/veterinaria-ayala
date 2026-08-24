<?php
// ============================================================
// index.php (raÃ­z del proyecto)
// Redirige automÃ¡ticamente al login o al dashboard
// segÃºn si el usuario tiene sesiÃ³n activa.
// ============================================================

require_once __DIR__ . '/includes/auth.php';

if (estaLogueado()) {
    header("Location: /veterinaria_ayala/dashboard/index.php");
} else {
    header("Location: /veterinaria_ayala/login.php");
}
exit;


