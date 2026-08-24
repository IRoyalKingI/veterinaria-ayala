<?php
// ============================================================
// consultas/index.php
// Lista todas las consultas registradas con filtros
// ============================================================

$tituloPagina = 'Consultas';
$iconoPagina  = 'ðŸ©º';

require_once __DIR__ . '/../includes/header.php';
verificarRol(['admin', 'veterinario']);

$pdo = obtenerConexion();

// â”€â”€ Filtros â”€â”€
$busqueda   = trim($_GET['buscar']       ?? '');
$filtroVet  = (int)($_GET['veterinario'] ?? 0);
$filtroFecha= trim($_GET['fecha']        ?? '');
$termino    = "%{$busqueda}%";

// ConstrucciÃ³n dinÃ¡mica de la consulta SQL
$sql = "
    SELECT
        c.id,
        c.fecha_consulta,
        c.motivo,
        c.peso_kg,
        c.temperatura_c,
        c.costo,
        m.nombre   AS mascota_nombre,
        m.especie  AS mascota_especie,
        m.id       AS mascota_id,
        CONCAT(p.nombre,' ',p.apellidos) AS propietario_nombre,
        u.nombre   AS veterinario_nombre
    FROM consultas c
    JOIN mascotas     m ON c.mascota_id     = m.id
    JOIN propietarios p ON m.propietario_id = p.id
    JOIN usuarios     u ON c.veterinario_id = u.id
    WHERE 1=1
";
$params = [];

if (!empty($busqueda)) {
    $sql .= " AND (m.nombre LIKE :termino OR p.nombre LIKE :termino
                  OR p.apellidos LIKE :termino OR c.motivo LIKE :termino)";
    $params[':termino'] = $termino;
}
if ($filtroVet > 0) {
    $sql .= " AND c.veterinario_id = :vet";
    $params[':vet'] = $filtroVet;
}
if (!empty($filtroFecha)) {
    $sql .= " AND DATE(c.fecha_consulta) = :fecha";
    $params[':fecha'] = $filtroFecha;
}

$sql .= " ORDER BY c.fecha_consulta DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$consultas = $stmt->fetchAll();

// Lista de veterinarios para el filtro
$veterinarios = $pdo->query("
    SELECT id, nombre FROM usuarios
    WHERE rol = 'veterinario' AND activo = 1
    ORDER BY nombre
")->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<div class="pagina-titulo">
    <h1>Consultas mÃ©dicas</h1>
    <p>Registro completo de visitas y atenciones</p>
</div>

<?php if ($msg === 'creado'): ?>
    <div class="alerta alerta-exito">âœ… Consulta registrada correctamente.</div>
<?php elseif ($msg === 'actualizado'): ?>
    <div class="alerta alerta-exito">âœ… Consulta actualizada correctamente.</div>
<?php endif; ?>

<!-- Barra de filtros -->
<div style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px;
            justify-content:space-between; align-items:center;">

    <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap;">
        <input type="text" name="buscar"
               placeholder="ðŸ” Mascota, propietario o motivo..."
               value="<?= htmlspecialchars($busqueda) ?>"
               style="padding:9px 14px; border:1.5px solid var(--color-borde);
                      border-radius:var(--radio-borde); font-size:0.9rem;
                      font-family:inherit; min-width:230px;">

        <select name="veterinario"
                style="padding:9px 14px; border:1.5px solid var(--color-borde);
                       border-radius:var(--radio-borde); font-size:0.9rem;
                       font-family:inherit; background:white;">
            <option value="">Todos los veterinarios</option>
            <?php foreach ($veterinarios as $v): ?>
                <option value="<?= $v['id'] ?>" <?= $filtroVet === (int)$v['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="fecha"
               value="<?= htmlspecialchars($filtroFecha) ?>"
               style="padding:9px 14px; border:1.5px solid var(--color-borde);
                      border-radius:var(--radio-borde); font-size:0.9rem; font-family:inherit;">

        <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Filtrar</button>

        <?php if ($busqueda || $filtroVet || $filtroFecha): ?>
            <a href="/veterinaria_ayala/consultas/index.php" class="btn btn-secundario">âœ• Limpiar</a>
        <?php endif; ?>
    </form>

    <a href="/veterinaria_ayala/consultas/consulta_form.php" class="btn btn-primario">
        âž• Nueva consulta
    </a>
</div>

<!-- Tabla de consultas -->
<div class="tabla-contenedor">
    <div class="tabla-cabecera">
        <h3>ðŸ©º Consultas registradas (<?= count($consultas) ?>)</h3>
    </div>

    <?php if (empty($consultas)): ?>
        <p style="padding:28px; text-align:center; color:var(--color-texto-suave);">
            No se encontraron consultas con los filtros aplicados.
        </p>
    <?php else: ?>
        <table class="tabla-general">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Propietario</th>
                    <th>Motivo</th>
                    <th>Peso / Temp.</th>
                    <th>Veterinario</th>
                    <th>Costo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($consultas as $c): ?>
                <tr>
                    <td>
                        <strong><?= date('d/m/Y', strtotime($c['fecha_consulta'])) ?></strong><br>
                        <small style="color:var(--color-texto-suave);">
                            <?= date('H:i', strtotime($c['fecha_consulta'])) ?>
                        </small>
                    </td>
                    <td>
                        <a href="/veterinaria_ayala/mascotas/mascota_detalle.php?id=<?= $c['mascota_id'] ?>"
                           style="font-weight:600;">
                            <?= htmlspecialchars($c['mascota_nombre']) ?>
                        </a><br>
                        <small style="color:var(--color-texto-suave);"><?= htmlspecialchars($c['mascota_especie']) ?></small>
                    </td>
                    <td><?= htmlspecialchars($c['propietario_nombre']) ?></td>
                    <td style="max-width:200px;">
                        <?= htmlspecialchars(mb_strimwidth($c['motivo'], 0, 60, '...')) ?>
                    </td>
                    <td>
                        <?= $c['peso_kg']      ? number_format($c['peso_kg'], 1)    . ' kg' : 'â€”' ?><br>
                        <small><?= $c['temperatura_c'] ? $c['temperatura_c'] . 'Â°C' : 'â€”' ?></small>
                    </td>
                    <td><?= htmlspecialchars($c['veterinario_nombre']) ?></td>
                    <td>
                        <?= $c['costo'] > 0
                            ? '$' . number_format($c['costo'], 2)
                            : '<span style="color:var(--color-texto-suave)">â€”</span>' ?>
                    </td>
                    <td>
                        <a href="/veterinaria_ayala/consultas/consulta_detalle.php?id=<?= $c['id'] ?>"
                           class="btn btn-secundario btn-sm">ðŸ‘ï¸ Ver</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


