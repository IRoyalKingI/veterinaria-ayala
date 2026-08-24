<?php
// ============================================================
// citas/index.php
// Agenda y GestiÃ³n de Citas
// Muestra el calendario/listado de citas programadas,
// filtros por estado y buscador. Permite actualizar estados.
// ============================================================

$tituloPagina = 'Agenda de Citas';
$iconoPagina  = 'ðŸ“…';

require_once __DIR__ . '/../includes/header.php';
verificarSesion(); // Cualquier rol tiene acceso (admin, veterinario, recepcionista)

$pdo = obtenerConexion();
$usuario = obtenerUsuarioActual();

// â”€â”€ Procesar Cambios de Estado RÃ¡pidos (si se solicita) â”€â”€
if (isset($_GET['cambiar_estado']) && isset($_GET['cita_id'])) {
    $nuevoEstado = trim($_GET['cambiar_estado']);
    $citaId = (int)$_GET['cita_id'];

    if (in_array($nuevoEstado, ['pendiente', 'confirmada', 'realizada', 'cancelada'], true)) {
        try {
            $stmtUpdate = $pdo->prepare("UPDATE citas SET estado = :estado WHERE id = :id");
            $stmtUpdate->execute([':estado' => $nuevoEstado, ':id' => $citaId]);

            // Redirige limpio con mensaje flash
            header("Location: /veterinaria_ayala/citas/index.php?msg=estado_actualizado");
            exit;
        } catch (PDOException $e) {
            $errores[] = 'Error al actualizar el estado de la cita: ' . $e->getMessage();
        }
    }
}

// â”€â”€ Filtros y BÃºsqueda â”€â”€
$busqueda = trim($_GET['buscar'] ?? '');
$filtroEstado = trim($_GET['estado'] ?? '');
$filtroFecha = trim($_GET['fecha'] ?? '');
$termino  = "%{$busqueda}%";

$sql = "
    SELECT
        c.*,
        m.nombre AS mascota_nombre,
        m.especie AS mascota_especie,
        m.id AS mascota_id,
        CONCAT(p.nombre, ' ', p.apellidos) AS propietario_nombre,
        p.telefono AS propietario_telefono,
        u_vet.nombre AS veterinario_nombre,
        u_crea.nombre AS creador_nombre
    FROM citas c
    JOIN mascotas m ON c.mascota_id = m.id
    JOIN propietarios p ON m.propietario_id = p.id
    JOIN usuarios u_vet ON c.veterinario_id = u_vet.id
    JOIN usuarios u_crea ON c.creada_por = u_crea.id
    WHERE 1=1
";
$params = [];

if (!empty($busqueda)) {
    $sql .= " AND (m.nombre LIKE :termino OR p.nombre LIKE :termino OR p.apellidos LIKE :termino OR c.motivo LIKE :termino)";
    $params[':termino'] = $termino;
}

if (!empty($filtroEstado)) {
    $sql .= " AND c.estado = :estado";
    $params[':estado'] = $filtroEstado;
}

if (!empty($filtroFecha)) {
    $sql .= " AND DATE(c.fecha_cita) = :fecha";
    $params[':fecha'] = $filtroFecha;
}

$sql .= " ORDER BY c.fecha_cita ASC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$citas = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<div class="pagina-titulo">
    <h1>ðŸ“… Agenda y GestiÃ³n de Citas</h1>
    <p>Visualiza y organiza los turnos de atenciÃ³n para los veterinarios de la clÃ­nica.</p>
</div>

<?php if ($msg === 'creada'): ?>
    <div class="alerta alerta-exito">âœ… Cita programada con Ã©xito.</div>
<?php elseif ($msg === 'actualizada'): ?>
    <div class="alerta alerta-exito">âœ… Datos de la cita actualizados.</div>
<?php elseif ($msg === 'estado_actualizado'): ?>
    <div class="alerta alerta-exito">âœ… Estado de la cita actualizado correctamente.</div>
<?php endif; ?>

<!-- Barra de acciones y filtros -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; flex-wrap:wrap; gap:12px;">
    
    <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap; flex:1; max-width:700px;">
        <!-- Buscar -->
        <input
            type="text"
            name="buscar"
            placeholder="ðŸ” Buscar por mascota, propietario o motivo..."
            value="<?= htmlspecialchars($busqueda) ?>"
            style="padding:9px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-family:inherit; font-size:0.9rem; min-width:220px;"
        >

        <!-- Filtro Estado -->
        <select name="estado" style="padding:9px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.9rem; font-family:inherit; background:white;">
            <option value="">Todos los estados</option>
            <option value="pendiente" <?= $filtroEstado === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
            <option value="confirmada" <?= $filtroEstado === 'confirmada' ? 'selected' : '' ?>>Confirmadas</option>
            <option value="realizada" <?= $filtroEstado === 'realizada' ? 'selected' : '' ?>>Realizadas</option>
            <option value="cancelada" <?= $filtroEstado === 'cancelada' ? 'selected' : '' ?>>Canceladas</option>
        </select>

        <!-- Filtro Fecha -->
        <input type="date" name="fecha" value="<?= htmlspecialchars($filtroFecha) ?>" style="padding:9px 14px; border:1.5px solid var(--color-borde); border-radius:var(--radio-borde); font-size:0.9rem; font-family:inherit;">

        <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Filtrar</button>
        <?php if ($busqueda || $filtroEstado || $filtroFecha): ?>
            <a href="/veterinaria_ayala/citas/index.php" class="btn btn-secundario">âœ• Limpiar</a>
        <?php endif; ?>
    </form>

    <a href="/veterinaria_ayala/citas/cita_form.php" class="btn btn-primario">
        âž• Programar Cita
    </a>
