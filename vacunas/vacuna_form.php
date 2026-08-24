<?php
// ============================================================
// vacunas/vacuna_form.php
// Formulario para Crear o Editar una Vacuna en el CatÃ¡logo.
// Solo accesible para usuarios Administradores.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarRol(['admin']); // Solo el administrador edita el catÃ¡logo

$pdo = obtenerConexion();

$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;
$editando = $id !== null;

// Valores iniciales
$datos = [
    'nombre'      => '',
    'descripcion' => '',
    'especie'     => '',
    'activo'      => 1
];

$errores = [];

if ($editando) {
    $stmt = $pdo->prepare("SELECT * FROM vacunas WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $registro = $stmt->fetch();

    if (!$registro) {
        header("Location: /veterinaria_ayala/vacunas/index.php?tab=catalogo");
        exit;
    }
    $datos = $registro;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['nombre']      = trim($_POST['nombre'] ?? '');
    $datos['descripcion'] = trim($_POST['descripcion'] ?? '');
    $datos['especie']     = trim($_POST['especie'] ?? '');
    $datos['activo']      = isset($_POST['activo']) ? 1 : 0;

    // Validaciones
    if (empty($datos['nombre'])) {
        $errores[] = 'El nombre de la vacuna es obligatorio.';
    }

    if (empty($errores)) {
        if ($editando) {
            $stmt = $pdo->prepare("
                UPDATE vacunas
                SET nombre = :nombre, descripcion = :descripcion,
                    especie = :especie, activo = :activo
                WHERE id = :id
            ");
            $stmt->execute([
                ':nombre'      => $datos['nombre'],
                ':descripcion' => $datos['descripcion'] ?: null,
                ':especie'     => $datos['especie'] ?: null,
                ':activo'      => $datos['activo'],
                ':id'          => $id
            ]);
            header("Location: /veterinaria_ayala/vacunas/index.php?tab=catalogo&msg=vacuna_actualizada");
            exit;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO vacunas (nombre, descripcion, especie, activo)
                VALUES (:nombre, :descripcion, :especie, :activo)
            ");
            $stmt->execute([
                ':nombre'      => $datos['nombre'],
                ':descripcion' => $datos['descripcion'] ?: null,
                ':especie'     => $datos['especie'] ?: null,
                ':activo'      => $datos['activo']
            ]);
            header("Location: /veterinaria_ayala/vacunas/index.php?tab=catalogo&msg=vacuna_creada");
            exit;
        }
    }
}

$tituloPagina = $editando ? 'Editar Vacuna' : 'Nueva Vacuna';
$iconoPagina  = 'ðŸ’‰';

include __DIR__ . '/../includes/header.php';
?>

<div class="pagina-titulo">
    <h1><?= $editando ? 'âœï¸ Editar Vacuna' : 'ðŸ’‰ Registrar Nueva Vacuna' ?></h1>
    <p>AÃ±ade o actualiza la informaciÃ³n del biolÃ³gico en el catÃ¡logo general.</p>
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
        <!-- Nombre de la vacuna -->
        <div class="form-grupo">
            <label for="nombre">Nombre de la vacuna <span style="color:var(--color-error)">*</span></label>
            <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($datos['nombre']) ?>" placeholder="Ej: Rabia, Triple Felina, Parvovirus" required>
        </div>

        <!-- Especie sugerida -->
        <div class="form-grupo">
            <label for="especie">Especie especÃ­fica <span style="color:var(--color-texto-suave); font-weight:400;">(Opcional, dejar vacÃ­o si aplica a varias)</span></label>
            <select id="especie" name="especie" style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                <option value="" <?= $datos['especie'] === '' ? 'selected' : '' ?>>Cualquiera / Todas</option>
                <option value="Perro" <?= $datos['especie'] === 'Perro' ? 'selected' : '' ?>>Perros</option>
                <option value="Gato" <?= $datos['especie'] === 'Gato' ? 'selected' : '' ?>>Gatos</option>
                <option value="Ave" <?= $datos['especie'] === 'Ave' ? 'selected' : '' ?>>Aves</option>
                <option value="Conejo" <?= $datos['especie'] === 'Conejo' ? 'selected' : '' ?>>Conejos</option>
            </select>
        </div>

        <!-- DescripciÃ³n -->
        <div class="form-grupo">
            <label for="descripcion">DescripciÃ³n / Notas de aplicaciÃ³n</label>
            <textarea id="descripcion" name="descripcion" rows="3" placeholder="Ej: Previene la rabia. AplicaciÃ³n anual recomendada a partir de los 3 meses."
                      style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"><?= htmlspecialchars($datos['descripcion'] ?? '') ?></textarea>
        </div>

        <!-- Activa / Disponible -->
        <div style="margin-bottom:20px; display:flex; align-items:center; gap:10px;">
            <input type="checkbox" id="activo" name="activo" value="1" <?= $datos['activo'] ? 'checked' : '' ?> style="width:18px; height:18px; cursor:pointer;">
            <label for="activo" style="margin:0; cursor:pointer;">
                BiolÃ³gico activo y **disponible** para aplicaciÃ³n.
            </label>
        </div>

        <!-- Botones -->
        <div style="display:flex; gap:12px;">
            <button type="submit" class="btn btn-primario" style="width:auto; padding:10px 25px;">ðŸ’¾ Guardar vacuna</button>
            <a href="/veterinaria_ayala/vacunas/index.php?tab=catalogo" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


