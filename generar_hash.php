<?php
// ============================================================
// generar_hash.php  â† SOLO PARA DESARROLLO / SETUP
// Genera las contraseÃ±as con bcrypt e inserta los usuarios
// de prueba en la base de datos.
//
// INSTRUCCIONES:
//   1. Abre este archivo en el navegador UNA SOLA VEZ:
//      http://localhost/veterinaria_ayala/generar_hash.php
//   2. Verifica que diga "Usuarios creados correctamente"
//   3. ELIMINA este archivo (o renÃ³mbralo) por seguridad
// ============================================================

require_once __DIR__ . '/config/database.php';

$pdo = obtenerConexion();

// Define los usuarios con su contraseÃ±a en texto plano
// En producciÃ³n, las contraseÃ±as deben ser mÃ¡s seguras
$usuarios = [
    [
        'nombre'     => 'Administrador Sistema',
        'email'      => 'admin@veterinariaayala.com',
        'contrasena' => 'admin1234',    // â† CÃ¡mbiala despuÃ©s
        'rol'        => 'admin',
    ],
    [
        'nombre'     => 'Dr. Harry Maldonado Ayala',
        'email'      => 'veterinario@veterinariaayala.com',
        'contrasena' => 'vet1234',
        'rol'        => 'veterinario',
    ],
    [
        'nombre'     => 'LucÃ­a MartÃ­nez',
        'email'      => 'recepcion@veterinariaayala.com',
        'contrasena' => 'recep1234',
        'rol'        => 'recepcionista',
    ],
];

$errores = [];

foreach ($usuarios as $u) {
    try {
        // Genera el hash bcrypt de la contraseÃ±a
        $hash = password_hash($u['contrasena'], PASSWORD_BCRYPT);

        // Inserta o actualiza si ya existe el email
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nombre, email, contrasena, rol)
            VALUES (:nombre, :email, :contrasena, :rol)
            ON DUPLICATE KEY UPDATE
                nombre     = VALUES(nombre),
                contrasena = VALUES(contrasena),
                rol        = VALUES(rol),
                activo     = 1
        ");

        $stmt->execute([
            ':nombre'     => $u['nombre'],
            ':email'      => $u['email'],
            ':contrasena' => $hash,
            ':rol'        => $u['rol'],
        ]);

    } catch (PDOException $e) {
        $errores[] = "Error con {$u['email']}: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generador de usuarios â€“ Veterinaria Ayala</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 60px auto; padding: 20px; }
        .ok  { background: #e8f5e9; border-left: 4px solid #4caf50; padding: 12px 16px; border-radius: 6px; }
        .err { background: #fde8e8; border-left: 4px solid #f44336; padding: 12px 16px; border-radius: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px 14px; text-align: left; font-size: 0.9rem; }
        th { background: #f5f5f5; font-weight: 600; }
    </style>
</head>
<body>

<h2>ðŸ” ConfiguraciÃ³n de Usuarios de Prueba</h2>

<?php if (empty($errores)): ?>
    <div class="ok">
        âœ… <strong>Usuarios creados/actualizados correctamente.</strong><br>
        Puedes iniciar sesiÃ³n con los siguientes datos:
    </div>

    <table>
        <thead>
            <tr>
                <th>Rol</th>
                <th>Correo</th>
                <th>ContraseÃ±a</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= htmlspecialchars(ucfirst($u['rol'])) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><code><?= htmlspecialchars($u['contrasena']) ?></code></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p style="margin-top:20px; color:#d32f2f;">
        âš ï¸ <strong>Importante:</strong> Elimina o renombra este archivo
        (<code>generar_hash.php</code>) una vez que hayas verificado el acceso.
    </p>

    <p style="margin-top:16px;">
        <a href="/veterinaria_ayala/login.php"
           style="background:#1a6b3a;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;">
            â†’ Ir al Login
        </a>
    </p>

<?php else: ?>
    <div class="err">
        âŒ <strong>Ocurrieron errores:</strong>
        <ul>
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
        <p>AsegÃºrate de haber importado el archivo <code>veterinaria_ayala.sql</code> primero.</p>
    </div>
<?php endif; ?>

</body>
</html>


