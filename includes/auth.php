<?php
// ============================================================
// includes/auth.php
// Funciones de autenticaciÃ³n y control de acceso por rol
//
// Este archivo centraliza toda la lÃ³gica de seguridad.
// Cualquier pÃ¡gina protegida debe incluirlo y llamar a
// verificarSesion() al inicio.
// ============================================================

require_once __DIR__ . '/../config/database.php';

// Inicia la sesiÃ³n PHP si aÃºn no estÃ¡ activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// FUNCIÃ“N: iniciarSesionUsuario
// Verifica las credenciales contra la BD y crea la sesiÃ³n.
// Retorna true si el login fue exitoso, false si no.
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function iniciarSesionUsuario(string $email, string $contrasena): bool {
    $pdo = obtenerConexion();

    // Busca el usuario por email (solo usuarios activos)
    $stmt = $pdo->prepare("
        SELECT id, nombre, email, contrasena, rol
        FROM usuarios
        WHERE email = :email AND activo = 1
        LIMIT 1
    ");
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    // Verifica que el usuario exista y que la contraseÃ±a sea correcta
    // password_verify compara el texto plano con el hash bcrypt
    if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
        // Regenera el ID de sesiÃ³n para prevenir ataques de fijaciÃ³n de sesiÃ³n
        session_regenerate_id(true);

        // Guarda los datos del usuario en la sesiÃ³n
        $_SESSION['usuario_id']  = $usuario['id'];
        $_SESSION['nombre']      = $usuario['nombre'];
        $_SESSION['email']       = $usuario['email'];
        $_SESSION['rol']         = $usuario['rol'];

        return true;
    }

    return false;
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// FUNCIÃ“N: estaLogueado
// Verifica si hay una sesiÃ³n activa.
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function estaLogueado(): bool {
    return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// FUNCIÃ“N: verificarSesion
// Debe llamarse al inicio de cada pÃ¡gina protegida.
// Si no hay sesiÃ³n activa, redirige al login.
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function verificarSesion(): void {
    if (!estaLogueado()) {
        header("Location: /veterinaria_ayala/login.php");
        exit;
    }
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// FUNCIÃ“N: verificarRol
// Verifica que el usuario tenga alguno de los roles permitidos.
// Uso: verificarRol(['admin', 'veterinario'])
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function verificarRol(array $rolesPermitidos): void {
    verificarSesion(); // Primero asegura que haya sesiÃ³n

    if (!in_array($_SESSION['rol'], $rolesPermitidos, true)) {
        // El usuario estÃ¡ logueado pero no tiene permiso para esa secciÃ³n
        header("Location: /veterinaria_ayala/dashboard/index.php?error=acceso_denegado");
        exit;
    }
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// FUNCIÃ“N: cerrarSesion
// Destruye completamente la sesiÃ³n activa.
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function cerrarSesion(): void {
    // VacÃ­a el arreglo de sesiÃ³n
    $_SESSION = [];

    // Elimina la cookie de sesiÃ³n del navegador
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Destruye la sesiÃ³n en el servidor
    session_destroy();
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// FUNCIÃ“N: obtenerUsuarioActual
// Retorna un array con los datos del usuario en sesiÃ³n.
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function obtenerUsuarioActual(): array {
    return [
        'id'     => $_SESSION['usuario_id'] ?? null,
        'nombre' => $_SESSION['nombre']     ?? '',
        'email'  => $_SESSION['email']      ?? '',
        'rol'    => $_SESSION['rol']        ?? '',
    ];
}

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// FUNCIÃ“N: etiquetaRol
// Convierte el nombre interno del rol a una etiqueta legible.
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function etiquetaRol(string $rol): string {
    return match($rol) {
        'admin'          => 'Administrador',
        'veterinario'    => 'Veterinario',
        'recepcionista'  => 'Recepcionista',
        default          => ucfirst($rol),
    };
}


