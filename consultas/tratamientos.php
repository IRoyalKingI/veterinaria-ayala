<?php
// ============================================================
// consultas/tratamientos.php
// Lista y permite buscar todos los tratamientos recetados
// en el sistema, vinculados a la mascota y consulta.
// ============================================================

$tituloPagina = 'Tratamientos Recetados';
$iconoPagina  = 'ðŸ’Š';

require_once __DIR__ . '/../includes/header.php';
verificarRol(['admin', 'veterinario']); // Solo admin y veterinario

$pdo = obtenerConexion();

// BÃºsqueda y Filtros
$busqueda = trim($_GET['buscar'] ?? '');
$termino  = "%{$busqueda}%";

$sql = "
    SELECT
        t.*,
        c.fecha_consulta,
        m.nombre AS mascota_nombre,
        m.especie AS mascota_especie,
        m.id AS mascota_id,
        CONCAT(p.nombre, ' ', p.apellidos) AS propietario_nombre
    FROM tratamientos t
    JOIN consultas c ON t.consulta_id = c.id
    JOIN mascotas m ON c.mascota_id = m.id
    JOIN propietarios p ON m.propietario_id = p.id
    WHERE (
        t.medicamento LIKE :termino OR
        m.nombre      LIKE :termino OR
        p.nombre      LIKE :termino OR
        p.apellidos   LIKE :termino
    )
    ORDER BY c.fecha_consulta DESC
    LIMIT 100
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':termino' => $termino]);
$tratamientos = $stmt->fetchAll();
?>

<div class="pagina-titulo">
    <h1>ðŸ’Š Tratamientos y Medicamentos</h1>
    <p>Historial y bÃºsqueda de recetas emitidas a los pacientes.</p>
</div>

<!-- Barra de bÃºsqueda -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
    <form method="GET" style="display:flex; gap:8px; flex:1; max-width:450px;">
        <input
            type="text"
            name="buscar"
            placeholder="ðŸ” Buscar por medicamento, mascota o propietario..."
            value="<?= htmlspecialchars($busqueda) ?>"
            style="flex:1; padding:9px 14px; border:1.5px solid var(--color-borde);
                   border-radius:var(--radio-borde); font-family:inherit; font-size:0.9rem;"
        >
        <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Buscar</button>
        <?php if ($busqueda): ?>
            <a href="/veterinaria_ayala/consultas/tratamientos.php" class="btn btn-secundario">âœ• Limpiar</a>
        <?php endif; ?>
    </form>
</div>

<!-- Tabla de Tratamientos -->
<div class="tabla-contenedor">
    <div class="tabla-cabecera">
        <h3>ðŸ’Š Historial de Recetas (<?= count($tratamientos) ?>)</h3>
    </div>

    <?php if (empty($tratamientos)): ?>
        <p style="padding:28px; text-align:center; color:var(--color-texto-suave);">
            <?= $busqueda ? "No se encontraron tratamientos con \"" . htmlspecialchars($busqueda) . "\"." : "AÃºn no hay tratamientos registrados." ?>
        </p>
    <?php else: ?>
        <table class="tabla-general">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Medicamento</th>
                    <th>Dosis</th>
                    <th>Frecuencia</th>
                    <th>DuraciÃ³n</th>
                    <th>VÃ­a</th>
                    <th>Notas</th>
                    <th>Consulta</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tratamientos as $t): ?>
                <tr>
                    <td>
                        <strong><?= date('d/m/Y', strtotime($t['fecha_consulta'])) ?></strong>
                    </td>
                    <td>
                        <a href="/veterinaria_ayala/mascotas/mascota_detalle.php?id=<?= $t['mascota_id'] ?>" style="font-weight:600;">
                            <?= htmlspecialchars($t['mascota_nombre']) ?>
                        </a><br>
                        <small style="color:var(--color-texto-suave);"><?= htmlspecialchars($t['mascota_especie']) ?></small>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($t['medicamento']) ?></strong>
                    </td>
                    <td><?= htmlspecialchars($t['dosis'] ?? 'â€”') ?></td>
                    <td><?= htmlspecialchars($t['frecuencia'] ?? 'â€”') ?></td>
                    <td><?= htmlspecialchars($t['duracion'] ?? 'â€”') ?></td>
                    <td>
                        <span class="badge badge-azul"><?= htmlspecialchars($t['via'] ?? 'Oral') ?></span>
                    </td>
                    <td style="max-width:200px;">
                        <small style="color:var(--color-texto-suave);"><?= htmlspecialchars($t['observaciones'] ?? 'â€”') ?></small>
                    </td>
                    <td>
                        <a href="/veterinaria_ayala/consultas/consulta_detalle.php?id=<?= $t['consulta_id'] ?>" class="btn btn-secundario btn-sm">ðŸ‘ï¸ Ver</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


