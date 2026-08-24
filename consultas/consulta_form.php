<?php
// ============================================================
// consultas/consulta_form.php
// Formulario para Registrar una Nueva Consulta MÃ©dica
// Incluye el registro del diagnÃ³stico (historial clÃ­nico)
// y permite aÃ±adir mÃºltiples tratamientos dinÃ¡micamente.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarRol(['admin', 'veterinario']); // Solo admin y veterinario pueden consultar

$pdo = obtenerConexion();
$usuario = obtenerUsuarioActual();

// Obtiene ID de mascota si viene de la ficha de mascota
$mascotaId = isset($_GET['mascota_id']) ? (int)$_GET['mascota_id'] : 0;

// Valores iniciales
$datos = [
    'mascota_id'          => $mascotaId,
    'veterinario_id'      => $usuario['rol'] === 'veterinario' ? $usuario['id'] : '',
    'motivo'              => '',
    'peso_kg'             => '',
    'temperatura_c'       => '',
    'frecuencia_cardiaca' => '',
    'observaciones'       => '',
    'costo'               => '0.00',
    // Historial clÃ­nico
    'diagnostico'         => '',
    'pronostico'          => 'Reservado',
    'indicaciones'        => '',
];

$errores = [];

// Obtener lista de mascotas activas con su propietario para el selector
$mascotas = $pdo->query("
    SELECT m.id, m.nombre, m.especie, m.raza, CONCAT(p.nombre, ' ', p.apellidos) AS propietario
    FROM mascotas m
    JOIN propietarios p ON m.propietario_id = p.id
    WHERE m.activo = 1
    ORDER BY m.nombre ASC
")->fetchAll();

// Obtener lista de veterinarios
$veterinarios = $pdo->query("
    SELECT id, nombre FROM usuarios
    WHERE rol = 'veterinario' AND activo = 1
    ORDER BY nombre ASC
")->fetchAll();

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['mascota_id']          = (int)($_POST['mascota_id'] ?? 0);
    $datos['veterinario_id']      = (int)($_POST['veterinario_id'] ?? 0);
    $datos['motivo']              = trim($_POST['motivo'] ?? '');
    $datos['peso_kg']             = trim($_POST['peso_kg'] ?? '');
    $datos['temperatura_c']       = trim($_POST['temperatura_c'] ?? '');
    $datos['frecuencia_cardiaca'] = trim($_POST['frecuencia_cardiaca'] ?? '');
    $datos['observaciones']       = trim($_POST['observaciones'] ?? '');
    $datos['costo']               = trim($_POST['costo'] ?? '0.00');

    $datos['diagnostico']         = trim($_POST['diagnostico'] ?? '');
    $datos['pronostico']          = trim($_POST['pronostico'] ?? '');
    $datos['indicaciones']        = trim($_POST['indicaciones'] ?? '');

    // Tratamientos enviados
    $tratamientos = $_POST['tratamientos'] ?? [];

    // Validaciones
    if ($datos['mascota_id'] <= 0) {
        $errores[] = 'Debe seleccionar una mascota.';
    }
    if ($datos['veterinario_id'] <= 0) {
        $errores[] = 'Debe seleccionar el veterinario que atiende.';
    }
    if (empty($datos['motivo'])) {
        $errores[] = 'El motivo de la consulta es obligatorio.';
    }
    if (empty($datos['diagnostico'])) {
        $errores[] = 'El diagnÃ³stico es obligatorio para el historial clÃ­nico.';
    }
    if (!empty($datos['peso_kg']) && (!is_numeric($datos['peso_kg']) || $datos['peso_kg'] <= 0)) {
        $errores[] = 'El peso debe ser un nÃºmero mayor a cero.';
    }
    if (!empty($datos['temperatura_c']) && (!is_numeric($datos['temperatura_c']) || $datos['temperatura_c'] <= 0)) {
        $errores[] = 'La temperatura debe ser un nÃºmero vÃ¡lido.';
    }
    if (!empty($datos['frecuencia_cardiaca']) && (!is_numeric($datos['frecuencia_cardiaca']) || $datos['frecuencia_cardiaca'] <= 0)) {
        $errores[] = 'La frecuencia cardÃ­aca debe ser un nÃºmero entero mayor a cero.';
    }
    if (!is_numeric($datos['costo']) || $datos['costo'] < 0) {
        $errores[] = 'El costo de la consulta debe ser un nÃºmero vÃ¡lido (mayor o igual a cero).';
    }

    // Validar tratamientos si hay alguno
    foreach ($tratamientos as $index => $t) {
        $med = trim($t['medicamento'] ?? '');
        if (!empty($med)) {
            // Si puso medicamento, validamos que tenga dosis y duraciÃ³n mÃ­nimos
            if (empty(trim($t['dosis'] ?? ''))) {
                $errores[] = "El tratamiento #" . ($index + 1) . " tiene medicamento pero le falta la dosis.";
            }
        }
    }

    // Guardar si no hay errores
    if (empty($errores)) {
        try {
            $pdo->beginTransaction(); // Iniciamos transacciÃ³n para asegurar consistencia

            // 1. Insertar la Consulta
            $stmtConsulta = $pdo->prepare("
                INSERT INTO consultas (
                    mascota_id, veterinario_id, fecha_consulta, motivo,
                    peso_kg, temperatura_c, frecuencia_cardiaca, observaciones, costo
                ) VALUES (
                    :mascota_id, :veterinario_id, NOW(), :motivo,
                    :peso_kg, :temperatura_c, :frecuencia_cardiaca, :observaciones, :costo
                )
            ");
            $stmtConsulta->execute([
                ':mascota_id'          => $datos['mascota_id'],
                ':veterinario_id'      => $datos['veterinario_id'],
                ':motivo'              => $datos['motivo'],
                ':peso_kg'             => $datos['peso_kg'] !== '' ? $datos['peso_kg'] : null,
                ':temperatura_c'       => $datos['temperatura_c'] !== '' ? $datos['temperatura_c'] : null,
                ':frecuencia_cardiaca' => $datos['frecuencia_cardiaca'] !== '' ? (int)$datos['frecuencia_cardiaca'] : null,
                ':observaciones'       => $datos['observaciones'] !== '' ? $datos['observaciones'] : null,
                ':costo'               => $datos['costo'],
            ]);

            $consultaId = $pdo->lastInsertId();

            // Actualizar tambiÃ©n el peso en la ficha de la mascota (para tener el peso mÃ¡s reciente)
            if ($datos['peso_kg'] !== '') {
                $stmtMascotaPeso = $pdo->prepare("UPDATE mascotas SET peso_kg = :peso WHERE id = :id");
                $stmtMascotaPeso->execute([':peso' => $datos['peso_kg'], ':id' => $datos['mascota_id']]);
            }

            // 2. Insertar Historial ClÃ­nico
            $stmtHistorial = $pdo->prepare("
                INSERT INTO historial_clinico (
                    consulta_id, diagnostico, pronostico, indicaciones
                ) VALUES (
                    :consulta_id, :diagnostico, :pronostico, :indicaciones
                )
            ");
            $stmtHistorial->execute([
                ':consulta_id' => $consultaId,
                ':diagnostico' => $datos['diagnostico'],
                ':pronostico'  => $datos['pronostico'] ?: 'Reservado',
                ':indicaciones'=> $datos['indicaciones'] ?: null,
            ]);

            // 3. Insertar Tratamientos
            $stmtTratamiento = $pdo->prepare("
                INSERT INTO tratamientos (
                    consulta_id, medicamento, dosis, frecuencia, duracion, via, observaciones
                ) VALUES (
                    :consulta_id, :medicamento, :dosis, :frecuencia, :duracion, :via, :observaciones
                )
            ");

            foreach ($tratamientos as $t) {
                $medicamento = trim($t['medicamento'] ?? '');
                if ($medicamento !== '') {
                    $stmtTratamiento->execute([
                        ':consulta_id' => $consultaId,
                        ':medicamento' => $medicamento,
                        ':dosis'       => trim($t['dosis'] ?? '') ?: null,
                        ':frecuencia'  => trim($t['frecuencia'] ?? '') ?: null,
                        ':duracion'    => trim($t['duracion'] ?? '') ?: null,
                        ':via'         => trim($t['via'] ?? '') ?: null,
                        ':observaciones'=> trim($t['observaciones'] ?? '') ?: null,
                    ]);
                }
            }

            $pdo->commit(); // Confirmamos todos los insert de la transacciÃ³n

            header("Location: /veterinaria_ayala/mascotas/mascota_detalle.php?id=" . $datos['mascota_id'] . "&msg=consulta_creada");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack(); // Deshacemos todo si algo falla
            $errores[] = "Error al guardar en la base de datos: " . $e->getMessage();
        }
    }
}

$tituloPagina = 'Nueva Consulta MÃ©dica';
$iconoPagina  = 'ðŸ©º';

include __DIR__ . '/../includes/header.php';
?>

<div class="pagina-titulo">
    <h1>ðŸ©º Nueva Consulta MÃ©dica</h1>
    <p>Registra la revisiÃ³n de salud, diagnÃ³stico e indica recetas del paciente.</p>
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

<form method="POST" id="form-consulta">
    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; align-items:start;">

        <!-- BLOQUE IZQUIERDO: Consulta y Datos ClÃ­nicos -->
        <div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px;">
            <h3 style="font-size:0.95rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:20px;">
                ðŸ©º InformaciÃ³n General
            </h3>

            <!-- Mascota -->
            <div class="form-grupo">
                <label for="mascota_id">Paciente / Mascota <span style="color:var(--color-error)">*</span></label>
                <select id="mascota_id" name="mascota_id" required
                        style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                    <option value="">â€” Selecciona un paciente â€”</option>
                    <?php foreach ($mascotas as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= (int)$datos['mascota_id'] === (int)$m['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nombre']) ?> (<?= htmlspecialchars($m['especie']) ?> Â· Propietario: <?= htmlspecialchars($m['propietario']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Veterinario -->
            <div class="form-grupo">
                <label for="veterinario_id">Veterinario que atiende <span style="color:var(--color-error)">*</span></label>
                <select id="veterinario_id" name="veterinario_id" required
                        style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                    <option value="">â€” Selecciona un veterinario â€”</option>
                    <?php foreach ($veterinarios as $v): ?>
                        <option value="<?= $v['id'] ?>" <?= (int)$datos['veterinario_id'] === (int)$v['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($v['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Constantes FisiolÃ³gicas -->
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">
                <div class="form-grupo">
                    <label for="peso_kg">Peso (kg)</label>
                    <input type="number" id="peso_kg" name="peso_kg" value="<?= htmlspecialchars($datos['peso_kg']) ?>" placeholder="Ej: 14.2" step="0.01" min="0">
                </div>
                <div class="form-grupo">
                    <label for="temperatura_c">Temp (Â°C)</label>
                    <input type="number" id="temperatura_c" name="temperatura_c" value="<?= htmlspecialchars($datos['temperatura_c']) ?>" placeholder="Ej: 38.5" step="0.1" min="0">
                </div>
                <div class="form-grupo">
                    <label for="frecuencia_cardiaca">Frec. Card. (lpm)</label>
                    <input type="number" id="frecuencia_cardiaca" name="frecuencia_cardiaca" value="<?= htmlspecialchars($datos['frecuencia_cardiaca']) ?>" placeholder="Ej: 90" min="0">
                </div>
            </div>

            <!-- Motivo de Consulta -->
            <div class="form-grupo">
                <label for="motivo">Motivo de la consulta <span style="color:var(--color-error)">*</span></label>
                <textarea id="motivo" name="motivo" rows="2" placeholder="Ej: VÃ³mitos recurrentes y decaimiento general desde hace 24 horas." required
                          style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"><?= htmlspecialchars($datos['motivo']) ?></textarea>
            </div>

            <!-- Observaciones / SÃ­ntomas -->
            <div class="form-grupo">
                <label for="observaciones">Observaciones / ExploraciÃ³n fÃ­sica</label>
                <textarea id="observaciones" name="observaciones" rows="2" placeholder="Notas de la auscultaciÃ³n, estado de hidrataciÃ³n, etc."
                          style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"><?= htmlspecialchars($datos['observaciones']) ?></textarea>
            </div>

            <!-- Costo -->
            <div class="form-grupo" style="max-width:200px;">
                <label for="costo">Costo de Consulta ($)</label>
                <input type="number" id="costo" name="costo" value="<?= htmlspecialchars($datos['costo']) ?>" step="0.01" min="0" required>
            </div>
        </div>

        <!-- BLOQUE DERECHO: Historial clÃ­nico e indicaciones -->
        <div style="display:flex; flex-direction:column; gap:20px;">
            <div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px;">
                <h3 style="font-size:0.95rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:20px;">
                    ðŸ“ Historial ClÃ­nico & DiagnÃ³stico
                </h3>

                <!-- DiagnÃ³stico -->
                <div class="form-grupo">
                    <label for="diagnostico">DiagnÃ³stico <span style="color:var(--color-error)">*</span></label>
                    <textarea id="diagnostico" name="diagnostico" rows="3" placeholder="Ej: Gastroenteritis aguda provocada por posible ingesta de alimento descompuesto." required
                              style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"><?= htmlspecialchars($datos['diagnostico']) ?></textarea>
                </div>

                <!-- PronÃ³stico -->
                <div class="form-grupo">
                    <label for="pronostico">PronÃ³stico</label>
                    <select id="pronostico" name="pronostico"
                            style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                        <option value="Favorable" <?= $datos['pronostico'] === 'Favorable' ? 'selected' : '' ?>>Favorable</option>
                        <option value="Reservado" <?= $datos['pronostico'] === 'Reservado' ? 'selected' : '' ?>>Reservado (En observaciÃ³n)</option>
                        <option value="Desfavorable" <?= $datos['pronostico'] === 'Desfavorable' ? 'selected' : '' ?>>Desfavorable / Grave</option>
                    </select>
                </div>

                <!-- Indicaciones generales (receta no medicinal / cuidados) -->
                <div class="form-grupo">
                    <label for="indicaciones">Instrucciones de cuidado para el Propietario</label>
                    <textarea id="indicaciones" name="indicaciones" rows="2" placeholder="Ej: Ayuno por 12 horas. Posteriormente dieta blanda (arroz y pollo hervido) y abundante agua."
                              style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"><?= htmlspecialchars($datos['indicaciones']) ?></textarea>
                </div>
            </div>
        </div>

    </div>

    <!-- SECCIÃ“N TRATAMIENTO: Receta mÃ©dica (Medicamentos) -->
    <div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px; margin-top:20px;">
        <h3 style="font-size:0.95rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:15px; display:flex; justify-content:space-between; align-items:center;">
            <span>ðŸ’Š Receta MÃ©dica / Tratamientos</span>
            <button type="button" class="btn btn-secundario btn-sm" onclick="agregarTratamientoFila()">âž• AÃ±adir Fila</button>
        </h3>
        <p style="font-size:0.82rem; color:var(--color-texto-suave); margin-bottom:15px;">
            AÃ±ade los medicamentos recetados durante esta consulta. Si no prescribe medicamentos, deja las filas vacÃ­as.
        </p>

        <div style="overflow-x:auto;">
            <table class="tabla-general" id="tabla-tratamientos" style="min-width:700px;">
                <thead>
                    <tr>
                        <th style="width:25%;">Medicamento</th>
                        <th style="width:15%;">Dosis</th>
                        <th style="width:15%;">Frecuencia</th>
                        <th style="width:15%;">DuraciÃ³n</th>
                        <th style="width:15%;">VÃ­a</th>
                        <th style="width:15%;">Notas</th>
                        <th style="width:5%;"></th>
                    </tr>
                </thead>
                <tbody id="tratamientos-container">
                    <!-- Fila base -->
                    <tr class="tratamiento-fila">
                        <td><input type="text" name="tratamientos[0][medicamento]" placeholder="Medicamento" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
                        <td><input type="text" name="tratamientos[0][dosis]" placeholder="Ej: 1 tableta, 0.5ml" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
                        <td><input type="text" name="tratamientos[0][frecuencia]" placeholder="Ej: Cada 12 horas" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
                        <td><input type="text" name="tratamientos[0][duracion]" placeholder="Ej: 5 dÃ­as" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
                        <td>
                            <select name="tratamientos[0][via]" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem; background:white;">
                                <option value="Oral">Oral</option>
                                <option value="SubcutÃ¡nea">SubcutÃ¡nea</option>
                                <option value="Intramuscular">Intramuscular</option>
                                <option value="Intravenosa">Intravenosa</option>
                                <option value="TÃ³pica">TÃ³pica</option>
                                <option value="OftÃ¡lmica">OftÃ¡lmica</option>
                                <option value="Ã“tica">Ã“tica</option>
                            </select>
                        </td>
                        <td><input type="text" name="tratamientos[0][observaciones]" placeholder="Opcional" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
                        <td><button type="button" style="background:transparent; border:none; cursor:pointer; font-size:1.1rem; color:var(--color-error);" onclick="eliminarFila(this)">âœ•</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BOTONES ACCIÃ“N GENERAL -->
    <div style="margin-top:20px; display:flex; gap:12px;">
        <button type="submit" class="btn btn-primario" style="width:auto; padding:12px 35px;">ðŸ’¾ Guardar Consulta MÃ©dica</button>
        <a href="/veterinaria_ayala/consultas/index.php" class="btn btn-secundario" style="padding:12px 25px;">Cancelar</a>
    </div>
</form>

<script>
    let indexTratamiento = 1;

    function agregarTratamientoFila() {
        const container = document.getElementById('tratamientos-container');
        const nuevaFila = document.createElement('tr');
        nuevaFila.className = 'tratamiento-fila';
        nuevaFila.innerHTML = `
            <td><input type="text" name="tratamientos[${indexTratamiento}][medicamento]" placeholder="Medicamento" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
            <td><input type="text" name="tratamientos[${indexTratamiento}][dosis]" placeholder="Ej: 1 tableta, 0.5ml" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
            <td><input type="text" name="tratamientos[${indexTratamiento}][frecuencia]" placeholder="Ej: Cada 12 horas" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
            <td><input type="text" name="tratamientos[${indexTratamiento}][duracion]" placeholder="Ej: 5 dÃ­as" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
            <td>
                <select name="tratamientos[${indexTratamiento}][via]" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem; background:white;">
                    <option value="Oral">Oral</option>
                    <option value="SubcutÃ¡nea">SubcutÃ¡nea</option>
                    <option value="Intramuscular">Intramuscular</option>
                    <option value="Intravenosa">Intravenosa</option>
                    <option value="TÃ³pica">TÃ³pica</option>
                    <option value="OftÃ¡lmica">OftÃ¡lmica</option>
                    <option value="Ã“tica">Ã“tica</option>
                </select>
            </td>
            <td><input type="text" name="tratamientos[${indexTratamiento}][observaciones]" placeholder="Opcional" style="padding:6px 10px; border:1px solid var(--color-borde); border-radius:4px; width:100%; font-size:0.875rem;"></td>
            <td><button type="button" style="background:transparent; border:none; cursor:pointer; font-size:1.1rem; color:var(--color-error);" onclick="eliminarFila(this)">âœ•</button></td>
        `;
        container.appendChild(nuevaFila);
        indexTratamiento++;
    }

    function eliminarFila(btn) {
        const filas = document.querySelectorAll('.tratamiento-fila');
        if (filas.length > 1) {
            btn.closest('tr').remove();
        } else {
            // Si es la Ãºnica, vaciamos los inputs
            const inputs = btn.closest('tr').querySelectorAll('input');
            inputs.forEach(i => i.value = '');
        }
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>


