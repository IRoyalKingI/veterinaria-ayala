<?php
// ============================================================
// mascotas/index.php
// Lista todas las mascotas con buscador y filtro por propietario
// Muestra especie, raza, edad calculada y estado
// ============================================================

$tituloPagina = 'Mascotas';
$iconoPagina  = 'ðŸ¾';

require_once __DIR__ . '/../includes/header.php';

$pdo = obtenerConexion();

// â”€â”€ Filtros de bÃºsqueda â”€â”€
$busqueda       = trim($_GET['buscar']          ?? '');
$filtroEspecie  = trim($_GET['especie']         ?? '');
$filtroPropietario = (int)($_GET['propietario_id'] ?? 0);

$termino = "%{$busqueda}%";

// Construye la consulta con los filtros activos
$sql = "
    SELECT
        m.id,
        m.nombre,
        m.especie,
        m.raza,
        m.sexo,
        m.fecha_nacimiento,
        m.peso_kg,
        m.esterilizado,
        m.activo,
        CONCAT(p.nombre, ' ', p.apellidos) AS propietario_nombre,
        p.id AS propietario_id,
        p.telefono AS propietario_telefono
    FROM mascotas m
    JOIN propietarios p ON m.propietario_id = p.id
    WHERE 1=1
";
$params = [];

if (!empty($busqueda)) {
    $sql .= " AND (m.nombre LIKE :termino OR m.especie LIKE :termino OR m.raza LIKE :termino
                  OR p.nombre LIKE :termino OR p.apellidos LIKE :termino)";
    $params[':termino'] = $termino;
}

if (!empty($filtroEspecie)) {
    $sql .= " AND m.especie = :especie";
    $params[':especie'] = $filtroEspecie;
}

if ($filtroPropietario > 0) {
    $sql .= " AND m.propietario_id = :prop_id";
    $params[':prop_id'] = $filtroPropietario;
}

$sql .= " ORDER BY m.activo DESC, m.nombre ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mascotas = $stmt->fetchAll();

// Lista de especies Ãºnicas para el filtro desplegable
$especies = $pdo->query("SELECT DISTINCT especie FROM mascotas ORDER BY especie")->fetchAll(PDO::FETCH_COLUMN);

// Nombre del propietario filtrado (si aplica)
$nombrePropFiltro = '';
if ($filtroPropietario > 0) {
    $stmtP = $pdo->prepare("SELECT CONCAT(nombre,' ',apellidos) AS nombre FROM propietarios WHERE id=:id");
    $stmtP->execute([':id' => $filtroPropietario]);
    $nombrePropFiltro = $stmtP->fetchColumn() ?: '';
}

// Mensajes flash
$msg = $_GET['msg'] ?? '';

// FunciÃ³n auxiliar: calcula la edad en aÃ±os/meses
function calcularEdad(?string $fecha): string {
    if (!$fecha) return 'â€”';
    $nacimiento = new DateTime($fecha);
    $hoy        = new DateTime();
    $diff       = $hoy->diff($nacimiento);
    if ($diff->y >= 1) return $diff->y . ' aÃ±o' . ($diff->y > 1 ? 's' : '');
    if ($diff->m >= 1) return $diff->m . ' mes' . ($diff->m > 1 ? 'es' : '');
    return $diff->days . ' dÃ­a' . ($diff->days != 1 ? 's' : '');
}
?>

<div class="pagina-titulo">
    <h1>
        <?php if ($nombrePropFiltro): ?>
            Mascotas de <?= htmlspecialchars($nombrePropFiltro) ?>
        <?php else: ?>
            Mascotas registradas
        <?php endif; ?>
    </h1>
    <p>Consulta, registra y edita los pacientes de la veterinaria</p>
</div>

<!-- Mensajes flash -->
<?php if ($msg === 'creado'): ?>
    <div class="alerta alerta-exito">âœ… Mascota registrada correctamente.</div>
<?php elseif ($msg === 'actualizado'): ?>
    <div class="alerta alerta-exito">âœ… Datos de la mascota actualizados.</div>
<?php elseif ($msg === 'baja'): ?>
    <div class="alerta alerta-info">â„¹ï¸ Mascota dada de baja del sistema.</div>
<?php endif; ?>