</div>

<!-- Listado de Citas -->
<div class="tabla-contenedor">
    <div class="tabla-cabecera">
        <h3>ðŸ“… Listado de Citas Programadas (<?= count($citas) ?>)</h3>
    </div>

    <?php if (empty($citas)): ?>
        <p style="padding:28px; text-align:center; color:var(--color-texto-suave);">
            <?= $busqueda || $filtroEstado || $filtroFecha ? "No se encontraron citas con los filtros aplicados." : "No hay citas programadas actualmente." ?>
        </p>
    <?php else: ?>
        <table class="tabla-general">
            <thead>
                <tr>
                    <th>Fecha y Hora</th>
                    <th>Paciente / Mascota</th>
                    <th>Propietario / DueÃ±o</th>
                    <th>Motivo de Cita</th>
                    <th>Veterinario Asignado</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($citas as $c): ?>
                <tr>
                    <td>
                        <strong><?= date('d/m/Y', strtotime($c['fecha_cita'])) ?></strong><br>
                        <span style="color:var(--color-primario); font-weight:600; font-size:0.85rem;">ðŸ•’ <?= date('H:i \h\r\s', strtotime($c['fecha_cita'])) ?></span>
                    </td>
                    <td>
                        <a href="/veterinaria_ayala/mascotas/mascota_detalle.php?id=<?= $c['mascota_id'] ?>" style="font-weight:600;">
                            <?= htmlspecialchars($c['mascota_nombre']) ?>
                        </a><br>
                        <small style="color:var(--color-texto-suave);"><?= htmlspecialchars($c['mascota_especie']) ?></small>
                    </td>
                    <td>
                        <?= htmlspecialchars($c['propietario_nombre']) ?><br>
                        <small style="color:var(--color-texto-suave);">ðŸ“ž <?= htmlspecialchars($c['propietario_telefono']) ?></small>
                    </td>
                    <td style="max-width:180px;">
                        <?= htmlspecialchars($c['motivo']) ?>
                        <?php if ($c['observaciones']): ?>
                            <br><small style="color:var(--color-texto-suave); font-style:italic;" title="<?= htmlspecialchars($c['observaciones']) ?>">Obs: <?= htmlspecialchars(mb_strimwidth($c['observaciones'], 0, 40, '...')) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>Dr. <?= htmlspecialchars($c['veterinario_nombre']) ?></td>
                    <td>
                        <?php
                        $badgeClase = match($c['estado']) {
                            'pendiente'  => 'badge-amarillo',
                            'confirmada' => 'badge-azul',
                            'realizada'  => 'badge-verde',
                            'cancelada'  => 'badge-rojo',
                            default      => 'badge-gris',
                        };
                        ?>
                        <span class="badge <?= $badgeClase ?>">
                            <?= ucfirst($c['estado']) ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:4px; flex-wrap:wrap;">
                            <!-- Acciones rÃ¡pidas de estado para recepcionista/admin/veterinario -->
                            <?php if ($c['estado'] === 'pendiente'): ?>
                                <a href="?cambiar_estado=confirmada&cita_id=<?= $c['id'] ?>" class="btn btn-secundario btn-sm" style="font-size:0.75rem; padding:4px 8px;" title="Confirmar Cita">âœ”ï¸ Confirmar</a>
                            <?php endif; ?>

                            <?php if (in_array($c['estado'], ['pendiente', 'confirmada']) && in_array($usuario['rol'], ['admin', 'veterinario'])): ?>
                                <a href="/veterinaria_ayala/consultas/consulta_form.php?mascota_id=<?= $c['mascota_id'] ?>&cita_id=<?= $c['id'] ?>" class="btn btn-primario btn-sm" style="font-size:0.75rem; padding:4px 8px;" title="Atender Consulta">ðŸ©º Atender</a>
                            <?php endif; ?>

                            <?php if (in_array($c['estado'], ['pendiente', 'confirmada'])): ?>
                                <a href="?cambiar_estado=cancelada&cita_id=<?= $c['id'] ?>" class="btn btn-peligro btn-sm" style="font-size:0.75rem; padding:4px 8px;" onclick="return confirm('Â¿Seguro que deseas cancelar esta cita?')" title="Cancelar Cita">âœ• Cancelar</a>
                            <?php endif; ?>

                            <a href="/veterinaria_ayala/citas/cita_form.php?id=<?= $c['id'] ?>" class="btn btn-secundario btn-sm" style="font-size:0.75rem; padding:4px 8px;" title="Editar Cita">âœï¸ Editar</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


