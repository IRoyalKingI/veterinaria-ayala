<?php
// ============================================================
// login.php
// PÃ¡gina de inicio de sesiÃ³n del sistema
//
// Flujo:
//   GET  â†’ Muestra el formulario de login
//   POST â†’ Procesa las credenciales y redirige si son correctas
// ============================================================

require_once __DIR__ . '/includes/auth.php';

// Si el usuario ya estÃ¡ logueado, lo manda directo al dashboard
if (estaLogueado()) {
    header("Location: /veterinaria_ayala/dashboard/index.php");
    exit;
}

$error   = '';   // Mensaje de error para mostrar al usuario
$email   = '';   // Preservar el email escrito si hay error

// â”€â”€ Procesamiento del formulario (mÃ©todo POST) â”€â”€
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Limpia y obtiene los datos enviados
    $email      = trim($_POST['email']      ?? '');
    $contrasena = trim($_POST['contrasena'] ?? '');

    if (empty($email) || empty($contrasena)) {
        $error = 'Por favor ingresa tu correo y contraseÃ±a.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El formato del correo electrÃ³nico no es vÃ¡lido.';
    } else {
        // Intenta iniciar sesiÃ³n con las credenciales proporcionadas
        if (iniciarSesionUsuario($email, $contrasena)) {
            // Redirige al dashboard si el login fue exitoso
            header("Location: /veterinaria_ayala/dashboard/index.php");
            exit;
        } else {
            $error = 'Correo o contraseÃ±a incorrectos. Intenta de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar SesiÃ³n â€“ ClÃ­nica Veterinaria Ayala</title>
    <meta name="description" content="Sistema de gestiÃ³n interno de la ClÃ­nica Veterinaria Ayala. Acceso solo para personal autorizado.">
    <link rel="stylesheet" href="/veterinaria_ayala/assets/css/style.css">
</head>
<body class="login-body">

    <div class="login-card">

        <!-- Logo y nombre del sistema -->
        <div class="login-logo">
            <span class="icono-paw">ðŸ¾</span>
            <h1>ClÃ­nica Veterinaria Ayala</h1>
            <p>Sistema de GestiÃ³n Integral</p>
        </div>

        <!-- Mensaje de error (solo se muestra si hay error) -->
        <?php if (!empty($error)): ?>
            <div class="alerta alerta-error" role="alert">
                âš ï¸ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Formulario de login -->
        <form method="POST" action="/veterinaria_ayala/login.php" novalidate>

            <!-- Campo: Correo electrÃ³nico -->
            <div class="form-grupo">
                <label for="email">Correo electrÃ³nico</label>
                <div class="input-icono">
                    <span>âœ‰ï¸</span>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="usuario@veterinariaayala.com"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                        autocomplete="email"
                    >
                </div>
            </div>

            <!-- Campo: ContraseÃ±a -->
            <div class="form-grupo">
                <label for="contrasena">ContraseÃ±a</label>
                <div class="input-icono">
                    <span>ðŸ”’</span>
                    <input
                        type="password"
                        id="contrasena"
                        name="contrasena"
                        placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢"
                        required
                        autocomplete="current-password"
                    >
                </div>
            </div>

            <!-- BotÃ³n de acceso -->
            <button type="submit" class="btn btn-primario" id="btn-login">
                ðŸ”‘ Iniciar SesiÃ³n
            </button>

        </form>
    </div>

    <script>
        // Agrega efecto de carga al botÃ³n al hacer submit
        document.querySelector('form').addEventListener('submit', function() {
            const btn = document.getElementById('btn-login');
            btn.textContent = 'â³ Verificando...';
            btn.disabled = true;
        });
    </script>

</body>
</html>