<!-- Barra de bÃºsqueda y filtros -->
<div style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; align-items:center; justify-content:space-between;">

    <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap;">
        <?php if ($filtroPropietario): ?>
            <input type="hidden" name="propietario_id" value="<?= $filtroPropietario ?>">
        <?php endif; ?>

        <input type="text" name="buscar"
               placeholder="ðŸ” Buscar mascota o propietario..."
               value="<?= htmlspecialchars($busqueda) ?>"
               style="padding:9px 14px; border:1.5px solid var(--color-borde);
                      border-radius:var(--radio-borde); font-size:0.9rem; font-family:inherit; min-width:240px;">

        <select name="especie"
                style="padding:9px 14px; border:1.5px solid var(--color-borde);
                       border-radius:var(--radio-borde); font-size:0.9rem; font-family:inherit; background:white;">
            <option value="">Todas las especies</option>
            <?php foreach ($especies as $esp): ?>
                <option value="<?= htmlspecialchars($esp) ?>"
                    <?= $filtroEspecie === $esp ? 'selected' : '' ?>>
                    <?= htmlspecialchars($esp) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Filtrar</button>

        <?php if ($busqueda || $filtroEspecie || $filtroPropietario): ?>
            <a href="/veterinaria_ayala/mascotas/index.php" class="btn btn-secundario">âœ• Limpiar</a>
        <?php endif; ?>
    </form>

    <a href="/veterinaria_ayala/mascotas/mascota_form.php" class="btn btn-primario">
        âž• Nueva mascota
    </a>
</div>

<!-- Tabla de mascotas -->
<div class="tabla-contenedor">
    <div class="tabla-cabecera">
        <h3>ðŸ¾ Mascotas (<?= count($mascotas) ?>)</h3>
    </div>

    <?php if (empty($mascotas)): ?>
        <p style="padding:28px; text-align:center; color:var(--color-texto-suave);">
            No se encontraron mascotas con los filtros aplicados.
        </p>
    <?php else: ?>
        <table class="tabla-general">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Especie / Raza</th>
                    <th>Sexo</th>
                    <th>Edad</th>
                    <th>Peso</th>
                    <th>Propietario</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mascotas as $m): ?>
                <tr style="<?= !$m['activo'] ? 'opacity:0.55;' : '' ?>">
                    <td>
                        <strong><?= htmlspecialchars($m['nombre']) ?></strong>
                        <?php if ($m['esterilizado']): ?>
                            <span title="Esterilizado/a" style="font-size:0.75rem; color:var(--color-secundario);">âœ‚ï¸</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($m['especie']) ?>
                        <?php if ($m['raza']): ?>
                            <br><small style="color:var(--color-texto-suave);"><?= htmlspecialchars($m['raza']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($m['sexo']) ?></td>
                    <td><?= calcularEdad($m['fecha_nacimiento']) ?></td>
                    <td><?= $m['peso_kg'] ? number_format($m['peso_kg'], 1) . ' kg' : 'â€”' ?></td>
                    <td>
                        <a href="/veterinaria_ayala/mascotas/propietarios.php?buscar=<?= urlencode($m['propietario_nombre']) ?>"
                           style="color:var(--color-primario);">
                            <?= htmlspecialchars($m['propietario_nombre']) ?>
                        </a>
                        <br><small style="color:var(--color-texto-suave);"><?= htmlspecialchars($m['propietario_telefono']) ?></small>
                    </td>
                    <td>
                        <span class="badge <?= $m['activo'] ? 'badge-verde' : 'badge-rojo' ?>">
                            <?= $m['activo'] ? 'Activo' : 'Baja' ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <a href="/veterinaria_ayala/mascotas/mascota_detalle.php?id=<?= $m['id'] ?>"
                               class="btn btn-secundario btn-sm" title="Ver perfil completo">ðŸ‘ï¸ Ver</a>
                            <a href="/veterinaria_ayala/mascotas/mascota_form.php?id=<?= $m['id'] ?>"
                               class="btn btn-secundario btn-sm" title="Editar">âœï¸</a>
                            <?php if ($m['activo'] && in_array($usuario['rol'], ['admin'])): ?>
                                <a href="/veterinaria_ayala/mascotas/mascota_baja.php?id=<?= $m['id'] ?>"
                                   class="btn btn-peligro btn-sm"
                                   onclick="return confirm('Â¿Dar de baja a <?= htmlspecialchars(addslashes($m['nombre'])) ?>?')"
                                   title="Dar de baja">ðŸ—‘ï¸</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


