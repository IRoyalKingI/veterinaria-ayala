<?php
// ============================================================
// mascotas/propietario_form.php
// Formulario para CREAR o EDITAR un propietario
//
// Si recibe ?id=N en la URL â†’ modo ediciÃ³n
// Si no recibe id            â†’ modo creaciÃ³n
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarSesion();

$pdo = obtenerConexion();

// Determina si es creaciÃ³n o ediciÃ³n
$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;
$editando = $id !== null;

// Valores iniciales del formulario
$datos = [
    'nombre'    => '',
    'apellidos' => '',
    'telefono'  => '',
    'email'     => '',
    'direccion' => '',
];

$errores = [];
$exito   = false;

// â”€â”€ Modo ediciÃ³n: carga los datos actuales â”€â”€
if ($editando) {
    $stmt = $pdo->prepare("SELECT * FROM propietarios WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $registro = $stmt->fetch();

    if (!$registro) {
        header("Location: /veterinaria_ayala/mascotas/propietarios.php");
        exit;
    }
    $datos = $registro;
}

// â”€â”€ Procesa el formulario al enviarlo â”€â”€
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recopila y limpia los datos del formulario
    $datos['nombre']    = trim($_POST['nombre']    ?? '');
    $datos['apellidos'] = trim($_POST['apellidos'] ?? '');
    $datos['telefono']  = trim($_POST['telefono']  ?? '');
    $datos['email']     = trim($_POST['email']     ?? '');
    $datos['direccion'] = trim($_POST['direccion'] ?? '');

    // Validaciones bÃ¡sicas
    if (empty($datos['nombre']))    $errores[] = 'El nombre es obligatorio.';
    if (empty($datos['apellidos'])) $errores[] = 'Los apellidos son obligatorios.';
    if (empty($datos['telefono']))  $errores[] = 'El telÃ©fono es obligatorio.';
    if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El formato del correo electrÃ³nico no es vÃ¡lido.';
    }

    if (empty($errores)) {
        if ($editando) {
            // Actualizar propietario existente
            $stmt = $pdo->prepare("
                UPDATE propietarios
                SET nombre = :nombre, apellidos = :apellidos,
                    telefono = :telefono, email = :email, direccion = :direccion
                WHERE id = :id
            ");
            $stmt->execute([
                ':nombre'    => $datos['nombre'],
                ':apellidos' => $datos['apellidos'],
                ':telefono'  => $datos['telefono'],
                ':email'     => $datos['email'] ?: null,
                ':direccion' => $datos['direccion'] ?: null,
                ':id'        => $id,
            ]);
            header("Location: /veterinaria_ayala/mascotas/propietarios.php?msg=actualizado");
            exit;
        } else {
            // Insertar nuevo propietario
            $stmt = $pdo->prepare("
                INSERT INTO propietarios (nombre, apellidos, telefono, email, direccion)
                VALUES (:nombre, :apellidos, :telefono, :email, :direccion)
            ");
            $stmt->execute([
                ':nombre'    => $datos['nombre'],
                ':apellidos' => $datos['apellidos'],
                ':telefono'  => $datos['telefono'],
                ':email'     => $datos['email'] ?: null,
                ':direccion' => $datos['direccion'] ?: null,
            ]);
            header("Location: /veterinaria_ayala/mascotas/propietarios.php?msg=creado");
            exit;
        }
    }
}

$tituloPagina = $editando ? 'Editar propietario' : 'Nuevo propietario';
$iconoPagina  = 'ðŸ‘¤';

include __DIR__ . '/../includes/header.php';
?>

<div class="pagina-titulo">
    <h1><?= $editando ? 'Editar propietario' : 'Registrar nuevo propietario' ?></h1>
    <p><?= $editando ? 'Actualiza los datos del propietario.' : 'Completa el formulario para registrar un nuevo dueÃ±o de mascota.' ?></p>
</div>

<!-- Errores de validaciÃ³n -->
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

<!-- Tarjeta del formulario -->
<div style="background:var(--color-blanco); border-radius:var(--radio-borde);
            box-shadow:var(--sombra); padding:32px; max-width:640px;">

    <form method="POST">

        <!-- Nombre y Apellidos -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-grupo">
                <label for="nombre">Nombre <span style="color:var(--color-error)">*</span></label>
                <input type="text" id="nombre" name="nombre"
                       value="<?= htmlspecialchars($datos['nombre']) ?>"
                       placeholder="Ej: MarÃ­a" required>
            </div>
            <div class="form-grupo">
                <label for="apellidos">Apellidos <span style="color:var(--color-error)">*</span></label>
                <input type="text" id="apellidos" name="apellidos"
                       value="<?= htmlspecialchars($datos['apellidos']) ?>"
                       placeholder="Ej: GarcÃ­a LÃ³pez" required>
            </div>
        </div>

        <!-- TelÃ©fono y Email -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-grupo">
                <label for="telefono">TelÃ©fono <span style="color:var(--color-error)">*</span></label>
                <input type="text" id="telefono" name="telefono"
                       value="<?= htmlspecialchars($datos['telefono']) ?>"
                       placeholder="Ej: 9831234567" required>
            </div>
            <div class="form-grupo">
                <label for="email">Correo electrÃ³nico <span style="color:var(--color-texto-suave); font-weight:400;">(opcional)</span></label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($datos['email'] ?? '') ?>"
                       placeholder="correo@ejemplo.com">
            </div>
        </div>

        <!-- DirecciÃ³n -->
        <div class="form-grupo">
            <label for="direccion">DirecciÃ³n <span style="color:var(--color-texto-suave); font-weight:400;">(opcional)</span></label>
            <textarea id="direccion" name="direccion" rows="2"
                      placeholder="Calle, colonia, municipio..."
                      style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde);
                             border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem;
                             resize:vertical;"><?= htmlspecialchars($datos['direccion'] ?? '') ?></textarea>
        </div>

        <!-- Botones -->
        <div style="display:flex; gap:12px; margin-top:8px;">
            <button type="submit" class="btn btn-primario" style="width:auto; padding:10px 28px;">
                <?= $editando ? 'ðŸ’¾ Guardar cambios' : 'âž• Registrar propietario' ?>
            </button>
            <a href="/veterinaria_ayala/mascotas/propietarios.php" class="btn btn-secundario">
                â† Cancelar
            </a>
        </div>

    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


