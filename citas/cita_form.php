<?php
// ============================================================
// citas/cita_form.php
// Formulario para Programar (Crear) o Reprogramar (Editar) una Cita
// Permite ingresar la fecha y la hora separadamente para mejor UX.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarSesion(); // Abierto a admin, veterinario y recepcionista

$pdo = obtenerConexion();
$usuario = obtenerUsuarioActual();

$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;
$editando = $id !== null;
$mascotaId = isset($_GET['mascota_id']) ? (int)$_GET['mascota_id'] : 0;

// Valores iniciales
$datos = [
    'mascota_id'     => $mascotaId,
    'veterinario_id' => '',
    'fecha'          => date('Y-m-d'),
    'hora'           => '09:00',
    'motivo'         => '',
    'estado'         => 'pendiente',
    'observaciones'  => '',
];

$errores = [];

if ($editando) {
    $stmt = $pdo->prepare("SELECT * FROM citas WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $registro = $stmt->fetch();

    if (!$registro) {
        header("Location: /veterinaria_ayala/citas/index.php");
        exit;
    }
    // Desglosar la fecha_cita en fecha y hora
    $fechaHora = new DateTime($registro['fecha_cita']);
    $datos = [
        'mascota_id'     => $registro['mascota_id'],
        'veterinario_id' => $registro['veterinario_id'],
        'fecha'          => $fechaHora->format('Y-m-d'),
        'hora'           => $fechaHora->format('H:i'),
        'motivo'         => $registro['motivo'],
        'estado'         => $registro['estado'],
        'observaciones'  => $registro['observaciones'] ?? '',
    ];
}

// Obtener mascotas activas
$mascotas = $pdo->query("
    SELECT m.id, m.nombre, m.especie, CONCAT(p.nombre, ' ', p.apellidos) AS propietario
    FROM mascotas m
    JOIN propietarios p ON m.propietario_id = p.id
    WHERE m.activo = 1
    ORDER BY m.nombre ASC
")->fetchAll();

// Obtener veterinarios activos
$veterinarios = $pdo->query("
    SELECT id, nombre FROM usuarios
    WHERE rol = 'veterinario' AND activo = 1
    ORDER BY nombre ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['mascota_id']     = (int)($_POST['mascota_id'] ?? 0);
    $datos['veterinario_id'] = (int)($_POST['veterinario_id'] ?? 0);
    $datos['fecha']          = trim($_POST['fecha'] ?? '');
    $datos['hora']           = trim($_POST['hora'] ?? '');
    $datos['motivo']         = trim($_POST['motivo'] ?? '');
    $datos['estado']         = trim($_POST['estado'] ?? 'pendiente');
    $datos['observaciones']  = trim($_POST['observaciones'] ?? '');

    // Validaciones
    if ($datos['mascota_id'] <= 0) {
        $errores[] = 'Debe seleccionar una mascota.';
    }
    if ($datos['veterinario_id'] <= 0) {
        $errores[] = 'Debe seleccionar el veterinario.';
    }
    if (empty($datos['fecha'])) {
        $errores[] = 'La fecha de la cita es obligatoria.';
    }
    if (empty($datos['hora'])) {
        $errores[] = 'La hora de la cita es obligatoria.';
    }
    if (empty($datos['motivo'])) {
        $errores[] = 'El motivo de la cita es obligatorio.';
    }

    if (empty($errores)) {
        // Combinar fecha y hora
        $fechaCita = $datos['fecha'] . ' ' . $datos['hora'] . ':00';

        try {
            if ($editando) {
                $stmt = $pdo->prepare("
                    UPDATE citas SET
                        mascota_id = :mascota_id,
                        veterinario_id = :veterinario_id,
                        fecha_cita = :fecha_cita,
                        motivo = :motivo,
                        estado = :estado,
                        observaciones = :observaciones
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':mascota_id'     => $datos['mascota_id'],
                    ':veterinario_id' => $datos['veterinario_id'],
                    ':fecha_cita'     => $fechaCita,
                    ':motivo'         => $datos['motivo'],
                    ':estado'         => $datos['estado'],
                    ':observaciones'  => $datos['observaciones'] ?: null,
                    ':id'             => $id,
                ]);
                header("Location: /veterinaria_ayala/citas/index.php?msg=actualizada");
                exit;
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO citas (
                        mascota_id, veterinario_id, creada_por, fecha_cita, motivo, estado, observaciones
                    ) VALUES (
                        :mascota_id, :veterinario_id, :creada_por, :fecha_cita, :motivo, :estado, :observaciones
                    )
                ");
                $stmt->execute([
                    ':mascota_id'     => $datos['mascota_id'],
                    ':veterinario_id' => $datos['veterinario_id'],
                    ':creada_por'     => $usuario['id'],
                    ':fecha_cita'     => $fechaCita,
                    ':motivo'         => $datos['motivo'],
                    ':estado'         => $datos['estado'],
                    ':observaciones'  => $datos['observaciones'] ?: null,
                ]);
                header("Location: /veterinaria_ayala/citas/index.php?msg=creada");
                exit;
            }
        } catch (PDOException $e) {
            $errores[] = 'Error al guardar la cita: ' . $e->getMessage();
        }
    }
}

$tituloPagina = $editando ? 'Editar Cita' : 'Programar Cita';
$iconoPagina  = 'ðŸ“…';

include __DIR__ . '/../includes/header.php';
?>

<div class="pagina-titulo">
    <h1><?= $editando ? 'âœï¸ Reprogramar Cita' : 'ðŸ“… Programar Nueva Cita' ?></h1>
    <p>Asigna fecha, hora y el veterinario para la atenciÃ³n mÃ©dica.</p>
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

<div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:32px; max-width:650px;">
    <form method="POST">

        <!-- Mascota -->
        <div class="form-grupo">
            <label for="mascota_id">Paciente / Mascota <span style="color:var(--color-error)">*</span></label>
            <select id="mascota_id" name="mascota_id" required
                    style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                <option value="">â€” Selecciona un paciente â€”</option>
                <?php foreach ($mascotas as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= (int)$datos['mascota_id'] === (int)$m['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m['nombre']) ?> (<?= htmlspecialchars($m['especie']) ?> Â· DueÃ±o/a: <?= htmlspecialchars($m['propietario']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Veterinario -->
        <div class="form-grupo">
            <label for="veterinario_id">Veterinario Asignado <span style="color:var(--color-error)">*</span></label>
            <select id="veterinario_id" name="veterinario_id" required
                    style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                <option value="">â€” Selecciona veterinario â€”</option>
                <?php foreach ($veterinarios as $vet): ?>
                    <option value="<?= $vet['id'] ?>" <?= (int)$datos['veterinario_id'] === (int)$vet['id'] ? 'selected' : '' ?>>
                        Dr. <?= htmlspecialchars($vet['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Fecha y Hora -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-grupo">
                <label for="fecha">Fecha de la cita <span style="color:var(--color-error)">*</span></label>
                <input type="date" id="fecha" name="fecha" value="<?= htmlspecialchars($datos['fecha']) ?>" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-grupo">
                <label for="hora">Hora de la cita <span style="color:var(--color-error)">*</span></label>
                <!-- Usar select para horas o entrada simple -->
                <input type="time" id="hora" name="hora" value="<?= htmlspecialchars($datos['hora']) ?>" required>
            </div>
        </div>

        <!-- Motivo -->
        <div class="form-grupo">
            <label for="motivo">Motivo de la Cita <span style="color:var(--color-error)">*</span></label>
            <input type="text" id="motivo" name="motivo" value="<?= htmlspecialchars($datos['motivo']) ?>" placeholder="Ej: VacunaciÃ³n anual, Control posoperatorio, BaÃ±o y EstÃ©tica" required>
        </div>

        <!-- Estado de la Cita (Solo si estÃ¡ editando o si desea cambiar el estado inicial) -->
        <div class="form-grupo">
            <label for="estado">Estado de la Cita</label>
            <select id="estado" name="estado" style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                <option value="pendiente" <?= $datos['estado'] === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                <option value="confirmada" <?= $datos['estado'] === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
                <?php if ($editando): ?>
                    <option value="realizada" <?= $datos['estado'] === 'realizada' ? 'selected' : '' ?>>Realizada</option>
                    <option value="cancelada" <?= $datos['estado'] === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                <?php endif; ?>
            </select>
        </div>

        <!-- Observaciones -->
        <div class="form-grupo">
            <label for="observaciones">Observaciones / Indicaciones Especiales</label>
            <textarea id="observaciones" name="observaciones" rows="2" placeholder="Traer cartilla de vacunaciÃ³n, mascota en ayuno, etc."
                      style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"><?= htmlspecialchars($datos['observaciones']) ?></textarea>
        </div>

        <!-- Botones -->
        <div style="display:flex; gap:12px; margin-top:8px;">
            <button type="submit" class="btn btn-primario" style="width:auto; padding:10px 25px;">ðŸ’¾ Guardar Cita</button>
            <a href="/veterinaria_ayala/citas/index.php" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


