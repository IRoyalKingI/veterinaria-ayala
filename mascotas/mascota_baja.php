<?php
// ============================================================
// mascotas/mascota_baja.php
// Da de baja (desactiva) una mascota del sistema.
// No elimina el registro para conservar el historial clÃ­nico.
// Solo el rol 'admin' puede dar de baja.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarRol(['admin']); // Solo administradores

$pdo = obtenerConexion();
$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = $pdo->prepare("UPDATE mascotas SET activo = 0 WHERE id = :id");
    $stmt->execute([':id' => $id]);
}

header("Location: /veterinaria_ayala/mascotas/index.php?msg=baja");
exit;


