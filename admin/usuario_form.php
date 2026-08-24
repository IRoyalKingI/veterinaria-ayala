<?php
// ============================================================
// admin/usuario_form.php
// Formulario para Crear o Editar un Usuario del Sistema
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarRol(['admin']); // Solo el administrador accede a este formulario

$pdo = obtenerConexion();

$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;
$editando = $id !== null;

// Valores iniciales
$datos = [
    'nombre' => '',
    'email'  => '',
    'rol'    => 'recepcionista',
    'activo' => 1
];

$errores = [];

if ($editando) {
    $stmt = $pdo->prepare("SELECT id, nombre, email, rol, activo FROM usuarios WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $registro = $stmt->fetch();

    if (!$registro) {
        header("Location: /veterinaria_ayala/admin/usuarios.php");
        exit;
    }
    $datos = $registro;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['nombre'] = trim($_POST['nombre'] ?? '');
    $datos['email']  = trim($_POST['email'] ?? '');
    $datos['rol']    = trim($_POST['rol'] ?? 'recepcionista');
    $datos['activo'] = isset($_POST['activo']) ? 1 : 0;
    $contrasena      = trim($_POST['contrasena'] ?? '');

    // Validaciones
    if (empty($datos['nombre'])) {
        $errores[] = 'El nombre es obligatorio.';
    }
    if (empty($datos['email'])) {
        $errores[] = 'El correo electrÃ³nico es obligatorio.';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo electrÃ³nico no es vÃ¡lido.';
    }

    // Verificar si el correo ya estÃ¡ registrado por otro usuario
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email AND id != :id");
    $stmtCheck->execute([':email' => $datos['email'], ':id' => $id ?: 0]);
    if ($stmtCheck->fetchColumn() > 0) {
        $errores[] = 'El correo electrÃ³nico ya estÃ¡ registrado por otro usuario.';
    }

    // ValidaciÃ³n de contraseÃ±a
    if (!$editando && empty($contrasena)) {
        $errores[] = 'La contraseÃ±a es obligatoria para nuevos usuarios.';
    }

    if (empty($errores)) {
        try {
            if ($editando) {
                // Si proporcionÃ³ contraseÃ±a, la actualizamos
                if (!empty($contrasena)) {
                    $hash = password_hash($contrasena, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("
                        UPDATE usuarios
                        SET nombre = :nombre, email = :email, contrasena = :contrasena, rol = :rol, activo = :activo
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':nombre'     => $datos['nombre'],
                        ':email'      => $datos['email'],
                        ':contrasena' => $hash,
                        ':rol'        => $datos['rol'],
                        ':activo'     => $datos['activo'],
                        ':id'          => $id
                    ]);
                } else {
                    // Si no proporcionÃ³ contraseÃ±a, la conservamos
                    $stmt = $pdo->prepare("
                        UPDATE usuarios
                        SET nombre = :nombre, email = :email, rol = :rol, activo = :activo
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':nombre' => $datos['nombre'],
                        ':email'  => $datos['email'],
                        ':rol'    => $datos['rol'],
                        ':activo' => $datos['activo'],
                        ':id'     => $id
                    ]);
                }
                header("Location: /veterinaria_ayala/admin/usuarios.php?msg=actualizado");
                exit;
            } else {
                // Crear nuevo usuario
                $hash = password_hash($contrasena, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios (nombre, email, contrasena, rol, activo)
                    VALUES (:nombre, :email, :contrasena, :rol, :activo)
                ");
                $stmt->execute([
                    ':nombre'     => $datos['nombre'],
                    ':email'      => $datos['email'],
                    ':contrasena' => $hash,
                    ':rol'        => $datos['rol'],
                    ':activo'     => $datos['activo']
                ]);
                header("Location: /veterinaria_ayala/admin/usuarios.php?msg=creado");
                exit;
            }
        } catch (PDOException $e) {
            $errores[] = 'Error en base de datos: ' . $e->getMessage();
        }
    }
}

$tituloPagina = $editando ? 'Editar Usuario' : 'Nuevo Usuario';
$iconoPagina  = 'âš™ï¸';

include __DIR__ . '/../includes/header.php';
?>

<div class="pagina-titulo">
    <h1><?= $editando ? 'âœï¸ Editar Usuario' : 'âš™ï¸ Registrar Nuevo Usuario' ?></h1>
    <p>Define las credenciales y el nivel de acceso (rol) para el personal de la clÃ­nica.</p>
</div>

<?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        âš ï¸ <strong>Corrige los siguientes errores:</strong>
        <ul style="margin:6px 0 0 18px;">
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:32px; max-width:600px;">
    <form method="POST">

        <!-- Nombre Completo -->
        <div class="form-grupo">
            <label for="nombre">Nombre Completo <span style="color:var(--color-error)">*</span></label>
            <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($datos['nombre']) ?>" placeholder="Ej: Dr. Fernando Ayala" required>
        </div>

        <!-- Correo ElectrÃ³nico -->
        <div class="form-grupo">
            <label for="email">Correo ElectrÃ³nico <span style="color:var(--color-error)">*</span></label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($datos['email']) ?>" placeholder="usuario@veterinariaayala.com" required>
        </div>

        <!-- ContraseÃ±a -->
        <div class="form-grupo">
            <label for="contrasena">
                ContraseÃ±a
                <?php if ($editando): ?>
                    <span style="color:var(--color-texto-suave); font-weight:400;">(Dejar en blanco para no cambiarla)</span>
                <?php else: ?>
                    <span style="color:var(--color-error)">*</span>
                <?php endif; ?>
            </label>
            <input type="password" id="contrasena" name="contrasena" placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢" <?= !$editando ? 'required' : '' ?>>
        </div>

        <!-- Rol -->
        <div class="form-grupo">
            <label for="rol">Rol de Acceso <span style="color:var(--color-error)">*</span></label>
            <select id="rol" name="rol" required style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                <option value="recepcionista" <?= $datos['rol'] === 'recepcionista' ? 'selected' : '' ?>>Recepcionista</option>
                <option value="veterinario" <?= $datos['rol'] === 'veterinario' ? 'selected' : '' ?>>Veterinario</option>
                <option value="admin" <?= $datos['rol'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
            </select>
        </div>

        <!-- Cuenta Activa -->
        <div style="margin-bottom:24px; display:flex; align-items:center; gap:10px;">
            <input type="checkbox" id="activo" name="activo" value="1" <?= $datos['activo'] ? 'checked' : '' ?> style="width:18px; height:18px; cursor:pointer;">
            <label for="activo" style="margin:0; cursor:pointer;">
                Cuenta activa y autorizada para ingresar al sistema.
            </label>
        </div>

        <!-- Botones -->
        <div style="display:flex; gap:12px;">
            <button type="submit" class="btn btn-primario" style="width:auto; padding:10px 25px;">ðŸ’¾ Guardar Usuario</button>
            <a href="/veterinaria_ayala/admin/usuarios.php" class="btn btn-secundario">Cancelar</a>
        </div>

    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


