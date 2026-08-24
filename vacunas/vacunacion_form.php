<?php
// ============================================================
// vacunas/vacunacion_form.php
// Formulario para registrar la aplicaciÃ³n de una vacuna a un paciente.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarRol(['admin', 'veterinario']); // Solo admin y veterinarios pueden vacunar

$pdo = obtenerConexion();
$usuario = obtenerUsuarioActual();

$mascotaId = isset($_GET['mascota_id']) ? (int)$_GET['mascota_id'] : 0;

// Valores iniciales
$datos = [
    'mascota_id'      => $mascotaId,
    'vacuna_id'       => '',
    'veterinario_id'  => $usuario['rol'] === 'veterinario' ? $usuario['id'] : '',
    'fecha_aplicacion'=> date('Y-m-d'),
    'proxima_dosis'   => '',
    'lote'            => '',
    'observaciones'   => ''
];

$errores = [];

// Obtener lista de mascotas
$mascotas = $pdo->query("
    SELECT m.id, m.nombre, m.especie, CONCAT(p.nombre, ' ', p.apellidos) AS propietario
    FROM mascotas m
    JOIN propietarios p ON m.propietario_id = p.id
    WHERE m.activo = 1
    ORDER BY m.nombre ASC
")->fetchAll();

// Obtener catÃ¡logo de vacunas activas
$vacunas = $pdo->query("
    SELECT id, nombre, especie FROM vacunas
    WHERE activo = 1
    ORDER BY especie ASC, nombre ASC
")->fetchAll();

// Obtener veterinarios activos
$veterinarios = $pdo->query("
    SELECT id, nombre FROM usuarios
    WHERE rol = 'veterinario' AND activo = 1
    ORDER BY nombre ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['mascota_id']       = (int)($_POST['mascota_id'] ?? 0);
    $datos['vacuna_id']        = (int)($_POST['vacuna_id'] ?? 0);
    $datos['veterinario_id']   = (int)($_POST['veterinario_id'] ?? 0);
    $datos['fecha_aplicacion'] = trim($_POST['fecha_aplicacion'] ?? '');
    $datos['proxima_dosis']    = trim($_POST['proxima_dosis'] ?? '');
    $datos['lote']             = trim($_POST['lote'] ?? '');
    $datos['observaciones']    = trim($_POST['observaciones'] ?? '');

    // Validaciones
    if ($datos['mascota_id'] <= 0) {
        $errores[] = 'Debe seleccionar un paciente / mascota.';
    }
    if ($datos['vacuna_id'] <= 0) {
        $errores[] = 'Debe seleccionar la vacuna aplicada.';
    }
    if ($datos['veterinario_id'] <= 0) {
        $errores[] = 'Debe seleccionar el veterinario que aplica el biolÃ³gico.';
    }
    if (empty($datos['fecha_aplicacion'])) {
        $errores[] = 'La fecha de aplicaciÃ³n es obligatoria.';
    }
    if (!empty($datos['proxima_dosis']) && $datos['proxima_dosis'] < $datos['fecha_aplicacion']) {
        $errores[] = 'La fecha de la prÃ³xima dosis no puede ser anterior a la fecha de aplicaciÃ³n.';
    }

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO vacunaciones (
                    mascota_id, vacuna_id, veterinario_id,
                    fecha_aplicacion, proxima_dosis, lote, observaciones
                ) VALUES (
                    :mascota_id, :vacuna_id, :veterinario_id,
                    :fecha_aplicacion, :proxima_dosis, :lote, :observaciones
                )
            ");
            $stmt->execute([
                ':mascota_id'      => $datos['mascota_id'],
                ':vacuna_id'       => $datos['vacuna_id'],
                ':veterinario_id'  => $datos['veterinario_id'],
                ':fecha_aplicacion'=> $datos['fecha_aplicacion'],
                ':proxima_dosis'   => $datos['proxima_dosis'] ?: null,
                ':lote'            => $datos['lote'] ?: null,
                ':observaciones'   => $datos['observaciones'] ?: null
            ]);

            header("Location: /veterinaria_ayala/vacunas/index.php?tab=aplicaciones&msg=aplicacion_creada");
            exit;
        } catch (PDOException $e) {
            $errores[] = 'Error al registrar la vacunaciÃ³n: ' . $e->getMessage();
        }
    }
}

$tituloPagina = 'Registrar VacunaciÃ³n';
$iconoPagina  = 'ðŸ’‰';

include __DIR__ . '/../includes/header.php';
?>

<div class="pagina-titulo">
    <h1>ðŸ’‰ Registrar AplicaciÃ³n de Vacuna</h1>
    <p>Registra la dosis y planifica la fecha del prÃ³ximo refuerzo.</p>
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

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <!-- Vacuna -->
            <div class="form-grupo">
                <label for="vacuna_id">Vacuna a aplicar <span style="color:var(--color-error)">*</span></label>
                <select id="vacuna_id" name="vacuna_id" required
                        style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                    <option value="">â€” Selecciona biolÃ³gico â€”</option>
                    <?php foreach ($vacunas as $v): ?>
                        <option value="<?= $v['id'] ?>" <?= (int)$datos['vacuna_id'] === (int)$v['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($v['nombre']) ?> (Aplica: <?= $v['especie'] ? htmlspecialchars($v['especie']) : 'Cualquiera' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Veterinario -->
            <div class="form-grupo">
                <label for="veterinario_id">Aplicado por <span style="color:var(--color-error)">*</span></label>
                <select id="veterinario_id" name="veterinario_id" required
                        style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                    <option value="">â€” Selecciona veterinario â€”</option>
                    <?php foreach ($veterinarios as $vet): ?>
                        <option value="<?= $vet['id'] ?>" <?= (int)$datos['veterinario_id'] === (int)$vet['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($vet['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">
            <!-- Fecha aplicaciÃ³n -->
            <div class="form-grupo">
                <label for="fecha_aplicacion">Fecha AplicaciÃ³n <span style="color:var(--color-error)">*</span></label>
                <input type="date" id="fecha_aplicacion" name="fecha_aplicacion" value="<?= htmlspecialchars($datos['fecha_aplicacion']) ?>" required>
            </div>

            <!-- PrÃ³xima dosis -->
            <div class="form-grupo">
                <label for="proxima_dosis">Siguiente dosis <span style="color:var(--color-texto-suave); font-weight:400;">(Refuerzo)</span></label>
                <input type="date" id="proxima_dosis" name="proxima_dosis" value="<?= htmlspecialchars($datos['proxima_dosis']) ?>">
            </div>

            <!-- Lote -->
            <div class="form-grupo">
                <label for="lote">Lote No.</label>
                <input type="text" id="lote" name="lote" value="<?= htmlspecialchars($datos['lote']) ?>" placeholder="Ej: L-4812">
            </div>
        </div>

        <!-- Observaciones -->
        <div class="form-grupo">
            <label for="observaciones">Observaciones / Notas adicionales</label>
            <textarea id="observaciones" name="observaciones" rows="2" placeholder="ReacciÃ³n alÃ©rgica conocida, marca comercial, etc."
                      style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"><?= htmlspecialchars($datos['observaciones']) ?></textarea>
        </div>

        <!-- Botones -->
        <div style="display:flex; gap:12px; margin-top:8px;">
            <button type="submit" class="btn btn-primario" style="width:auto; padding:10px 25px;">ðŸ’¾ Guardar Registro</button>
            <a href="/veterinaria_ayala/vacunas/index.php" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


